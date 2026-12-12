<?php

namespace Modules\AppSEO\Support;

use Illuminate\Support\Str;
use Modules\AdminNotifications\Facades\Notifier;
use Modules\AdminUser\Models\User;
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
     * @return 'ran'|'skipped_cap'|'failed'
     */
    public function recheck(SeoSite $site): string
    {
        $owner = User::query()->find((int) $site->owner_user_id);
        if (! $owner instanceof User) {
            return 'failed';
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

            return 'failed';
        }

        $run = $payload['run'] ?? null;
        $score = is_array($payload['result'] ?? null) ? (int) ($payload['result']['score'] ?? 0) : null;

        $site->forceFill([
            'last_score' => $score,
            'last_audited_at' => now(),
            'cap_skipped_at' => null,
        ])->save();

        if (
            $run instanceof WebsiteAuditRun
            && $previousScore !== null
            && $score !== null
            && ($previousScore - $score) >= self::DROP_NOTICE_POINTS
        ) {
            $this->notifyScoreDrop($owner, $site, $previousScore, $score);
        }

        return 'ran';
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
        Notifier::sendAuto(
            (int) $owner->id,
            __('SEO score for :site dropped from :from to :to.', [
                'site' => $site->label,
                'from' => $previous,
                'to' => $current,
            ]),
            route('portal.agents.seo.sites.show', $site, false),
            __('SEO score dropped'),
            'alert',
        );
    }
}
