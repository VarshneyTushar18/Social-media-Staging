<?php

namespace Modules\AppSEO\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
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
use Modules\AppWebsiteBuilder\Support\WebsiteUrlInput;
use RuntimeException;
use Throwable;

#[Title('SEO dashboard')]
class SeoAgentDashboard extends Component
{
    public string $auditUrl = '';

    /** @var array<string, mixed>|null */
    public ?array $auditResult = null;

    #[Url(as: 'run', history: true, except: null)]
    public ?int $auditRunId = null;

    public ?string $auditReportGeneratedAt = null;

    public bool $forceFreshAudit = false;

    public function mount(): void
    {
        $this->guardAgent();

        if ($this->auditRunId !== null && $this->auditRunId > 0) {
            $this->restoreAuditRunFromStorage($this->auditRunId);
        }
    }

    public function updatedAuditRunId(?int $runId): void
    {
        if ($runId === null || $runId < 1) {
            $this->auditResult = null;
            $this->auditReportGeneratedAt = null;

            return;
        }

        $this->restoreAuditRunFromStorage($runId);
    }

    public function loadAuditRun(int $runId): void
    {
        $this->guardAgent();

        $run = $this->findAuditRunForUser($runId);
        abort_unless($run, 404);

        $this->applyAuditRun($run, scroll: true);
    }

    public function clearAuditReport(): void
    {
        $this->auditResult = null;
        $this->auditRunId = null;
        $this->auditReportGeneratedAt = null;
    }

    public function runSeoAudit(WebsiteAuditRunner $runner, SeoAiBilling $billing): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $this->guardAgent();
        $this->resetErrorBag();
        $this->auditUrl = WebsiteUrlInput::normalize($this->auditUrl);
        $this->validate(['auditUrl' => WebsiteUrlInput::rules()], WebsiteUrlInput::messages('auditUrl'));

        try {
            @set_time_limit(90);
            $owner = SeoWorkspaceOwner::resolve($user) ?? $user;
            $payload = $runner->run($user, $this->auditUrl, (string) Str::uuid(), $this->forceFreshAudit);
            $run = $payload['run'] ?? null;
            if ($run instanceof WebsiteAuditRun) {
                $this->applyAuditRun($run, scroll: true);
            } else {
                $this->auditResult = $payload['result'];
                $this->auditRunId = null;
                $this->auditReportGeneratedAt = now()->format('M d, Y H:i');
            }

            session()->flash('success', $this->auditSuccessMessage($payload));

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

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function auditSuccessMessage(array $payload): string
    {
        if (! empty($payload['from_recent_run'])) {
            return __('Showing your latest report for this URL (same score, no new charge). Use “Run fresh audit” to scan again.');
        }

        if (! empty($payload['from_cache']) && empty($payload['from_recent_run'])) {
            return __('Cached public audit data (no charge, no monthly use).');
        }

        return __('SEO health check complete.');
    }

    protected function restoreAuditRunFromStorage(int $runId): void
    {
        $run = $this->findAuditRunForUser($runId);

        if ($run === null) {
            $this->auditResult = null;
            $this->auditRunId = null;
            $this->auditReportGeneratedAt = null;

            return;
        }

        $this->applyAuditRun($run, scroll: false);
    }

    protected function applyAuditRun(WebsiteAuditRun $run, bool $scroll = false): void
    {
        $result = $run->result;

        if (! is_array($result)) {
            $this->auditResult = null;
            $this->auditRunId = null;
            $this->auditReportGeneratedAt = null;

            return;
        }

        $this->auditResult = $result;
        $this->auditRunId = (int) $run->id;
        $this->auditReportGeneratedAt = $run->created_at?->format('M d, Y H:i');
        $label = trim((string) ($result['target_label'] ?? ''));
        if ($label !== '' && trim($this->auditUrl) === '') {
            $this->auditUrl = $label;
        }

        if ($scroll) {
            $this->js('document.getElementById("seo-audit-report")?.scrollIntoView({ behavior: "smooth", block: "start" })');
        }
    }

    protected function findAuditRunForUser(int $runId): ?WebsiteAuditRun
    {
        $user = auth()->user();

        if ($user === null || ! Schema::hasTable('website_audit_runs')) {
            return null;
        }

        $onboarding = app(AgencyOnboarding::class);
        $project = $onboarding->activeProject($user);

        return WebsiteAuditRun::query()
            ->where('owner_user_id', (int) $user->id)
            ->when(
                $project !== null,
                fn ($query) => $query->where('agency_project_id', $project->id),
                fn ($query) => $query->whereNull('agency_project_id'),
            )
            ->find($runId);
    }
}