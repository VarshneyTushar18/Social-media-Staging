@php
    $plansForType = \Pricing::orderPlansForCards($plans ?? []);
    $spotlightPlanId = \Pricing::resolveSpotlightPlanId($plansForType);
    $actionsView = $actionsView ?? theme_view('partials.pricing-plan-card-actions-marketing', 'guest');
    $actionContext = $actionContext ?? [];
    $planDescriptionFallback = $planDescriptionFallback ?? null;
@endphp

<div class="guest-pricing-row mx-auto w-full max-w-[82.04rem]">
    @foreach ($plansForType as $plan)
        @include(theme_view('partials.pricing-plan-card', 'guest'), [
            'plan' => $plan,
            'typeLabel' => $typeLabel,
            'isSpotlight' => \Pricing::isSpotlightPlan($plan, $spotlightPlanId),
            'actionsView' => $actionsView,
            'actionContext' => $actionContext,
            'planDescriptionFallback' => $planDescriptionFallback,
            'reveal' => $reveal ?? false,
        ])
    @endforeach
</div>