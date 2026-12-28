@props(['features' => [], 'planPopoverScope' => 'plan'])

@php
    $featuresListed = collect($features)
        ->reject(fn ($feature) => is_string($feature['label'] ?? null) && (stripos($feature['label'], 'approval') !== false || stripos($feature['label'], 'approvals') !== false))
        ->values()
        ->all();
@endphp

<div
    class="relative mt-3 flex min-h-0 flex-1 flex-col"
    x-data="{
        planScope: @js($planPopoverScope),
        openFeatureId: null,
        activeTrigger: null,
        panelTop: -9999,
        panelLeft: -9999,
        toggle(featureId, btn) {
            if (this.openFeatureId === featureId) {
                this.openFeatureId = null;
                this.activeTrigger = null;
                return;
            }
            window.dispatchEvent(new CustomEvent('pricing-feature-popover-open', { detail: { id: featureId } }));
            this.openFeatureId = featureId;
            this.activeTrigger = btn;
            this.$nextTick(() => this.place(btn));
        },
        close() {
            this.openFeatureId = null;
            this.activeTrigger = null;
        },
        isOpen(featureId) {
            return this.openFeatureId === featureId;
        },
        place(btn) {
            if (! btn) {
                return;
            }
            const panelWidth = Math.min(288, window.innerWidth - 24);
            const rect = btn.getBoundingClientRect();
            let left = rect.right - panelWidth;
            left = Math.max(12, Math.min(left, window.innerWidth - panelWidth - 12));
            this.panelLeft = left;
            this.panelTop = rect.top;
            this.$nextTick(() => {
                const panel = this.$refs.floatingPanel;
                if (! panel) {
                    return;
                }
                const height = panel.offsetHeight;
                let top = rect.top - height - 10;
                if (top < 12) {
                    top = rect.bottom + 10;
                }
                if (top + height > window.innerHeight - 12) {
                    top = Math.max(12, window.innerHeight - height - 12);
                }
                this.panelTop = top;
            });
        },
    }"
    x-on:pricing-feature-popover-open.window="
        const id = $event.detail.id;
        if (id === openFeatureId) {
            return;
        }
        openFeatureId = String(id).startsWith(planScope + '-') ? id : null;
        if (openFeatureId !== id) {
            activeTrigger = null;
        }
    "
    x-on:pricing-feature-popover-close-all.window="close()"
    x-on:keydown.escape.window="close()"
    x-on:resize.window="if (openFeatureId && activeTrigger) { place(activeTrigger); }"
    x-on:scroll.window="if (openFeatureId && activeTrigger) { place(activeTrigger); }"
>
    <div class="nova-scrollbar min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain pr-1">
        @foreach ($featuresListed as $feature)
            @php($featurePopoverId = $planPopoverScope.'-'.$loop->index)
            <div class="flex items-center justify-between gap-2 py-1.5">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $feature['check'] ? 'bg-emerald-400/12 text-emerald-100' : 'bg-white/[0.05] text-white/36' }}">
                        <i class="fa-solid {{ $feature['check'] ? 'fa-check' : 'fa-minus' }} text-[10px]"></i>
                    </span>
                    <span class="truncate text-sm font-medium text-white/78">{{ $feature['label'] }}</span>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    @if (($feature['display'] ?? null) !== null && ($feature['display'] ?? '') !== '')
                        <span class="text-[11px] font-semibold tabular-nums text-white/48">{{ $feature['display'] }}</span>
                    @endif
                    @if (! empty($feature['subfeature']))
                        <button
                            type="button"
                            x-on:click.stop="toggle(@js($featurePopoverId), $el)"
                            x-bind:class="isOpen(@js($featurePopoverId)) ? 'text-cyan-200 ring-1 ring-cyan-400/45 bg-cyan-400/12 rounded-md' : 'text-white/42 hover:text-cyan-300/90'"
                            class="inline-flex h-7 w-7 items-center justify-center transition"
                            x-bind:aria-expanded="isOpen(@js($featurePopoverId))"
                            aria-label="{{ __('View included details') }}"
                        >
                            <i class="fa-regular fa-eye text-[13px]"></i>
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <template x-teleport="body">
        <div
            x-ref="floatingPanel"
            x-show="openFeatureId"
            x-cloak
            x-transition.opacity.duration.150ms
            x-on:click.outside="close()"
            x-bind:style="`top: ${panelTop}px; left: ${panelLeft}px;`"
            class="nova-scrollbar nova-popover-surface guest-pricing-feature-popover fixed z-[500] max-h-[min(22rem,calc(100vh-24px))] w-[min(18rem,calc(100vw-24px))] overflow-y-auto overflow-x-hidden rounded-[1.2rem] border border-violet-400/22 p-4 pr-3 shadow-[0_28px_70px_-32px_rgba(0,0,0,0.92)]"
            style="display: none; scrollbar-gutter: stable;"
        >
            @foreach ($featuresListed as $feature)
                @if (! empty($feature['subfeature']))
                    @php($featurePopoverId = $planPopoverScope.'-'.$loop->index)
                    <div x-show="openFeatureId === @js($featurePopoverId)" x-cloak style="display: none;">
                        @foreach (($feature['subfeature'] ?? []) as $tabGroup)
                            <div class="mb-4 last:mb-0">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-white/42">{{ $tabGroup['tab_name'] }}</p>
                                <div class="space-y-1.5">
                                    @foreach ($tabGroup['items'] as $sub)
                                        <div class="flex items-center justify-between gap-3 py-1">
                                            <div class="flex min-w-0 items-center gap-2">
                                                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $sub['check'] ? 'bg-emerald-400/12 text-emerald-100' : 'bg-white/[0.05] text-white/36' }}">
                                                    <i class="fa-solid {{ $sub['check'] ? 'fa-check' : 'fa-minus' }} text-[10px]"></i>
                                                </span>
                                                <span class="truncate text-xs font-medium text-white/78">{{ $sub['label'] }}</span>
                                            </div>
                                            @if (($sub['display'] ?? null) !== null && ($sub['display'] ?? '') !== '')
                                                <span class="shrink-0 text-[10px] font-semibold tabular-nums text-white/52">{{ $sub['display'] }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
    </template>
</div>