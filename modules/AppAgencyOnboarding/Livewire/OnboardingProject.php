<?php

namespace Modules\AppAgencyOnboarding\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;

class OnboardingProject extends Component
{
    public string $name = '';

    public string $website = '';

    public string $industry = 'ecommerce';

    public function mount(): void
    {
        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();
        abort_unless($user !== null && $onboarding->hasPortalProjectOnboardingAccess($user), 403);

        if ($user && ! $user->isSuperAdmin() && ! $onboarding->hasChosenOnboardingPlan($user)) {
            $this->redirectRoute('portal.onboarding.plan', navigate: true);

            return;
        }

        $creatingAnotherProject = request()->routeIs('portal.projects.create');

        if ($creatingAnotherProject) {
            $onboarding->beginAdditionalProject($user);
        } elseif ($onboarding->isAddingAdditionalProject()) {
            $this->redirectRoute('portal.projects.create', navigate: true);

            return;
        }

        $step = $onboarding->currentStep($user);

        if ($step === 'done' && ! $onboarding->isAddingAdditionalProject()) {
            $this->redirectRoute('portal.agents.social.overview', navigate: false);

            return;
        }

        if ($creatingAnotherProject && ! $onboarding->isComplete($user)) {
            $onboarding->clearAddingAdditionalProject();
            $this->redirectRoute('portal.onboarding.project', navigate: true);

            return;
        }

        $draft = $onboarding->draftProject($user);

        if ($draft && trim((string) $draft->name) !== '') {
            $this->name = (string) $draft->name;
            $this->website = (string) ($draft->website ?? '');
            $this->industry = (string) ($draft->industry ?? 'ecommerce');
        }

        if (old('name') !== null) {
            $this->name = (string) old('name', $this->name);
            $this->website = (string) old('website', $this->website);
            $this->industry = (string) old('industry', $this->industry);
        }
    }

    public function back(): mixed
    {
        $user = auth()->user();
        $onboarding = app(AgencyOnboarding::class);

        abort_unless($user !== null, 403);

        return $this->redirect($onboarding->projectStepBackUrl($user), navigate: false);
    }

    public function render(): View
    {
        $industries = config('modules.appagencyonboarding.industry_options', []);
        $user = auth()->user();
        $onboarding = app(AgencyOnboarding::class);
        $stepper = $user !== null
            ? $onboarding->stepperForPage($user, 'project')
            : ['variant' => 'full', 'current' => 2];

        $addingAdditionalProject = $user !== null && $onboarding->isAddingAdditionalProject();
        $agents = AgentCatalog::all();
        $maxAgents = $user !== null ? $onboarding->maxSelectableAgents($user) : count($agents);
        $defaultSelectedAgents = $addingAdditionalProject
            ? $onboarding->defaultSetupSelectedAgents()
            : [];

        $isIndividual = $user?->signedUpAsIndividual() ?? false;

        $pageTitle = $addingAdditionalProject
            ? __('Add a project')
            : ($isIndividual ? __('Set up your workspace') : __('Create your project'));

        $projectHeadline = $addingAdditionalProject
            ? __('Add a project')
            : ($isIndividual ? __('Set up your workspace') : __('Create your project'));

        $projectSubheadline = $isIndividual
            ? __('Your workspace is your brand. Add your site, pick agents, and tell us your goals — the same flow agencies use for each client.')
            : __('A project is one brand or client. Each project gets its own agents and dashboards.');

        return view('appagencyonboarding::livewire.onboarding-project', [
            'currentStep' => $stepper['current'],
            'stepperVariant' => $stepper['variant'],
            'hideStepper' => $addingAdditionalProject,
            'addingAdditionalProject' => $addingAdditionalProject,
            'projectStepBackUrl' => $user !== null ? $onboarding->projectStepBackUrl($user) : route('portal.onboarding.plan'),
            'industries' => $industries,
            'planName' => $user?->plan?->name ?? __('No plan'),
            'agents' => $agents,
            'maxAgents' => $maxAgents,
            'defaultSelectedAgents' => $defaultSelectedAgents,
            'projectHeadline' => $projectHeadline,
            'projectSubheadline' => $projectSubheadline,
            'isIndividualWorkspace' => $isIndividual,
        ])->layout('appagencyonboarding::layouts.portal-shell', [
            'title' => $pageTitle,
        ]);
    }
}
