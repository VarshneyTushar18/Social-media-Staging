<?php

namespace Modules\AppSEO\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppWebsiteBuilder\Support\GooglePageSpeedClient;
use Modules\AppWebsiteBuilder\Support\WebsiteExternalPageSnapshot;
use RuntimeException;
use Throwable;

#[Title('PageSpeed Insights')]
class SeoPageSpeedInsights extends Component
{
    public string $auditUrl = '';

    public string $strategy = 'mobile';

    /** @var array<string, mixed>|null */
    public ?array $report = null;

    public function mount(): void
    {
        $this->guardAgent();
    }

    public function runPageSpeedTest(
        GooglePageSpeedClient $client,
        WebsiteExternalPageSnapshot $snapshots,
    ): void {
        $this->guardAgent();
        $this->resetErrorBag();
        $this->report = null;

        $this->validate([
            'auditUrl' => ['required', 'string', 'max:2048'],
            'strategy' => ['required', 'in:mobile,desktop'],
        ]);

        if (! $client->isConfigured()) {
            $this->addError('auditUrl', __('PageSpeed API key is not configured. Ask your admin to add it under AI Settings → SEO integrations.'));

            return;
        }

        try {
            @set_time_limit(60);
            $snapshots->assertSafePublicUrl($this->auditUrl);
            $payload = $client->fetchReport($this->auditUrl, $this->strategy);

            if ($payload === null) {
                throw new RuntimeException(__('PageSpeed could not analyze this URL. Check the API key quota and that the URL is publicly reachable.'));
            }

            $this->report = $payload;
            $this->js('document.getElementById("pagespeed-report")?.scrollIntoView({ behavior: "smooth", block: "start" })');
        } catch (RuntimeException $exception) {
            $this->addError('auditUrl', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('auditUrl', __('Could not run PageSpeed. Try again in a moment.'));
        }
    }

    public function render(): View
    {
        $this->syncAgentContext();
        $user = auth()->user();
        $client = app(GooglePageSpeedClient::class);

        return view('appseo::livewire.seo-pagespeed-insights', [
            'project' => app(AgencyOnboarding::class)->activeProject($user),
            'pageSpeedConfigured' => $client->isConfigured(),
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => false,
            'title' => __('PageSpeed Insights'),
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