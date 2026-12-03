<?php

namespace Modules\AppWebsiteBuilder\Console\Commands;

use Illuminate\Console\Command;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Support\WebsitePromptSkinStability;

class BackfillPromptWebsiteSkinsCommand extends Command
{
    protected $signature = 'website-builder:backfill-prompt-skins
                            {--dry-run : List sites that would be updated without saving}
                            {--site= : Only process a single website site id}';

    protected $description = 'Persist layout_config.skin for legacy prompt websites (idempotent; skips templates and sites that already have a skin).';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $siteId = $this->option('site');

        if ($dryRun) {
            $this->warn('Dry run — no database writes will occur.');
        }

        $query = WebsiteSite::query()->orderBy('id');

        if ($siteId !== null && $siteId !== '') {
            $query->whereKey((int) $siteId);
        }

        $scanned = 0;
        $eligible = 0;
        $updated = 0;

        $query->chunkById(50, function ($sites) use ($dryRun, &$scanned, &$eligible, &$updated): void {
            foreach ($sites as $site) {
                $scanned++;
                $content = is_array($site->generated_content) ? $site->generated_content : [];

                if (! WebsitePromptSkinStability::needsSkinBackfill($content)) {
                    continue;
                }

                $eligible++;
                $siteType = (string) ($site->site_type ?? $site->name);
                $result = WebsitePromptSkinStability::backfillGeneratedContent($content, $siteType);
                $skin = (string) ($result['skin'] ?? '');

                if (! $result['changed']) {
                    continue;
                }

                $this->line(sprintf(
                    '%s Site #%d "%s" → skin: %s',
                    $dryRun ? '[dry-run]' : '[update]',
                    (int) $site->id,
                    $site->name,
                    $skin,
                ));

                if (! $dryRun) {
                    $site->forceFill(['generated_content' => $result['content']])->save();
                    $updated++;
                }
            }
        });

        $this->newLine();
        $this->info(sprintf(
            'Scanned %d site(s); %d eligible for backfill; %d %s.',
            $scanned,
            $eligible,
            $dryRun ? $eligible : $updated,
            $dryRun ? 'would be updated (dry run)' : 'updated',
        ));

        if ($dryRun && $eligible > 0) {
            $this->comment('Re-run without --dry-run to persist inferred skins.');
        }

        return self::SUCCESS;
    }
}