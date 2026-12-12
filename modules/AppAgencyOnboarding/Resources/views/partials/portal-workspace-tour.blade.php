@php
    $tourSteps = [
        [
            'target' => '[data-portal-tour="dashboard-welcome"]',
            'title' => __('This is your dashboard'),
            'body' => __('Your home view: plan status, credits, and a quick snapshot of the workspace you just set up.'),
        ],
        [
            'target' => '[data-portal-tour="project-switcher"]',
            'title' => __('Your project lives here'),
            'body' => __('Use this menu to switch brands or clients. Everything you do stays tied to the active project.'),
        ],
        [
            'target' => '[data-portal-tour="sidebar-agents"]',
            'title' => __('Open your agents'),
            'body' => __('Social Media, SEO, Website Builder, and other tools are in the sidebar — pick one to start working.'),
        ],
        [
            'target' => null,
            'title' => __('You are ready'),
            'body' => __('Jump into any agent when you like. You can dismiss this and explore on your own.'),
        ],
    ];
@endphp

<div
    x-data="{
        active: true,
        stepIndex: 0,
        steps: @js($tourSteps),
        padding: 12,
        box: null,
        completing: false,
        get step() {
            return this.steps[this.stepIndex] ?? null;
        },
        get isLast() {
            return this.stepIndex >= this.steps.length - 1;
        },
        get hasSpotlight() {
            return Boolean(this.step?.target) && this.box !== null;
        },
        init() {
            document.body.style.overflow = 'hidden';
            this.$nextTick(() => this.measure());
            window.addEventListener('resize', () => this.measure());
            window.addEventListener('scroll', () => this.measure(), true);
        },
        measure() {
            this.box = null;
            const selector = this.step?.target;
            if (! selector) {
                return;
            }
            const element = document.querySelector(selector);
            if (! element) {
                return;
            }
            element.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'auto' });
            const rect = element.getBoundingClientRect();
            const pad = this.padding;
            this.box = {
                top: Math.max(12, rect.top - pad),
                left: Math.max(12, rect.left - pad),
                width: Math.min(rect.width + pad * 2, window.innerWidth - 24),
                height: rect.height + pad * 2,
            };
        },
        spotlightStyle() {
            if (! this.box) {
                return 'display: none;';
            }
            return `top: ${this.box.top}px; left: ${this.box.left}px; width: ${this.box.width}px; height: ${this.box.height}px;`;
        },
        panelStyle(side) {
            const veil = 'position: absolute; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);';
            if (! this.box) {
                return side === 'top' ? `${veil} top: 0; left: 0; right: 0; bottom: 0;` : 'display: none;';
            }
            const b = this.box;
            const bottomEdge = b.top + b.height;
            const rightEdge = b.left + b.width;
            if (side === 'top') {
                return `${veil} top: 0; left: 0; right: 0; height: ${b.top}px;`;
            }
            if (side === 'bottom') {
                return `${veil} top: ${bottomEdge}px; left: 0; right: 0; bottom: 0;`;
            }
            if (side === 'left') {
                return `${veil} top: ${b.top}px; left: 0; width: ${b.left}px; height: ${b.height}px;`;
            }
            return `${veil} top: ${b.top}px; left: ${rightEdge}px; right: 0; height: ${b.height}px;`;
        },
        ringStyle() {
            if (! this.box) {
                return 'display: none;';
            }
            return `${this.spotlightStyle()} position: absolute; border-radius: 16px; pointer-events: none; box-shadow: 0 0 0 3px #ffffff, 0 0 0 8px rgba(255, 255, 255, 0.18), 0 20px 50px -12px rgba(0, 0, 0, 0.5);`;
        },
        async finish() {
            if (this.completing) {
                return;
            }
            this.completing = true;
            try {
                await fetch(@js(route('portal.dashboard.tour.complete')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        Accept: 'application/json',
                    },
                    body: '{}',
                });
            } catch (e) {
            }
            this.active = false;
            document.body.style.overflow = '';
        },
        next() {
            if (this.isLast) {
                this.finish();
                return;
            }
            this.stepIndex += 1;
            this.$nextTick(() => this.measure());
        },
        back() {
            if (this.stepIndex <= 0) {
                return;
            }
            this.stepIndex -= 1;
            this.$nextTick(() => this.measure());
        },
    }"
    x-cloak
    x-show="active"
    class="fixed inset-0 z-[260]"
    role="dialog"
    aria-modal="true"
    :aria-label="step?.title ?? @js(__('Workspace tour'))"
>
    {{-- Blurred, dimmed panels around the highlighted element; full-screen when nothing is highlighted --}}
    <template x-for="side in ['top', 'bottom', 'left', 'right']" :key="'portal-tour-panel-' + side">
        <div x-bind:style="panelStyle(side)" x-on:click.stop></div>
    </template>

    {{-- Clicks inside the highlight should not reach the page during the tour --}}
    <div
        x-show="hasSpotlight"
        x-bind:style="spotlightStyle() + ' position: absolute;'"
        x-on:click.stop
    ></div>

    <div x-show="hasSpotlight" x-bind:style="ringStyle()"></div>

    {{-- Bottom sheet: always opaque and readable --}}
    <div
        class="pointer-events-auto fixed bottom-0 left-0 right-0 z-[262] flex justify-center p-4 pb-6 sm:bottom-6 sm:p-0"
    >
        <div
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-[0_24px_60px_-24px_rgba(15,23,42,0.45)] sm:max-w-lg sm:p-6 dark:border-slate-700 dark:bg-slate-950"
        >
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500 dark:text-slate-400">
                    {{ __('Quick tour') }}
                    <span class="ml-2 tabular-nums normal-case tracking-normal text-slate-700 dark:text-slate-200">
                        <span x-text="stepIndex + 1"></span>/<span x-text="steps.length"></span>
                    </span>
                </p>
                <button
                    type="button"
                    class="text-sm font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100"
                    x-on:click="finish()"
                >
                    {{ __('Skip') }}
                </button>
            </div>

            <div class="mt-4 flex gap-1.5">
                <template x-for="(item, index) in steps" :key="'portal-tour-dot-' + index">
                    <span
                        class="h-1.5 rounded-full transition-all duration-200"
                        x-bind:class="index === stepIndex
                            ? 'w-8 bg-[var(--theme-accent,#2563eb)]'
                            : (index < stepIndex ? 'w-3 bg-[var(--theme-accent,#2563eb)]/50' : 'w-3 bg-slate-200 dark:bg-slate-700')"
                    ></span>
                </template>
            </div>

            <h2
                class="mt-4 text-xl font-semibold tracking-tight text-slate-900 dark:text-white"
                x-text="step?.title"
            ></h2>
            <p
                class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300"
                x-text="step?.body"
            ></p>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="hidden text-xs text-slate-500 sm:block dark:text-slate-400">
                    {{ __('Use Next to highlight each part of the app.') }}
                </p>
                <div class="flex gap-2 sm:ml-auto">
                    <button
                        type="button"
                        class="inline-flex h-11 flex-1 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:pointer-events-none disabled:opacity-40 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-900 sm:flex-none"
                        x-bind:disabled="stepIndex === 0"
                        x-on:click="back()"
                    >
                        {{ __('Back') }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-11 flex-1 items-center justify-center rounded-xl px-5 text-sm font-semibold text-white shadow-sm transition hover:opacity-95 sm:min-w-[9rem] sm:flex-none"
                        style="background: var(--theme-accent, #2563eb);"
                        x-on:click="next()"
                        x-text="isLast ? @js(__('Start working')) : @js(__('Next'))"
                    ></button>
                </div>
            </div>
        </div>
    </div>
</div>