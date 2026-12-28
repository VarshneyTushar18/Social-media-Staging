@php
    $pricing = $pricing ?? [];
    $planTypes = $planTypes ?? collect();
    $actionsView = $actionsView ?? theme_view('partials.pricing-plan-card-actions-marketing', 'guest');
    $actionContext = $actionContext ?? [];
    $planDescriptionFallback = $planDescriptionFallback ?? __('A practical plan for daily publishing, media organization, team coordination, and automation.');
    $reveal = $reveal ?? true;
@endphp

@foreach ($planTypes as $typeKey => $typeLabel)
    <div x-cloak x-show="type === {{ $typeKey }}" x-transition.opacity.duration.200ms style="display: none;">
        @include(theme_view('partials.pricing-plans-row', 'guest'), [
            'plans' => $pricing[$typeKey] ?? [],
            'typeLabel' => $typeLabel,
            'actionsView' => $actionsView,
            'actionContext' => $actionContext,
            'planDescriptionFallback' => $planDescriptionFallback,
            'reveal' => $reveal,
        ])
    </div>
@endforeach