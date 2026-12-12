<?php

namespace Modules\AppSEO\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppSEO\Models\SeoSite;
use Modules\AppSEO\Support\SeoAuditLimitGuard;
use Modules\AppSEO\Support\SeoPlanLimits;
use Modules\AppSEO\Support\SeoSavedSitesAccess;
use Modules\AppSEO\Support\SeoSiteDirectory;
use Modules\AppSEO\Support\SeoSitesSchedule;
use Modules\AppSEO\Support\SeoWorkspaceOwner;
use Modules\AppWebsiteBuilder\Support\WebsiteUrlInput;
use RuntimeException;

#[Title('SEO sites')]
class SeoSitesIndex extends Component
{
    public string $url = '';

    public string $label = '';

    public function mount(): void
    {
        $this->guardAgent();
    }

    public function addSite(SeoSiteDirectory $directory): void
    {
        $this->guardAgent();
        $this->resetErrorBag();
        $this->url = WebsiteUrlInput::normalize($this->url);
        $this->label = preg_replace('/\s+/', ' ', trim($this->label)) ?? '';
        $this->validate([
            'url' => WebsiteUrlInput::rules(),
            'label' => ['nullable', 'string', 'max:120'],
        ], array_merge(WebsiteUrlInput::messages('url'), [
            'label.max' => __('Label must be 120 characters or fewer.'),
        ]));

        $user = auth()->user();
        abort_unless($user, 403);

        try {
            $directory->add($user, $this->url, $this->label);
            $this->url = '';
            $this->label = '';
            session()->flash('success', __('Site saved. The first health score appears after the automatic Sunday check — nothing else is required.'));
        } catch (RuntimeException $exception) {
            $this->addError('url', $exception->getMessage());
        }
    }

    public function removeSite(int $siteId, SeoSiteDirectory $directory): void
    {
        $this->guardAgent();
        $user = auth()->user();
        abort_unless($user, 403);

        $site = $directory->findAccessible($user, $siteId);
        abort_unless($site, 404);

        $directory->remove($user, $site);
        session()->flash('success', __('Site removed.'));
    }

    public function render(): View
    {
        $this->syncAgentContext();
        $user = auth()->user();
        $owner = SeoWorkspaceOwner::resolve($user) ?? $user;
        $project = SeoSavedSitesAccess::activeProject($user);
        $sites = $owner
            ? SeoSite::query()->forProject((int) $owner->id, $project?->id)->latest('id')->get()
            : collect();

        return view('appseo::livewire.seo-sites-index', [
            'project' => $project,
            'sites' => $sites,
            'sitesMax' => $owner ? SeoPlanLimits::sitesMax($owner) : SeoPlanLimits::FREE_SITES,
            'sitesUsed' => $sites->count(),
            'weeklySchedule' => SeoSitesSchedule::weeklyCheckDescription(),
            'nonAiAuditsLabel' => $this->nonAiAuditsLabel($owner),
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => false,
            'title' => __('SEO sites'),
        ]);
    }

    protected function guardAgent(): void
    {
        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();

        abort_unless($user && $onboarding->isComplete($user), 403);
        abort_unless(in_array('seo', $onboarding->enabledAgentsForProject($user), true), 403);
    }

    protected function nonAiAuditsLabel($owner): ?string
    {
        if (! $owner) {
            return null;
        }

        $limit = SeoPlanLimits::auditsPerMonth($owner);
        if ($limit === -1) {
            return __('Unlimited non-AI audits this month');
        }

        $used = SeoAuditLimitGuard::nonAiAuditCountThisCalendarMonth($owner);

        return __(':used of :max non-AI audits used this month (:left left)', [
            'used' => $used,
            'max' => $limit,
            'left' => max(0, $limit - $used),
        ]);
    }

    protected function syncAgentContext(): void
    {
        $project = app(AgencyOnboarding::class)->activeProject(auth()->user());

        if ($project && $project->active_agent !== 'seo') {
            $project->forceFill(['active_agent' => 'seo'])->save();
        }
    }
}
