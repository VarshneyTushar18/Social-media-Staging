<?php

namespace Modules\AppSEO\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppSEO\Models\SeoPagespeedRun;
use Modules\AppSEO\Support\SeoPagespeedHistory;
use Modules\AppWebsiteBuilder\Support\GooglePageSpeedClient;
use Modules\AppWebsiteBuilder\Support\WebsiteExternalPageSnapshot;
use Modules\AppWebsiteBuilder\Support\WebsiteUrlInput;
use RuntimeException;
use Throwable;

#[Title('PageSpeed Insights')]
class SeoPageSpeedInsights extends Component
{
    public string $auditUrl = '';

    public string $strategy = 'mobile';

    /** @var array{mobile?: array<string, mixed>|null, desktop?: array<string, mixed>|null}|null */
    public ?array $reports = null;

    #[Url(as: 'run', history: true, except: null)]
    public ?int $runId = null;

    public bool $forceFresh = false;

    public bool $usedCachedRun = false;

    public function mount(SeoPagespeedHistory $history): void
    {
        $this->guardAgent();

        if ($this->runId !== null && $this->runId > 0) {
            $this->restoreRun($this->runId);

            return;
        }

        $user = auth()->user();
        if ($user === null) {
            return;
        }

        $latest = $history->recentForActor($user, 1)[0] ?? null;
        if (is_array($latest) && (int) ($latest['run_id'] ?? 0) > 0) {
            $this->restoreRun((int) $latest['run_id']);
        }
    }

    public function updatedStrategy(mixed $value): void
    {
        if (! in_array($value, ['mobile', 'desktop'], true)) {
            $this->strategy = 'mobile';
        }
    }

    public function loadRun(int $runId): void
    {
        $this->guardAgent();
        abort_if($runId < 1, 404);
        $this->restoreRun($runId, scroll: true);
    }

    public function deleteRun(int $runId, SeoPagespeedHistory $history): void
    {
        $this->guardAgent();
        $user = auth()->user();
        abort_unless($user, 403);

        $run = $history->findForActor($user, $runId);
        abort_unless($run, 404);

        $run->delete();

        if ((int) $this->runId === $runId) {
            $this->reports = null;
            $this->runId = null;
        }
    }

    public function runPageSpeedTest(
        GooglePageSpeedClient $client,
        WebsiteExternalPageSnapshot $snapshots,
        SeoPagespeedHistory $history,
    ): void {
        $this->guardAgent();
        $this->resetErrorBag();
        $this->reports = null;
        $this->usedCachedRun = false;

        $this->auditUrl = WebsiteUrlInput::normalize($this->auditUrl);
        $this->validate([
            'auditUrl' => WebsiteUrlInput::rules(),
        ], WebsiteUrlInput::messages('auditUrl'));

        if (! $client->isConfigured()) {
            $this->addError('auditUrl', __('PageSpeed API key is not configured. Ask your admin to add it under AI Settings → SEO integrations.'));

            return;
        }

        $user = auth()->user();
        abort_unless($user, 403);

        try {
            @set_time_limit(90);
            $snapshots->assertSafePublicUrl($this->auditUrl);

            if (! $this->forceFresh) {
                $cached = $history->findRecentForUrl($user, $this->auditUrl);
                if ($cached instanceof SeoPagespeedRun) {
                    $this->applyRun($cached);
                    $this->usedCachedRun = true;
                    $this->js('document.getElementById("pagespeed-report")?.scrollIntoView({ behavior: "smooth", block: "start" })');

                    return;
                }
            }

            $payloads = $client->fetchMobileAndDesktopReports($this->auditUrl);

            if (($payloads['mobile'] ?? null) === null && ($payloads['desktop'] ?? null) === null) {
                throw new RuntimeException(__('PageSpeed could not analyze this URL. Check the API key quota and that the URL is publicly reachable.'));
            }

            $this->reports = $payloads;
            if (($this->reports[$this->strategy] ?? null) === null) {
                $this->strategy = ($this->reports['mobile'] ?? null) !== null ? 'mobile' : 'desktop';
            }

            $stored = $history->store($user, $this->auditUrl, $payloads);
            $this->runId = $stored?->id;
            $this->forceFresh = false;
            $this->js('document.getElementById("pagespeed-report")?.scrollIntoView({ behavior: "smooth", block: "start" })');
        } catch (RuntimeException $exception) {
            $this->addError('auditUrl', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('auditUrl', __('Could not run PageSpeed. Try again in a moment.'));
        }
    }

    public function render(SeoPagespeedHistory $history): View
    {
        $this->syncAgentContext();
        $user = auth()->user();
        $client = app(GooglePageSpeedClient::class);

        return view('appseo::livewire.seo-pagespeed-insights', [
            'project' => app(AgencyOnboarding::class)->activeProject($user),
            'pageSpeedConfigured' => $client->isConfigured(),
            'runHistory' => $user ? $history->recentForActor($user) : [],
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => false,
            'title' => __('PageSpeed Insights'),
        ]);
    }

    protected function restoreRun(int $runId, bool $scroll = false): void
    {
        $user = auth()->user();
        if ($user === null) {
            return;
        }

        $run = app(SeoPagespeedHistory::class)->findForActor($user, $runId);
        if (! $run instanceof SeoPagespeedRun) {
            $this->runId = null;

            return;
        }

        $this->applyRun($run);

        if ($scroll) {
            $this->js('document.getElementById("pagespeed-report")?.scrollIntoView({ behavior: "smooth", block: "start" })');
        }
    }

    protected function applyRun(SeoPagespeedRun $run): void
    {
        $this->usedCachedRun = false;
        $reports = is_array($run->reports) ? $run->reports : null;
        $this->reports = $reports;
        $this->runId = (int) $run->id;
        $this->auditUrl = (string) $run->url;

        if (! is_array($reports)) {
            return;
        }

        if (($reports[$this->strategy] ?? null) === null) {
            $this->strategy = ($reports['mobile'] ?? null) !== null ? 'mobile' : 'desktop';
        }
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
