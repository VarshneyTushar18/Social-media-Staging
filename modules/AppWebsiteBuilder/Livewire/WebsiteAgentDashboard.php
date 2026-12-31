<?php

namespace Modules\AppWebsiteBuilder\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Support\WebsiteDomainProviders;
use Modules\AppWebsiteBuilder\Support\WebsiteDomainRegistrarResolver;
use Modules\AppWebsiteBuilder\Support\WebsitePublishConfig;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionPublishGuard;
use Modules\AppWebsiteBuilder\Support\WebsiteSiteAccess;
use Modules\AppWebsiteBuilder\Support\WebsiteSiteCard;
use Modules\AppWebsiteBuilder\Support\WebsiteSubdomain;
use Modules\AppWebsiteBuilder\Support\WebsiteTeamAccess;

#[Title('Website Builder dashboard')]
class WebsiteAgentDashboard extends Component
{
    public bool $deleteModalOpen = false;

    #[Locked]
    public ?int $deleteSiteId = null;

    public string $deleteSiteName = '';

    #[Locked]
    public ?int $publishDomainSiteId = null;

    #[Locked]
    public string $publishDomainProvider = 'godaddy';

    public function mount(): void
    {
        $this->guardWebsiteAgent();
    }

    public function continuePublish(int $siteId, string $mode, ?string $providerKey = null): void
    {
        $this->guardWebsiteAgent();
        $this->guardDomainPublishing();

        abort_unless(in_array($mode, ['custom', 'subdomain'], true), 422);

        $site = WebsiteSite::query()->find($siteId);
        abort_unless($site, 404);
        $this->guardSiteAccess($site);

        $providerKey = strtolower(trim((string) $providerKey));

        if ($mode === 'custom') {
            abort_unless(WebsiteDomainRegistrarResolver::supports($providerKey), 422);
        } else {
            $providerKey = '';
        }

        session([
            'website_publish_site_id' => $siteId,
            'website_publish_mode' => $mode,
            'website_publish_queued_at' => now()->toIso8601String(),
            'website_publish_provider' => $providerKey !== '' ? $providerKey : null,
        ]);

        $this->redirectRoute('portal.agents.website.domains', [
            'site' => $siteId,
            'mode' => $mode,
        ], navigate: true);
    }

    public function publishSubdomain(int $siteId, string $slug): void
    {
        $this->guardWebsiteAgent();
        $this->guardDomainPublishing();

        $site = WebsiteSite::query()->find($siteId);
        abort_unless($site, 404);
        $this->guardSiteAccess($site);

        $normalized = WebsiteSubdomain::normalize($slug);
        $validationMessage = WebsiteSubdomain::validationError($normalized);

        if ($validationMessage !== null) {
            throw ValidationException::withMessages([
                'subdomain_slug' => $validationMessage,
            ]);
        }

        $taken = WebsiteSite::query()
            ->where('subdomain_slug', $normalized)
            ->whereKeyNot($site->id)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'subdomain_slug' => __('This subdomain is already taken.'),
            ]);
        }

        WebsiteSectionPublishGuard::assertCanPublish($site);

        $site->forceFill([
            'subdomain_slug' => $normalized,
            'custom_domain' => null,
            'custom_domain_connected_at' => null,
            'pending_custom_domain' => null,
            'publish_wizard_step' => null,
            'pending_domain_provider' => null,
            'status' => WebsiteSite::STATUS_PUBLISHED,
            'published_at' => now(),
        ])->save();

        session()->forget([
            'website_publish_site_id',
            'website_publish_mode',
            'website_publish_queued_at',
            'website_publish_provider',
        ]);

        $publicUrl = WebsitePublishConfig::publicUrl($normalized);

        $this->dispatch(
            'app-toast',
            type: 'success',
            title: __('Site published'),
            message: $publicUrl
                ? __('Your site is live at :url', ['url' => $publicUrl])
                : __('Your site is now published.'),
        );

        $this->dispatch('close-publish-site-modal');
    }

    public function openPublishDomainModal(int $siteId, string $provider = 'godaddy'): void
    {
        $this->guardWebsiteAgent();
        $this->guardDomainPublishing();

        $user = auth()->user();
        abort_unless($user, 403);

        $provider = strtolower(trim($provider));
        abort_unless(WebsiteDomainRegistrarResolver::supports($provider), 422);

        $site = WebsiteSite::query()->find($siteId);

        abort_unless($site, 404);
        $this->guardSiteAccess($site);

        $this->publishDomainSiteId = $siteId;
        $this->publishDomainProvider = $provider;
    }

    public function closePublishDomainModal(): void
    {
        if ($this->publishDomainSiteId) {
            $this->dispatch('persist-publish-wizard-state');
        }

        $this->publishDomainSiteId = null;
        $this->publishDomainProvider = 'godaddy';
    }

    #[On('publish-domain-flow-closed')]
    public function onPublishDomainFlowClosed(): void
    {
        $this->closePublishDomainModal();
        $this->dispatch('close-publish-site-modal');
    }

    public function openDeleteSiteModal(int $siteId): void
    {
        $this->guardWebsiteAgent();

        $user = auth()->user();
        abort_unless($user, 403);

        $site = WebsiteSite::query()->find($siteId);

        abort_unless($site, 404);
        $this->guardSiteAccess($site);

        $this->deleteSiteId = $siteId;
        $this->deleteSiteName = (string) $site->name;
        $this->deleteModalOpen = true;
    }

    public function closeDeleteSiteModal(): void
    {
        $this->deleteModalOpen = false;
        $this->deleteSiteId = null;
        $this->deleteSiteName = '';
    }

    public function deleteSite(): void
    {
        $this->guardWebsiteAgent();

        $siteId = (int) $this->deleteSiteId;
        abort_unless($siteId > 0, 422);

        $user = auth()->user();
        abort_unless($user, 403);

        $site = WebsiteSite::query()->find($siteId);
        abort_unless($site, 404);
        $this->guardSiteAccess($site);

        $siteName = (string) $site->name;

        $site->delete();

        $this->closeDeleteSiteModal();

        $this->dispatch(
            'app-toast',
            type: 'success',
            title: __('Site deleted'),
            message: __(':name was removed.', ['name' => $siteName]),
        );
    }

    public function render(): View
    {
        $this->syncWebsiteAgentContext();

        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();
        $project = WebsiteSiteAccess::activeAgencyProject($user);

        $sites = collect();

        if (Schema::hasTable('website_sites') && $user) {
            $sites = WebsiteSite::query()
                ->forWorkspace($project, $user)
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();
        }

        return view('appwebsitebuilder::livewire.website-agent-dashboard', [
            'project' => $project,
            'sites' => $sites,
            'siteCards' => WebsiteSiteCard::fromCollection($sites),
            'domainProviders' => WebsiteDomainProviders::all(),
            'domainProviderKeys' => WebsiteDomainRegistrarResolver::keys(),
            'publishUrlPattern' => WebsitePublishConfig::urlPattern(),
            'publishDomain' => WebsitePublishConfig::publishDomain(),
            'canManageDomains' => WebsiteTeamAccess::canManageDomains($user),
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => false,
            'title' => __('Website Builder dashboard'),
        ]);
    }

    protected function guardWebsiteAgent(): void
    {
        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();

        abort_unless($user && $onboarding->isComplete($user), 403);
        abort_unless(in_array('website', $onboarding->enabledAgentsForProject($user), true), 403);
    }

    protected function syncWebsiteAgentContext(): void
    {
        $onboarding = app(AgencyOnboarding::class);
        $project = $onboarding->activeProject(auth()->user());

        if ($project && $project->active_agent !== 'website') {
            $project->forceFill(['active_agent' => 'website'])->save();
        }
    }

    protected function guardSiteAccess(WebsiteSite $site): void
    {
        WebsiteSiteAccess::assertCanAccessSite(auth()->user(), $site);
    }

    protected function guardDomainPublishing(): void
    {
        abort_unless(WebsiteTeamAccess::canManageDomains(auth()->user()), 403);
    }
}
