@php
    $tourSteps = [
        [
            'target' => '[data-portal-tour="dashboard-welcome"]',
            'title' => __('Your workspace dashboard'),
            'body' => __('This is your home base — welcome message, plan status, credits, and a quick health check for your workspace.'),
        ],
        [
            'target' => '[data-portal-tour="project-switcher"]',
            'title' => __('Projects'),
            'body' => __('Each brand or client is a project. Switch here anytime — agents and data stay scoped to the project you pick.'),
        ],
        [
            'target' => '[data-portal-tour="sidebar-agents"]',
            'title' => __('Agents & tools'),
            'body' => __('Social, SEO, Website Builder, and more live in the sidebar. Open an agent to work in its dedicated dashboard.'),
        ],
        [
            'target' => '[data-portal-tour="plan-credits"]',
            'title' => __('Plan & credits'),
            'body' => __('Your package and AI credit balance are always visible here. Upgrade when you need more capacity.'),
        ],
        [
            'target' => null,
            'title' => __('You’re ready to go'),
            'body' => __('Explore your agents, publish content, and run campaigns. Enjoy your workspace!'),
        ],
    ];
@endphp

<div
    x-data="{
        active: true,
        stepIndex: 0,
        steps: @js($tourSteps),
        padding: 10,
        box: null,
        completing: false,
        get step() {
            return this.steps[this.stepIndex] ?? null;
        },
        get isLast() {
            return this.stepIndex >= this.steps.length - 1;
        },
        init() {
            document.body.style.overflow = 'hidden';
            this.$nextTick(() => this.measure());
            window.addEventListener('resize', () => this.measure());
            window.addEventListener('scroll', () => this.measure(), true);
        },
        destroy() {
            document.body.style.overflow = '';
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
            element.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'instant' in window ? 'instant' : 'auto' });
            const rect = element.getBoundingClientRect();
            const pad = this.padding;
            this.box = {
                top: Math.max(8, rect.top - pad),
                left: Math.max(8, rect.left - pad),
                width: rect.width + pad * 2,
                height: rect.height + pad * 2,
            };
        },
        spotlightStyle() {
            if (! this.box) {
                return 'display: none;';
            }
            return `top: ${this.box.top}px; left: ${this.box.left}px; width: ${this.box.width}px; height: ${this.box.height}px;`;
        },
        cardStyle() {
            if (! this.box) {
                return 'top: 50%; left: 50%; transform: translate(-50%, -50%); max-width: min(24rem, calc(100vw - 2rem));';
            }
            const margin = 16;
            const cardHeight = 220;
            let top = this.box.top + this.box.height + margin;
            if (top + cardHeight > window.innerHeight - 16) {
                top = Math.max(16, this.box.top - cardHeight - margin);
            }
            let left = this.box.left;
            const maxWidth = Math.min(380, window.innerWidth - 32);
            if (left + maxWidth > window.innerWidth - 16) {
                left = window.innerWidth - maxWidth - 16;
            }
            left = Math.max(16, left);
            return `top: ${top}px; left: ${left}px; width: ${maxWidth}px;`;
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
    <div
        class="absolute inset-0 bg-slate-950/55 backdrop-blur-[2px]"
        x-on:click.stop
    ></div>

    <div
        x-show="box"
        x-transition
        class="pointer-events-none absolute rounded-xl border-2 border-white/90 shadow-[0_0_0_9999px_rgba(15,23,42,0.55)]"
        style="transition: top 0.2s ease, left 0.2s ease, width 0.2s ease, height 0.2s ease;"
        x-bind:style="spotlightStyle()"
    ></div>

    <div
        class="absolute max-w-sm rounded-[1.25rem] border p-5 shadow-2xl"
        style="border-color: rgba(var(--theme-border-color-rgb), 0.65); background-color: var(--theme-surface-overlay, #fff);"
        x-bind:style="cardStyle()"
    >
        <p class="text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">
            <span x-text="stepIndex + 1"></span> / <span x-text="steps.length"></span>
        </p>
        <h2 class="mt-2 text-lg font-semibold tracking-tight" style="color: var(--theme-header-text-color);" x-text="step?.title"></h2>
        <p class="mt-2 text-sm leading-6" style="color: var(--theme-muted-text-color);" x-text="step?.body"></p>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <button
                type="button"
                class="text-sm font-semibold transition hover:opacity-80"
                style="color: var(--theme-muted-text-color);"
                x-on:click="finish()"
            >
                {{ __('Skip tour') }}
            </button>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-flex h-10 items-center justify-center rounded-xl border px-4 text-sm font-semibold transition hover:opacity-90 disabled:opacity-40"
                    style="border-color: var(--theme-border-color); color: var(--theme-header-text-color);"
                    x-bind:disabled="stepIndex === 0"
                    x-on:click="back()"
                >
                    {{ __('Back') }}
                </button>
                <button
                    type="button"
                    class="inline-flex h-10 items-center justify-center rounded-xl px-5 text-sm font-semibold text-white shadow-sm transition hover:opacity-95"
                    style="background: var(--theme-accent);"
                    x-on:click="next()"
                    x-text="isLast ? @js(__('Get started')) : @js(__('Next'))"
                ></button>
            </div>
        </div>
    </div>
</div>