<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppSEO\Support\SeoAiBilling;
use Modules\AppSEO\Support\SeoAuditLimitGuard;
use Modules\AppSEO\Support\SeoWorkspaceOwner;
use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use RuntimeException;
use Throwable;

final class WebsiteAuditRunner
{
    /** Reuse the latest saved report for the same URL within this window (avoids duplicate AI scores). */
    private const RECENT_RUN_MINUTES = 60;

    public function __construct(
        protected SeoFactsGatherer $facts,
        protected WebsiteAuditService $auditor,
        protected SeoAiClient $seoAi,
        protected SeoAiBilling $billing,
        protected OptionStore $options,
    ) {}

    /**
     * @param  bool|array{allow_ai?: bool, skip_rate_limit?: bool, force_fresh?: bool, seo_site_id?: int|null, agency_project_id?: int|null}  $forceFreshOrOptions
     * @param  array{allow_ai?: bool, skip_rate_limit?: bool, force_fresh?: bool, seo_site_id?: int|null, agency_project_id?: int|null}  $options
     * @return array{result: array<string, mixed>, run: ?WebsiteAuditRun, from_cache: bool, credit_log_id: ?int}
     */
    public function run(User $actor, string $auditUrl, ?string $idempotencyKey = null, bool|array $forceFreshOrOptions = false, array $options = []): array
    {
        if (is_array($forceFreshOrOptions)) {
            $options = array_merge($options, $forceFreshOrOptions);
            $forceFresh = (bool) ($options['force_fresh'] ?? true);
        } else {
            $forceFresh = $forceFreshOrOptions;
        }

        if (! ($options['skip_rate_limit'] ?? false)) {
            SeoAuditLimitGuard::assertRateLimit($actor);
        }
        $billingUser = SeoWorkspaceOwner::resolve($actor) ?? $actor;
        $idempotencyKey = trim((string) $idempotencyKey);
        if ($idempotencyKey === '') {
            $idempotencyKey = (string) Str::uuid();
        }

        $existing = app(\Modules\AppCredits\Support\CreditService::class)
            ->findChargeByIdempotency($billingUser, $idempotencyKey);
        if ($existing !== null) {
            $runId = (int) data_get($existing->metadata, 'audit_run_id', 0);
            $run = $runId > 0 ? WebsiteAuditRun::query()->find($runId) : null;
            if ($run && is_array($run->result)) {
                return [
                    'result' => $run->result,
                    'run' => $run,
                    'from_cache' => true,
                    'from_recent_run' => false,
                    'credit_log_id' => $existing->id,
                ];
            }
        }

        $normalizedUrl = app(WebsiteExternalPageSnapshot::class)->assertSafePublicUrl($auditUrl);

        if (! $forceFresh) {
            $recent = $this->findRecentRunForProject($actor, $normalizedUrl);
            if ($recent !== null) {
                return [
                    'result' => $recent->result,
                    'run' => $recent,
                    'from_cache' => true,
                    'from_recent_run' => true,
                    'credit_log_id' => null,
                ];
            }
        }

        $builderSite = $this->resolveBuilderSiteFromUrl($auditUrl, $actor, $options);
        $builderSummary = $builderSite
            ? json_decode((string) (WebsiteAuditContext::fromBuilderSite($builderSite)['payload'] ?? '{}'), true)
            : null;
        $builderSummary = is_array($builderSummary) ? $builderSummary : null;

        $publicCached = $forceFresh ? null : \Modules\AppSEO\Support\SeoPublicAuditCache::get($normalizedUrl);
        $fromCache = $publicCached !== null;

        if (! $fromCache) {
            SeoAuditLimitGuard::assertCanRunNonAiAudit($actor);
        }

        $gathered = $this->facts->gather($auditUrl, $builderSite, $builderSummary, $fromCache);
        $technical = $gathered['technical'];
        $facts = $gathered['facts'];

        $context = $builderSite
            ? WebsiteAuditContext::fromBuilderSite($builderSite)
            : WebsiteAuditContext::fromExternalSnapshot($gathered['snapshot'] ?? ['url' => $normalizedUrl]);

        $targetLabel = $builderSite ? (string) $builderSite->name : (string) ($gathered['snapshot']['url'] ?? $normalizedUrl);

        $aiEnabled = (string) $this->options->get('ai_seo_status', $this->options->get('ai_content_status', '1')) === '1'
            && trim((string) $this->options->get('ai_openai_api_key', '')) !== '';

        $result = array_merge($technical, [
            'target_label' => $targetLabel,
            'audit_url_normalized' => $normalizedUrl,
            'source' => $builderSite ? 'builder' : 'external',
            'used_ai' => false,
            'facts' => $facts,
            'from_public_cache' => $fromCache || (bool) ($gathered['from_cache'] ?? false),
            'score_source' => 'technical',
        ]);

        if ($aiEnabled && ($options['allow_ai'] ?? true)) {
            SeoAuditLimitGuard::assertCanRunAiSeo($actor);
            app(\Modules\AppCredits\Support\CreditService::class)
                ->ensureCanConsume($billingUser, 'seo_health_check_ai');

            try {
                $interpreted = $this->seoAi->interpret($context, $technical);
                $aiPayload = $this->finalizeAiResult($technical, $interpreted['result']);
                $result = array_merge($result, $aiPayload, ['used_ai' => true]);

                $run = $this->persistRun($actor, $result, $options);
                $creditLog = $this->billing->chargeAfterSuccess(
                    $billingUser,
                    $idempotencyKey,
                    array_merge($interpreted['usage'], ['model' => $interpreted['usage']['model'] ?? $this->options->get('ai_seo_model')]),
                    (int) $run->id,
                );

                return [
                    'result' => $result,
                    'run' => $run,
                    'from_cache' => $fromCache,
                    'from_recent_run' => false,
                    'credit_log_id' => $creditLog->id,
                ];
            } catch (Throwable $exception) {
                throw $exception;
            }
        }

        $run = $this->persistRun($actor, $result, $options);

        return [
            'result' => $result,
            'run' => $run,
            'from_cache' => $fromCache,
            'from_recent_run' => false,
            'credit_log_id' => null,
        ];
    }

    protected function finalizeAiResult(array $technical, array $aiResult): array
    {
        $technicalScore = max(0, min(100, (int) ($technical['score'] ?? 0)));
        $modelScore = max(0, min(100, (int) ($aiResult['score'] ?? $technicalScore)));

        $aiResult['technical_score'] = $technicalScore;
        if ($modelScore !== $technicalScore) {
            $aiResult['ai_score_estimate'] = $modelScore;
        }
        $aiResult['score'] = $technicalScore;
        $aiResult['score_source'] = 'technical';

        return $aiResult;
    }

    protected function findRecentRunForProject(User $actor, string $normalizedUrl): ?WebsiteAuditRun
    {
        if (! Schema::hasTable('website_audit_runs')) {
            return null;
        }

        $needle = $this->normalizeUrlForCompare($normalizedUrl);
        if ($needle === '') {
            return null;
        }

        $onboarding = app(AgencyOnboarding::class);
        $project = $onboarding->activeProject($actor);
        $since = now()->subMinutes(self::RECENT_RUN_MINUTES);

        return WebsiteAuditRun::query()
            ->where('owner_user_id', (int) $actor->id)
            ->when(
                $project !== null,
                fn ($query) => $query->where('agency_project_id', $project->id),
                fn ($query) => $query->whereNull('agency_project_id'),
            )
            ->where('created_at', '>=', $since)
            ->latest('id')
            ->limit(25)
            ->get()
            ->first(function (WebsiteAuditRun $run) use ($needle): bool {
                $result = $run->result;

                if (! is_array($result)) {
                    return false;
                }

                $stored = (string) ($result['audit_url_normalized'] ?? $result['target_label'] ?? '');

                return $this->normalizeUrlForCompare($stored) === $needle;
            });
    }

    protected function normalizeUrlForCompare(string $url): string
    {
        $url = strtolower(trim($url));

        return rtrim($url, '/');
    }

    /**
     * @param  array<string, mixed>  $options
     */
    protected function persistRun(User $actor, array $result, array $options = []): WebsiteAuditRun
    {
        if (! Schema::hasTable('website_audit_runs')) {
            throw new RuntimeException(__('Audit storage is not ready.'));
        }

        $onboarding = app(AgencyOnboarding::class);
        $projectId = array_key_exists('agency_project_id', $options)
            ? ($options['agency_project_id'] !== null ? (int) $options['agency_project_id'] : null)
            : $onboarding->activeProject($actor)?->id;

        $payload = [
            'owner_user_id' => (int) $actor->id,
            'agency_project_id' => $projectId,
            'result' => $result,
        ];

        if (Schema::hasColumn('website_audit_runs', 'seo_site_id') && isset($options['seo_site_id'])) {
            $payload['seo_site_id'] = (int) $options['seo_site_id'];
        }

        return WebsiteAuditRun::query()->create($payload);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    protected function resolveBuilderSiteFromUrl(string $url, User $user, array $options = []): ?WebsiteSite
    {
        if (! Schema::hasTable('website_sites')) {
            return null;
        }

        $onboarding = app(AgencyOnboarding::class);
        $owner = SeoWorkspaceOwner::resolve($user) ?? $user;
        $projectId = array_key_exists('agency_project_id', $options)
            ? ($options['agency_project_id'] !== null ? (int) $options['agency_project_id'] : null)
            : $onboarding->activeProject($user)?->id;
        $needle = rtrim(trim($url), '/');

        $sites = WebsiteSite::query()
            ->forProject($projectId, (int) $owner->id)
            ->whereNotNull('subdomain_slug')
            ->where('subdomain_slug', '!=', '')
            ->get();

        foreach ($sites as $site) {
            $public = WebsitePublishConfig::publicUrl((string) $site->subdomain_slug);
            if ($public !== null && rtrim($public, '/') === $needle) {
                return $site;
            }
        }

        return null;
    }
}