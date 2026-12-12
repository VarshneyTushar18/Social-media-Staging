<?php

namespace Modules\AppSEO\Support;

use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppSEO\Models\SeoPagespeedRun;

final class SeoPagespeedHistory
{
    /**
     * @param  array{mobile?: array<string, mixed>|null, desktop?: array<string, mixed>|null}  $reports
     */
    public function store(User $actor, string $url, array $reports): ?SeoPagespeedRun
    {
        if (! Schema::hasTable('seo_pagespeed_runs')) {
            return null;
        }

        $owner = SeoWorkspaceOwner::resolve($actor) ?? $actor;
        $project = app(AgencyOnboarding::class)->activeProject($actor);
        $normalizedUrl = $this->urlFromReports($reports, $url);

        return SeoPagespeedRun::query()->create([
            'actor_user_id' => (int) $actor->id,
            'owner_user_id' => (int) $owner->id,
            'agency_project_id' => $project?->id,
            'url' => $normalizedUrl,
            'mobile_score' => $this->score($reports['mobile'] ?? null),
            'desktop_score' => $this->score($reports['desktop'] ?? null),
            'reports' => $reports,
        ]);
    }

    public function findRecentForUrl(User $actor, string $url, int $maxAgeHours = 12): ?SeoPagespeedRun
    {
        if (! Schema::hasTable('seo_pagespeed_runs')) {
            return null;
        }

        $needle = $this->normalizeUrl($url);
        if ($needle === '') {
            return null;
        }

        $project = app(AgencyOnboarding::class)->activeProject($actor);

        return SeoPagespeedRun::query()
            ->forActor((int) $actor->id)
            ->when(
                $project !== null,
                fn ($query) => $query->where('agency_project_id', $project->id),
                fn ($query) => $query->whereNull('agency_project_id'),
            )
            ->where('created_at', '>=', now()->subHours(max(1, $maxAgeHours)))
            ->latest('id')
            ->limit(40)
            ->get()
            ->first(fn (SeoPagespeedRun $run): bool => $this->normalizeUrl((string) $run->url) === $needle);
    }

    public function findForActor(User $actor, int $runId): ?SeoPagespeedRun
    {
        if (! Schema::hasTable('seo_pagespeed_runs')) {
            return null;
        }

        $project = app(AgencyOnboarding::class)->activeProject($actor);

        return SeoPagespeedRun::query()
            ->forActor((int) $actor->id)
            ->when(
                $project !== null,
                fn ($query) => $query->where('agency_project_id', $project->id),
                fn ($query) => $query->whereNull('agency_project_id'),
            )
            ->find($runId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recentForActor(User $actor, int $limit = 25): array
    {
        if (! Schema::hasTable('seo_pagespeed_runs')) {
            return [];
        }

        $project = app(AgencyOnboarding::class)->activeProject($actor);

        return SeoPagespeedRun::query()
            ->forActor((int) $actor->id)
            ->when(
                $project !== null,
                fn ($query) => $query->where('agency_project_id', $project->id),
                fn ($query) => $query->whereNull('agency_project_id'),
            )
            ->latest('id')
            ->limit(max(1, min($limit, 50)))
            ->get()
            ->map(fn (SeoPagespeedRun $run): array => [
                'run_id' => (int) $run->id,
                'url' => (string) $run->url,
                'mobile_score' => $run->mobile_score,
                'desktop_score' => $run->desktop_score,
                'created_at' => $run->created_at?->format('M d, Y H:i'),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>|null  $report
     */
    protected function score(?array $report): ?int
    {
        $value = $report['categories']['performance'] ?? null;

        return is_numeric($value) ? max(0, min(100, (int) $value)) : null;
    }

    /**
     * @param  array{mobile?: array<string, mixed>|null, desktop?: array<string, mixed>|null}  $reports
     */
    protected function urlFromReports(array $reports, string $fallback): string
    {
        foreach (['mobile', 'desktop'] as $strategy) {
            $url = $this->normalizeUrl((string) ($reports[$strategy]['url'] ?? ''));
            if ($url !== '') {
                return $url;
            }
        }

        return $this->normalizeUrl($fallback);
    }

    public function normalizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return rtrim(strtolower($url), '/');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $host = strtolower((string) $parts['host']);
        $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $scheme.'://'.$host.$path.$query;
    }
}
