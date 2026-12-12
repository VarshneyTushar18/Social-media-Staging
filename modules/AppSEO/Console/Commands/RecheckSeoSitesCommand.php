<?php

namespace Modules\AppSEO\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Modules\AppSEO\Models\SeoSite;
use Modules\AppSEO\Support\SeoSitesRechecker;

class RecheckSeoSitesCommand extends Command
{
    protected $signature = 'seo:recheck-sites {--limit=200 : Maximum saved sites to re-check}';

    protected $description = 'Weekly non-AI SEO health re-check for saved sites.';

    public function handle(SeoSitesRechecker $rechecker): int
    {
        if (! Schema::hasTable('seo_sites')) {
            $this->warn('seo_sites table is missing.');

            return self::SUCCESS;
        }

        $limit = max(1, (int) $this->option('limit'));
        $ran = 0;
        $skipped = 0;
        $failed = 0;

        SeoSite::query()
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->each(function (SeoSite $site) use ($rechecker, &$ran, &$skipped, &$failed): void {
                $status = $rechecker->recheck($site);

                if ($status === 'ran') {
                    $ran++;
                } elseif ($status === 'skipped_cap') {
                    $skipped++;
                } else {
                    $failed++;
                }
            });

        $this->info(sprintf('Rechecked saved SEO sites: ran %d, skipped (cap) %d, failed %d.', $ran, $skipped, $failed));

        return self::SUCCESS;
    }
}
