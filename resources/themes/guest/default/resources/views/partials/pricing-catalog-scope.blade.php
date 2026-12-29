@php
    $pricing = $pricing ?? [];
    $planTypes = $planTypes ?? collect();
    $defaultType = (int) ($defaultType ?? 1);
    $actionsView = $actionsView ?? theme_view('partials.pricing-plan-card-actions-marketing', 'guest');
    $actionContext = $actionContext ?? [];
    $planDescriptionFallback = $planDescriptionFallback ?? __('A practical plan for daily publishing, media organization, team coordination, and automation.');
    $reveal = $reveal ?? true;
@endphp

<style>
    @include(theme_view('partials.pricing-cards-styles', 'guest'))
</style>

<div
    class="guest-pricing-scope overflow-visible rounded-[1.75rem] border px-4 pb-6 pt-8 sm:px-6 lg:px-8"
>
    @include(theme_view('partials.pricing-plans-interactive', 'guest'), [
        'pricing' => $pricing,
        'planTypes' => $planTypes,
        'defaultType' => $defaultType,
        'actionsView' => $actionsView,
        'actionContext' => $actionContext,
        'planDescriptionFallback' => $planDescriptionFallback,
        'reveal' => $reveal,
        'showBillingToggle' => true,
        'toggleWrapperClass' => 'mb-2 flex justify-center pb-4',
        'plansWrapperClass' => '',
        'enableRevealAssets' => true,
    ])
</div>