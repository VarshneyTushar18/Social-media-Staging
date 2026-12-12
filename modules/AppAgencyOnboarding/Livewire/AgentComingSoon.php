<?php

namespace Modules\AppAgencyOnboarding\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;

#[Title('Coming soon')]
class AgentComingSoon extends Component
{
    public string $agent = '';

    public function mount(string $agent): void
    {
        $this->agent = $agent;

        abort_unless(AgentCatalog::get($agent) !== null, 404);
        abort_unless(AgentCatalog::isPreview($agent), 404);

        $user = auth()->user();
        $onboarding = app(AgencyOnboarding::class);

        abort_unless($user && $onboarding->isComplete($user), 403);
    }

    public function render(): View
    {
        $agent = AgentCatalog::get($this->agent) ?? [];

        return view('appagencyonboarding::livewire.agent-coming-soon', [
            'agent' => $agent,
            'agentKey' => $this->agent,
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => false,
            'title' => __('Coming soon'),
        ]);
    }
}