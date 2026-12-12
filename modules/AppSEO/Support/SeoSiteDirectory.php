<?php

namespace Modules\AppSEO\Support;

use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppSEO\Models\SeoSite;
use Modules\AppWebsiteBuilder\Support\WebsiteExternalPageSnapshot;
use RuntimeException;

final class SeoSiteDirectory
{
    public function __construct(
        protected WebsiteExternalPageSnapshot $snapshots,
    ) {}

    public function add(User $actor, string $url, string $label): SeoSite
    {
        if (! Schema::hasTable('seo_sites')) {
            throw new RuntimeException(__('Saved sites storage is not ready.'));
        }

        $owner = SeoWorkspaceOwner::resolve($actor) ?? $actor;
        $project = app(AgencyOnboarding::class)->activeProject($actor);
        $safeUrl = $this->snapshots->assertSafePublicUrl($url);
        $normalized = $this->normalizeUrl($safeUrl);
        $cleanLabel = trim($label);

        if ($cleanLabel === '') {
            $host = (string) parse_url($safeUrl, PHP_URL_HOST);
            $cleanLabel = $host !== '' ? $host : $safeUrl;
        }

        $existing = SeoSite::query()
            ->forProject((int) $owner->id, $project?->id)
            ->where('url_normalized', $normalized)
            ->first();

        if ($existing) {
            throw new RuntimeException(__('That URL is already saved for this project.'));
        }

        $max = SeoPlanLimits::sitesMax($owner);
        $count = SeoSite::query()->forProject((int) $owner->id, $project?->id)->count();

        if ($count >= $max) {
            throw new RuntimeException(__('Your plan allows :max saved SEO sites for this project.', ['max' => $max]));
        }

        return SeoSite::query()->create([
            'owner_user_id' => (int) $owner->id,
            'created_by_user_id' => (int) $actor->id,
            'agency_project_id' => $project?->id,
            'url' => $safeUrl,
            'url_normalized' => $normalized,
            'label' => mb_substr($cleanLabel, 0, 120),
        ]);
    }

    public function remove(User $actor, SeoSite $site): void
    {
        abort_unless($this->canAccess($actor, $site), 404);

        $site->delete();
    }

    public function findAccessible(User $actor, int $siteId): ?SeoSite
    {
        $owner = SeoWorkspaceOwner::resolve($actor) ?? $actor;
        $project = app(AgencyOnboarding::class)->activeProject($actor);

        return SeoSite::query()
            ->forProject((int) $owner->id, $project?->id)
            ->find($siteId);
    }

    public function canAccess(User $actor, SeoSite $site): bool
    {
        $owner = SeoWorkspaceOwner::resolve($actor) ?? $actor;
        $project = app(AgencyOnboarding::class)->activeProject($actor);
        $projectId = $project?->id;

        if ((int) $site->owner_user_id !== (int) $owner->id) {
            return false;
        }

        if ($projectId === null) {
            return $site->agency_project_id === null;
        }

        return (int) $site->agency_project_id === (int) $projectId;
    }

    public function normalizeUrl(string $url): string
    {
        $url = trim($url);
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
