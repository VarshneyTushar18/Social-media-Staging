<?php

namespace Modules\AppSEO\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;
use Modules\AppSEO\Support\SeoAiBilling;
use Modules\AppSEO\Support\SeoAuditLimitGuard;
use Modules\AppSEO\Support\SeoPlanLimits;
use Modules\AppSEO\Support\SeoWorkspaceOwner;
use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;
use Modules\AppWebsiteBuilder\Support\WebsiteAuditRunner;
use Modules\AppWebsiteBuilder\Support\WebsiteOverviewMetrics;
use RuntimeException;
use Throwable;

#[Title('SEO dashboard')]
class SeoAgentDashboard extends Component
{
    public string $auditUrl = '';

    /** @var array<string, mixed>|null */
    public ?array $auditResult = null;

    public ?int $auditRunId = null;

    public function mount(): void
    {
        $this->guardAgent();
    }

    public function runSeoAudit(WebsiteAuditRunner $runner, SeoAiBilling $billing): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $this->resetErrorBag();
        $this->validate(['auditUrl' => ['required', 'string', 'max:2048']]);

        try {
            @set_time_limit(90);
            $owner = SeoWorkspaceOwner::resolve($user) ?? $user;
            $payload = $runner->run($user, $this->auditUrl, (string) Str::uuid());
            $this->auditResult = $payload['result'];
            $run = $payload['run'] ?? null;
            $this->auditRunId = $run instanceof WebsiteAuditRun ? (int) $run->id : null;

            session()->flash('success', ($payload['from_cache'] ?? false)
                ? __('Cached public audit data (no charge, no monthly use).')
                : __('SEO health check complete.'));
        } catch (RuntimeException $exception) {
            $this->addError('auditUrl', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('auditUrl', __('Could not complete the audit.'));
        }
    }

    public function render(): View
    {
        $this->syncAgentContext();
        $user = auth()->user();
        $owner = SeoWorkspaceOwner::resolve($user) ?? $user;
        $billing = app(SeoAiBilling::class);

        return view('appseo::livewire.seo-agent-dashboard', [
            'project' => app(AgencyOnboarding::class)->activeProject($user),
            'agent' => AgentCatalog::get('seo') ?? [],
            'auditHistory' => WebsiteOverviewMetrics::recentAuditHistory($user),
            'aiCost' => $owner ? $billing->costPreview($owner) : 0,
            'aiCostLabel' => $owner ? $this->aiCostLabel($billing->costPreview($owner)) : __('0 credits'),
            'aiRunsRemaining' => $this->aiRunsRemainingLabel($owner),
            'nonAiRemaining' => $this->nonAiRemainingLabel($owner),
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => false,
            'title' => __('SEO dashboard'),
        ]);
    }

    protected function aiRunsRemainingLabel($owner): ?string
    {
        if (! $owner) {
            return null;
        }
        $limit = SeoPlanLimits::aiRunsPerMonth($owner);
        if ($limit === -1) {
            return __('Unlimited AI runs');
        }
        $used = SeoAuditLimitGuard::billableAiSeoRunsThisCalendarMonth($owner);

        return __(':left AI runs left this month', ['left' => max(0, $limit - $used)]);
    }

    protected function nonAiRemainingLabel($owner): ?string
    {
        if (! $owner) {
            return null;
        }
        $limit = SeoPlanLimits::auditsPerMonth($owner);
        if ($limit === -1) {
            return null;
        }
        $used = SeoAuditLimitGuard::nonAiAuditCountThisCalendarMonth($owner);

        return __(':left non-AI audits left this month', ['left' => max(0, $limit - $used)]);
    }

    protected function aiCostLabel(int $cost): string
    {
        if ($cost === 1) {
            return __('1 credit');
        }

        return __(':count credits', ['count' => $cost]);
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