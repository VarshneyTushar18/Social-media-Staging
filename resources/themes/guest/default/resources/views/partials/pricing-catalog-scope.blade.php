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
    class="guest-pricing-scope overflow-hidden rounded-[1.75rem] border px-4 py-6 sm:px-6 lg:px-8"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background:
        radial-gradient(circle at 0% 0%, rgba(var(--theme-accent-rgb), 0.14), transparent 38%),
        radial-gradient(circle at 100% 0%, rgba(34, 211, 238, 0.08), transparent 34%),
        linear-gradient(180deg, rgba(8, 11, 22, 0.98) 0%, rgba(6, 8, 18, 0.96) 100%);
    "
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