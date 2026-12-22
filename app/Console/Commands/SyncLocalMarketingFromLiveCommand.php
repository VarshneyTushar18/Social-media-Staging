<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\AdminSettings\Support\OptionStore;

class SyncLocalMarketingFromLiveCommand extends Command
{
    protected $signature = 'marketing:match-live
        {--url=https://digierp.tech2globe.tech : Live site base URL}
        {--seed-plans : Re-run StackPostsPlanSeeder so pricing cards match production defaults}';

    protected $description = 'Align local marketing branding (title, logos, contact) with the live Digierp site.';

    public function handle(OptionStore $options): int
    {
        $baseUrl = rtrim((string) $this->option('url'), '/');

        $this->info("Fetching marketing settings from {$baseUrl} …");

        $response = Http::timeout(60)->get($baseUrl.'/');

        if (! $response->successful()) {
            $this->error('Could not fetch live homepage (HTTP '.$response->status().').');

            return self::FAILURE;
        }

        $html = $response->body();

        $title = $this->extractSiteTitle($html);

        if ($title !== '') {
            $options->set('website_title', $title);
            $this->line("Website title → {$title}");
        }

        $logoDarkUrl = $this->extractLogoUrl($html, 'marketing-brand-logo-dark');
        $logoLightUrl = $this->extractLogoUrl($html, 'marketing-brand-logo-light');

        if ($logoDarkUrl !== null) {
            $stored = $this->downloadBrandAsset($logoDarkUrl, 'brand-dark');
            if ($stored !== null) {
                $options->set('website_logo_brand_dark', $stored);
                $this->line("Dark brand logo → {$stored}");
            }
        }

        if ($logoLightUrl !== null) {
            $stored = $this->downloadBrandAsset($logoLightUrl, 'brand-light');
            if ($stored !== null) {
                $options->set('website_logo_brand_light', $stored);
                $this->line("Light brand logo → {$stored}");
            }
        }

        $contactEmail = $this->extractFirstMatch($html, '/href="mailto:([^"]+)"/i');
        if ($contactEmail !== null) {
            $options->set('contact_email', $contactEmail);
            $this->line("Contact email → {$contactEmail}");
        }

        $contactPhone = $this->extractFirstMatch($html, '/href="tel:([^"]+)"/i');
        if ($contactPhone !== null) {
            $options->set('contact_phone_number', $contactPhone);
            $this->line("Contact phone → {$contactPhone}");
        }

        if ($this->option('seed-plans')) {
            $this->info('Refreshing plan rows from StackPostsPlanSeeder …');
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\StackPostsPlanSeeder', '--force' => true]);
            $this->line(trim(Artisan::output()));
        }

        Artisan::call('cache:clear');
        $this->newLine();
        $this->info('Local marketing branding updated. Run `php artisan theme:build guest/default` if assets are not built yet.');

        return self::SUCCESS;
    }

    protected function extractSiteTitle(string $html): string
    {
        if (! preg_match('/<title[^>]*>([^<]+)<\/title>/i', $html, $matches)) {
            return '';
        }

        return trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5));
    }

    protected function extractLogoUrl(string $html, string $class): ?string
    {
        $pattern = '/<img[^>]+class="[^"]*'.preg_quote($class, '/').'[^"]*"[^>]+src="([^"]+)"/i';

        if (preg_match($pattern, $html, $matches)) {
            return trim($matches[1]);
        }

        $pattern = '/<img[^>]+src="([^"]+)"[^>]+class="[^"]*'.preg_quote($class, '/').'[^"]*"/i';

        if (preg_match($pattern, $html, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    protected function extractFirstMatch(string $html, string $pattern): ?string
    {
        if (! preg_match($pattern, $html, $matches)) {
            return null;
        }

        return trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5));
    }

    protected function downloadBrandAsset(string $url, string $basename): ?string
    {
        $response = Http::timeout(60)->get($url);

        if (! $response->successful()) {
            $this->warn("Skipped logo download (HTTP {$response->status()}): {$url}");

            return null;
        }

        $extension = pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION) ?: 'png';
        $extension = Str::lower(preg_replace('/[^a-z0-9]/i', '', $extension) ?: 'png');

        $directory = public_path('img/live-brand');
        File::ensureDirectoryExists($directory);

        $filename = "{$basename}.{$extension}";
        $fullPath = $directory.DIRECTORY_SEPARATOR.$filename;
        File::put($fullPath, $response->body());

        return 'public/img/live-brand/'.$filename;
    }
}