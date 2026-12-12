<?php

namespace Modules\AppSEO\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Modules\AppSEO\Models\SeoSite;
use Modules\AppSEO\Support\SeoSitesRechecker;
use Throwable;

class RecheckSeoSitesCommand extends Command
{
    protected $signature = 'seo:recheck-sites {--limit=0 : Optional cap (0 = all saved sites)}';

    protected $description = 'Weekly non-AI SEO health re-check for saved sites.';

    public function handle(SeoSitesRechecker $rechecker): int
    {
        if (! Schema::hasTable('seo_sites')) {
            $this->warn('seo_sites table is missing.');

            return self::SUCCESS;
        }

        $limit = max(0, (int) $this->option('limit'));
        $ran = 0;
        $skipped = 0;
        $skippedInactive = 0;
        $failed = 0;
        $processed = 0;

        $query = SeoSite::query()->orderBy('id');

        $query->chunkById(50, function ($sites) use ($rechecker, $limit, &$ran, &$skipped, &$skippedInactive, &$failed, &$processed) {
            foreach ($sites as $site) {
                if ($limit > 0 && $processed >= $limit) {
                    return false;
                }

                $processed++;

                try {
                    $status = $rechecker->recheck($site);
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;

                    continue;
                }

                if ($status === 'ran') {
                    $ran++;
                } elseif ($status === 'skipped_cap') {
                    $skipped++;
                } elseif ($status === 'skipped_inactive') {
                    $skippedInactive++;
                } else {
                    $failed++;
                }
            }
        });

        $this->info(sprintf(
            'Rechecked saved SEO sites: ran %d, skipped (cap) %d, skipped (inactive) %d, failed %d.',
            $ran,
            $skipped,
            $skippedInactive,
            $failed,
        ));

        return self::SUCCESS;
    }
}
