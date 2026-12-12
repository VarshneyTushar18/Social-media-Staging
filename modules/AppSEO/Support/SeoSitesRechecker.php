<?php

namespace Modules\AppSEO\Support;

use Illuminate\Support\Str;
use Modules\AdminNotifications\Facades\Notifier;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppSEO\Models\SeoSite;
use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;
use Modules\AppWebsiteBuilder\Support\WebsiteAuditRunner;
use RuntimeException;
use Throwable;

final class SeoSitesRechecker
{
    public const DROP_NOTICE_POINTS = 5;

    public function __construct(
        protected WebsiteAuditRunner $runner,
    ) {}

    /**
     * @return 'ran'|'skipped_cap'|'skipped_inactive'|'failed'
     */
    public function recheck(SeoSite $site): string
    {
        $owner = User::query()->find((int) $site->owner_user_id);
        if (! $owner instanceof User) {
            $this->recordFailure($site, __('Workspace owner not found.'));

            return 'failed';
        }

        if (! $this->shouldRecheckForOwner($owner, $site)) {
            return 'skipped_inactive';
        }

        try {
            SeoAuditLimitGuard::assertCanRunNonAiAudit($owner);
        } catch (RuntimeException) {
            $site->forceFill(['cap_skipped_at' => now()])->save();

            return 'skipped_cap';
        }

        $previousScore = $this->latestScore($site);

        try {
            $payload = $this->runner->run($owner, $site->url, (string) Str::uuid(), [
                'allow_ai' => false,
                'skip_rate_limit' => true,
                'force_fresh' => true,
                'seo_site_id' => (int) $site->id,
                'agency_project_id' => $site->agency_project_id,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $this->recordFailure($site, $exception->getMessage());

            return 'failed';
        }

        $run = $payload['run'] ?? null;
        $score = is_array($payload['result'] ?? null) ? (int) ($payload['result']['score'] ?? 0) : null;

        try {
            $site->forceFill([
                'last_score' => $score,
                'last_audited_at' => now(),
                'cap_skipped_at' => null,
                'last_failed_at' => null,
                'last_error' => null,
            ])->save();

            if (
                $run instanceof WebsiteAuditRun
                && $previousScore !== null
                && $score !== null
                && ($previousScore - $score) >= self::DROP_NOTICE_POINTS
            ) {
                $this->notifyScoreDrop($owner, $site, $previousScore, $score);
            }
        } catch (Throwable $exception) {
            report($exception);

            return 'ran';
        }

        return 'ran';
    }

    protected function shouldRecheckForOwner(User $owner, SeoSite $site): bool
    {
        $onboarding = app(AgencyOnboarding::class);

        if (! $onboarding->isComplete($owner)) {
            return false;
        }

        $owner->loadMissing('plan');
        if ($owner->plan && ! (bool) $owner->plan->status) {
            return false;
        }

        $projectId = $site->agency_project_id;

        if ($projectId === null) {
            return in_array('seo', $onboarding->enabledAgentsForProject($owner), true);
        }

        $project = AgencyProject::query()->find((int) $projectId);
        if ($project === null) {
            return false;
        }

        $agents = is_array($project->enabled_agents) ? $project->enabled_agents : [];

        return in_array('seo', $agents, true);
    }

    protected function recordFailure(SeoSite $site, string $message): void
    {
        $message = trim($message);
        if ($message === '') {
            $message = __('Weekly check failed.');
        }

        $site->forceFill([
            'last_failed_at' => now(),
            'last_error' => mb_substr($message, 0, 255),
        ])->save();
    }

    protected function latestScore(SeoSite $site): ?int
    {
        if ($site->last_score !== null) {
            return (int) $site->last_score;
        }

        $run = WebsiteAuditRun::query()
            ->where('seo_site_id', $site->id)
            ->latest('id')
            ->first();

        if ($run === null || ! is_array($run->result) || ! isset($run->result['score'])) {
            return null;
        }

        return (int) $run->result['score'];
    }

    protected function notifyScoreDrop(User $owner, SeoSite $site, int $previous, int $current): void
    {
        try {
            Notifier::sendAuto(
                (int) $owner->id,
                __('SEO score for :site dropped from :from to :to.', [
                    'site' => $site->label,
                    'from' => $previous,
                    'to' => $current,
                ]),
                route('portal.agents.seo.sites.show', ['site' => $site->id], false),
                __('SEO score dropped'),
                'alert',
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}