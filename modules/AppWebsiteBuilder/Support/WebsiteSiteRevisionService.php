<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Schema;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Models\WebsiteSiteRevision;

final class WebsiteSiteRevisionService
{
    public const MAX_REVISIONS = 50;

    public static function snapshotBefore(WebsiteSite $site, string $trigger, array $meta = []): void
    {
        if (! Schema::hasTable('website_site_revisions')) {
            return;
        }

        $content = is_array($site->generated_content) ? $site->generated_content : [];
        if ($content === []) {
            return;
        }

        WebsiteSiteRevision::query()->create([
            'website_site_id' => $site->id,
            'owner_user_id' => (int) $site->owner_user_id,
            'agency_project_id' => $site->agency_project_id,
            'trigger' => $trigger,
            'generated_content' => $content,
            'meta' => $meta,
            'created_at' => now(),
        ]);

        self::pruneOld($site);
    }

    public static function restore(WebsiteSite $site, int $revisionId): void
    {
        $revision = WebsiteSiteRevision::query()
            ->where('website_site_id', $site->id)
            ->whereKey($revisionId)
            ->firstOrFail();

        self::snapshotBefore($site, 'restore', ['restored_from' => $revisionId]);

        $site->forceFill([
            'generated_content' => is_array($revision->generated_content) ? $revision->generated_content : [],
        ])->save();
    }

    protected static function pruneOld(WebsiteSite $site): void
    {
        $ids = WebsiteSiteRevision::query()
            ->where('website_site_id', $site->id)
            ->orderByDesc('id')
            ->skip(self::MAX_REVISIONS)
            ->take(1000)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            WebsiteSiteRevision::query()->whereIn('id', $ids)->delete();
        }
    }
}