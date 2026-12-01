<?php

use Illuminate\Support\Facades\Route;
use Modules\AppWebsiteBuilder\Http\Controllers\PublishedWebsiteController;
use Modules\AppWebsiteBuilder\Support\WebsitePublishConfig;

Route::middleware(['web'])->group(function (): void {
    $slugPattern = '[a-z0-9](?:[a-z0-9-]*[a-z0-9])?';
    $subpagePattern = 'about|services|blog|contact';

    $publishDomain = WebsitePublishConfig::publishDomain();

    if ($publishDomain !== '') {
        Route::domain('{subdomainSlug}.'.$publishDomain)
            ->get('/{page?}', PublishedWebsiteController::class)
            ->where('subdomainSlug', $slugPattern)
            ->where('page', $subpagePattern)
            ->name('websites.published.subdomain');
    }

    Route::get(WebsitePublishConfig::pathPrefix().'/{subdomainSlug}/{page?}', PublishedWebsiteController::class)
        ->where('subdomainSlug', $slugPattern)
        ->where('page', $subpagePattern)
        ->name('websites.published.show');
});