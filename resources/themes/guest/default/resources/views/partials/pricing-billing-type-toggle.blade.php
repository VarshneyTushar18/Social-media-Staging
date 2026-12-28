@php
    $planTypes = $planTypes ?? collect();
    $toggleWrapperClass = $toggleWrapperClass ?? 'flex justify-center';
    $toggleSurfaceClass = $toggleSurfaceClass ?? 'inline-flex items-center gap-1 rounded-full border border-white/10 bg-white/[0.03] p-1.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.05)]';
    $toggleOuterAttributes = $toggleOuterAttributes ?? '';
@endphp

@if ($planTypes->count() > 1)
    <div class="{{ $toggleWrapperClass }}" {!! $toggleOuterAttributes !!}>
        <div class="{{ $toggleSurfaceClass }}">
            @foreach ($planTypes as $typeKey => $typeLabel)
                <button
                    type="button"
                    x-on:click="type = {{ $typeKey }}; window.dispatchEvent(new CustomEvent('pricing-feature-popover-close-all'))"
                    :class="type === {{ $typeKey }} ? 'bg-emerald-500 text-white shadow-[0_12px_24px_-18px_rgba(16,185,129,0.6)]' : 'text-white/58 hover:bg-white/[0.05] hover:text-white'"
                    class="rounded-full px-5 py-2.5 text-sm font-semibold transition"
                >
                    {{ $typeLabel }}
                </button>
            @endforeach
        </div>
    </div>
@endif