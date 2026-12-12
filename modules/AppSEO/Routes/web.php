<?php

use Illuminate\Support\Facades\Route;
use Modules\AppSEO\Livewire\SeoAgentDashboard;
use Modules\AppSEO\Livewire\SeoAgentOverview;
use Modules\AppSEO\Livewire\SeoPageSpeedInsights;
use Modules\AppSEO\Livewire\SeoSiteShow;
use Modules\AppSEO\Livewire\SeoSitesIndex;
Route::middleware(['web', 'auth'])->group(function (): void {
    Route::livewire('portal/agents/seo', SeoAgentOverview::class)
        ->name('portal.agents.seo.overview');
    Route::livewire('portal/agents/seo/dashboard', SeoAgentDashboard::class)
        ->name('portal.agents.seo.dashboard');
    Route::livewire('portal/agents/seo/pagespeed', SeoPageSpeedInsights::class)
        ->name('portal.agents.seo.pagespeed');
    Route::livewire('portal/agents/seo/sites', SeoSitesIndex::class)
        ->name('portal.agents.seo.sites');
    Route::livewire('portal/agents/seo/sites/{site}', SeoSiteShow::class)
        ->whereNumber('site')
        ->name('portal.agents.seo.sites.show');
});
