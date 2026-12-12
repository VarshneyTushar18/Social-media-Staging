<?php

namespace Modules\AppSEO\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppSEO\Support\SeoSitesSchedule;
use Modules\AppSEO\Support\SeoSiteDirectory;
use Modules\AppSEO\Support\SeoSiteRunComparer;
use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;

#[Title('SEO site')]
class SeoSiteShow extends Component
{
    #[Locked]
    public int $siteId;

    public ?int $compareFrom = null;

    public ?int $compareTo = null;

    public function mount(int $site, SeoSiteDirectory $directory): void
    {
        $this->guardAgent();
        $user = auth()->user();
        abort_unless($user, 403);
        $found = $directory->findAccessible($user, $site);
        abort_unless($found, 404);

        if ($found->agency_project_id) {
            $project = AgencyProject::query()->find((int) $found->agency_project_id);
            if ($project) {
                app(AgencyOnboarding::class)->setActiveProject($user, $project);
            }
        }

        $this->siteId = $site;
    }

    public function render(SeoSiteDirectory $directory, SeoSiteRunComparer $comparer): View
    {
        $this->syncAgentContext();
        $user = auth()->user();
        abort_unless($user, 403);

        $site = $directory->findAccessible($user, $this->siteId);
        abort_unless($site, 404);

        $runs = WebsiteAuditRun::query()
            ->where('seo_site_id', $site->id)
            ->latest('id')
            ->limit(24)
            ->get();

        $comparison = null;
        if ($runs->count() >= 2 && $this->compareFrom && $this->compareTo && $this->compareFrom !== $this->compareTo) {
            $from = $runs->firstWhere('id', $this->compareFrom);
            $to = $runs->firstWhere('id', $this->compareTo);
            if ($from instanceof WebsiteAuditRun && $to instanceof WebsiteAuditRun) {
                if ((int) $from->id > (int) $to->id) {
                    [$from, $to] = [$to, $from];
                }
                $comparison = $comparer->compare($from, $to);
            }
        }

        $trend = $runs
            ->sortBy('id')
            ->values()
            ->map(fn (WebsiteAuditRun $run): array => [
                'id' => (int) $run->id,
                'score' => (int) (is_array($run->result) ? ($run->result['score'] ?? 0) : 0),
                'at' => $run->created_at?->format('M d'),
            ])
            ->all();

        return view('appseo::livewire.seo-site-show', [
            'project' => app(AgencyOnboarding::class)->activeProject($user),
            'site' => $site,
            'runs' => $runs,
            'trend' => $trend,
            'comparison' => $comparison,
            'weeklySchedule' => SeoSitesSchedule::weeklyCheckDescription(),
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => false,
            'title' => $site->label,
        ]);
    }

    protected function guardAgent(): void
    {
        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();

        abort_unless($user && $onboarding->isComplete($user), 403);
        abort_unless(in_array('seo', $onboarding->enabledAgentsForProject($user), true), 403);
    }

    protected function syncAgentContext(): void
    {
        $project = app(AgencyOnboarding::class)->activeProject(auth()->user());

        if ($project && $project->active_agent !== 'seo') {
            $project->forceFill(['active_agent' => 'seo'])->save();
        }
    }
}
