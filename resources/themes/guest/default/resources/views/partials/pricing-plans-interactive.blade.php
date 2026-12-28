@php
    $pricing = $pricing ?? [];
    $planTypes = $planTypes ?? collect();
    $defaultType = (int) ($defaultType ?? ($planTypes->keys()->first() ?? 1));
    $actionsView = $actionsView ?? theme_view('partials.pricing-plan-card-actions-marketing', 'guest');
    $actionContext = $actionContext ?? [];
    $planDescriptionFallback = $planDescriptionFallback ?? __('A practical plan for daily publishing, media organization, team coordination, and automation.');
    $reveal = $reveal ?? true;
    $showBillingToggle = $showBillingToggle ?? true;
    $toggleWrapperClass = $toggleWrapperClass ?? 'mb-2 flex justify-center pb-4';
    $plansWrapperClass = $plansWrapperClass ?? '';
    $enableRevealAssets = $enableRevealAssets ?? false;
@endphp

@if ($enableRevealAssets && $reveal)
    @include(theme_view('partials.pricing-reveal-assets', 'guest'))
@endif

<div x-data="{ type: {{ $defaultType }} }">
    @if ($showBillingToggle)
        @include(theme_view('partials.pricing-billing-type-toggle', 'guest'), [
            'planTypes' => $planTypes,
            'toggleWrapperClass' => $toggleWrapperClass,
        ])
    @endif

    <div class="{{ $plansWrapperClass }}">
        @include(theme_view('partials.pricing-plans-by-type', 'guest'), [
            'pricing' => $pricing,
            'planTypes' => $planTypes,
            'actionsView' => $actionsView,
            'actionContext' => $actionContext,
            'planDescriptionFallback' => $planDescriptionFallback,
            'reveal' => $reveal,
        ])
    </div>
</div>