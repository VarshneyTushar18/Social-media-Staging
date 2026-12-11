<?php

use Illuminate\Support\Facades\Route;
use Modules\AppWebsiteBuilder\Http\Controllers\PublishedSeoController;
use Modules\AppWebsiteBuilder\Http\Controllers\PublishedWebsiteController;
use Modules\AppWebsiteBuilder\Support\WebsitePublishConfig;

Route::middleware(['web'])->group(function (): void {
    $slugPattern = '[a-z0-9](?:[a-z0-9-]*[a-z0-9])?';
    $subpagePattern = 'about|services|blog|contact';

    $publishDomain = WebsitePublishConfig::publishDomain();

    if ($publishDomain !== '') {
        Route::domain('{subdomainSlug}.'.$publishDomain)->group(function () use ($slugPattern, $subpagePattern): void {
            Route::get('sitemap.xml', [PublishedSeoController::class, 'sitemap'])->where('subdomainSlug', $slugPattern);
            Route::get('robots.txt', [PublishedSeoController::class, 'robots'])->where('subdomainSlug', $slugPattern);
            Route::get('/{page?}', PublishedWebsiteController::class)
                ->where('subdomainSlug', $slugPattern)
                ->where('page', $subpagePattern)
                ->name('websites.published.subdomain');
        });

    }

    $prefix = WebsitePublishConfig::pathPrefix();
    Route::get($prefix.'/{subdomainSlug}/sitemap.xml', [PublishedSeoController::class, 'sitemap'])->where('subdomainSlug', $slugPattern);
    Route::get($prefix.'/{subdomainSlug}/robots.txt', [PublishedSeoController::class, 'robots'])->where('subdomainSlug', $slugPattern);
    Route::get($prefix.'/{subdomainSlug}/{page?}', PublishedWebsiteController::class)
        ->where('subdomainSlug', $slugPattern)
        ->where('page', $subpagePattern)
        ->name('websites.published.show');
});