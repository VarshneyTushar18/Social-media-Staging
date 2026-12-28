@php
    $tourSteps = [
        [
            'target' => '[data-portal-tour="dashboard-welcome"]',
            'title' => __('This is your dashboard'),
            'body' => __('Your home view: plan status, credits, and a quick snapshot of the workspace you just set up.'),
            'placement' => 'bottom',
        ],
        [
            'target' => '[data-portal-tour="project-switcher"]',
            'title' => __('Your project lives here'),
            'body' => __('Use this menu to switch brands or clients. Everything you do stays tied to the active project.'),
            'placement' => 'bottom',
        ],
        [
            'target' => '[data-portal-tour="sidebar-agents"]',
            'title' => __('Open your agents'),
            'body' => __('Social Media, SEO, Website Builder, and other tools are in the sidebar — pick one to start working.'),
            'placement' => 'right',
        ],
        [
            'target' => null,
            'title' => __('You are ready'),
            'body' => __('Jump into any agent when you like. You can dismiss this and explore on your own.'),
            'placement' => 'center',
        ],
    ];
@endphp

<div
    x-data="{
        active: true,
        stepIndex: 0,
        steps: @js($tourSteps),
        agentsStepIndex: 2,
        padding: 12,
        box: null,
        card: null,
        cardArrow: null,
        completing: false,
        moving: false,
        agentsSidebarPrepared: false,
        get step() {
            return this.steps[this.stepIndex] ?? null;
        },
        get isLast() {
            return this.stepIndex >= this.steps.length - 1;
        },
        get hasSpotlight() {
            return Boolean(this.step?.target) && this.box !== null;
        },
        get isMobileViewport() {
            return window.matchMedia('(max-width: 1023px)').matches;
        },
        init() {
            document.body.style.overflow = 'hidden';
            this.$nextTick(() => this.focusStep(false));
            this._onResize = () => this.focusStep(false);
            window.addEventListener('resize', this._onResize);
        },
        destroy() {
            window.removeEventListener('resize', this._onResize);
            this.cleanupAgentsStep();
        },
        resetStepLayout() {
            this.box = null;
            this.card = null;
            this.cardArrow = null;
        },
        async prepareAgentsStep() {
            const shell = window.__appShellCurrent;
            if (! shell) {
                return;
            }

            if (this.isMobileViewport) {
                shell.sidebarOpen = true;
                await new Promise((resolve) => setTimeout(resolve, 320));
            } else if (shell.sidebarCollapsed) {
                shell.sidebarHovered = true;
                await new Promise((resolve) => setTimeout(resolve, 120));
            }

            this.agentsSidebarPrepared = true;
        },
        cleanupAgentsStep() {
            const shell = window.__appShellCurrent;
            if (! shell || ! this.agentsSidebarPrepared) {
                this.agentsSidebarPrepared = false;
                return;
            }

            if (this.isMobileViewport) {
                shell.sidebarOpen = false;
            }

            shell.sidebarHovered = false;
            this.agentsSidebarPrepared = false;
        },
        resolveStepElement(selector) {
            if (this.stepIndex !== this.agentsStepIndex) {
                return document.querySelector(selector);
            }

            if (this.isMobileViewport) {
                return document.querySelector('[data-portal-tour=sidebar-agents-mobile]')
                    || document.querySelector(selector);
            }

            return document.querySelector(selector);
        },
        agentsCardPlacement(box) {
            const gap = 16;
            const width = Math.min(420, Math.max(260, window.innerWidth - 24));
            const estimatedHeight = 280;

            if (this.isMobileViewport) {
                const top = Math.max(12, window.innerHeight - estimatedHeight - 24);
                const left = Math.max(12, (window.innerWidth - width) / 2);

                return { mode: 'mobile-bottom', top, left, width };
            }

            let left = box.left + box.width + gap;
            let top = box.top + (box.height / 2) - (estimatedHeight / 2);

            if (left + width > window.innerWidth - 12) {
                left = Math.max(12, window.innerWidth - width - 12);
                top = Math.min(box.top + box.height + gap, window.innerHeight - estimatedHeight - 12);
            }

            top = Math.max(12, Math.min(top, window.innerHeight - estimatedHeight - 12));
            left = Math.max(12, Math.min(left, window.innerWidth - width - 12));

            return { mode: 'right', top, left, width };
        },
        updateAgentsArrow(box, card) {
            if (this.stepIndex !== this.agentsStepIndex || ! box || ! card || card.mode === 'mobile-bottom') {
                this.cardArrow = null;
                return;
            }

            const arrowTop = box.top + (box.height / 2) - 8;
            const arrowLeft = card.left - 10;

            this.cardArrow = {
                top: Math.max(12, Math.min(arrowTop, window.innerHeight - 24)),
                left: Math.max(12, arrowLeft),
            };
        },
        async focusStep(animate = true) {
            if (this.moving) {
                return;
            }
            this.moving = true;
            this.cleanupAgentsStep();
            this.resetStepLayout();

            const selector = this.step?.target;
            if (! selector) {
                this.card = { mode: 'center' };
                this.moving = false;
                return;
            }

            if (this.stepIndex === this.agentsStepIndex) {
                await this.prepareAgentsStep();
            }

            const element = this.resolveStepElement(selector);
            if (! element) {
                this.cleanupAgentsStep();
                this.card = this.stepIndex === this.agentsStepIndex
                    ? this.agentsCardPlacement({ top: 0, left: 0, width: 0, height: 0 })
                    : { mode: 'center' };
                this.moving = false;
                return;
            }

            element.scrollIntoView({
                block: 'center',
                inline: 'nearest',
                behavior: animate ? 'smooth' : 'auto',
            });

            if (animate) {
                await new Promise((resolve) => setTimeout(resolve, 280));
            } else {
                await this.$nextTick();
            }

            const rect = element.getBoundingClientRect();
            const pad = this.padding;
            this.box = {
                top: Math.max(8, rect.top - pad),
                left: Math.max(8, rect.left - pad),
                width: Math.min(rect.width + pad * 2, window.innerWidth - 16),
                height: Math.min(rect.height + pad * 2, window.innerHeight - 16),
            };

            if (this.stepIndex === this.agentsStepIndex) {
                this.card = this.agentsCardPlacement(this.box);
                this.updateAgentsArrow(this.box, this.card);
            } else {
                this.card = this.cardPlacement(this.box, this.step?.placement || 'bottom');
            }

            this.moving = false;
        },
        cardPlacement(box, preferred) {
            const gap = 16;
            const width = Math.min(420, window.innerWidth - 24);
            const estimatedHeight = 280;
            const spaceBelow = window.innerHeight - (box.top + box.height);
            const spaceAbove = box.top;
            const spaceRight = window.innerWidth - (box.left + box.width);
            const spaceLeft = box.left;

            let mode = preferred;
            if (mode === 'bottom' && spaceBelow < estimatedHeight && spaceAbove > spaceBelow) {
                mode = 'top';
            }
            if (mode === 'top' && spaceAbove < estimatedHeight && spaceBelow > spaceAbove) {
                mode = 'bottom';
            }
            if (mode === 'right' && spaceRight < width + gap && spaceLeft > spaceRight) {
                mode = 'left';
            }
            if (mode === 'left' && spaceLeft < width + gap && spaceRight > spaceLeft) {
                mode = 'right';
            }

            let top = box.top;
            let left = box.left;

            if (mode === 'bottom') {
                top = box.top + box.height + gap;
                left = Math.min(Math.max(12, box.left), window.innerWidth - width - 12);
            } else if (mode === 'top') {
                top = Math.max(12, box.top - estimatedHeight - gap);
                left = Math.min(Math.max(12, box.left), window.innerWidth - width - 12);
            } else if (mode === 'right') {
                top = Math.min(Math.max(12, box.top), window.innerHeight - estimatedHeight - 12);
                left = Math.min(box.left + box.width + gap, window.innerWidth - width - 12);
            } else if (mode === 'left') {
                top = Math.min(Math.max(12, box.top), window.innerHeight - estimatedHeight - 12);
                left = Math.max(12, box.left - width - gap);
            } else {
                return { mode: 'center' };
            }

            if (top + estimatedHeight > window.innerHeight - 12) {
                top = Math.max(12, window.innerHeight - estimatedHeight - 12);
            }

            return { mode, top, left, width };
        },
        spotlightStyle() {
            if (! this.box) {
                return 'display: none;';
            }
            return `top: ${this.box.top}px; left: ${this.box.left}px; width: ${this.box.width}px; height: ${this.box.height}px; transition: top 0.28s ease, left 0.28s ease, width 0.28s ease, height 0.28s ease;`;
        },
        panelStyle(side) {
            const veil = 'position: absolute; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); transition: all 0.28s ease;';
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
            return `${this.spotlightStyle()} position: absolute; border-radius: 16px; pointer-events: none; box-shadow: 0 0 0 3px color-mix(in srgb, var(--theme-accent, #2563eb) 28%, white), 0 0 0 7px rgba(var(--theme-accent-rgb), 0.22), 0 20px 50px -12px rgba(0, 0, 0, 0.45);`;
        },
        cardStyle() {
            if (! this.card || this.card.mode === 'center') {
                return 'position: fixed; left: 50%; top: 50%; transform: translate(-50%, -50%); width: min(28rem, calc(100vw - 1.5rem));';
            }
            return `position: fixed; top: ${this.card.top}px; left: ${this.card.left}px; width: ${this.card.width}px; transform: none; bottom: auto; transition: top 0.28s ease, left 0.28s ease;`;
        },
        cardArrowStyle() {
            if (! this.cardArrow) {
                return 'display: none;';
            }
            return `position: fixed; top: ${this.cardArrow.top}px; left: ${this.cardArrow.left}px; width: 0; height: 0; border-top: 8px solid transparent; border-bottom: 8px solid transparent; border-right: 10px solid var(--theme-accent, #2563eb); z-index: 262; pointer-events: none; transition: top 0.28s ease, left 0.28s ease;`;
        },
        async finish() {
            if (this.completing) {
                return;
            }
            this.completing = true;
            this.cleanupAgentsStep();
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
            this.destroy();
        },
        async next() {
            if (this.moving) {
                return;
            }
            if (this.isLast) {
                this.finish();
                return;
            }
            this.stepIndex += 1;
            await this.focusStep(true);
        },
        async back() {
            if (this.moving || this.stepIndex <= 0) {
                return;
            }
            this.stepIndex -= 1;
            await this.focusStep(true);
        },
    }"
    x-init="init()"
    x-cloak
    x-show="active"
    class="fixed inset-0 z-[260]"
    role="dialog"
    aria-modal="true"
    :aria-label="step?.title ?? @js(__('Workspace tour'))"
>
    <template x-for="side in ['top', 'bottom', 'left', 'right']" :key="'portal-tour-panel-' + side">
        <div x-bind:style="panelStyle(side)" x-on:click.stop></div>
    </template>

    <div
        x-show="hasSpotlight"
        x-bind:style="spotlightStyle() + ' position: absolute;'"
        x-on:click.stop
    ></div>

    <div x-show="hasSpotlight" x-bind:style="ringStyle()"></div>

    <div x-show="cardArrow && !moving" x-bind:style="cardArrowStyle()" aria-hidden="true"></div>

    <div
        class="pointer-events-auto z-[262]"
        x-bind:style="cardStyle()"
        wire:ignore
    >
        <div
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-[0_24px_60px_-24px_rgba(15,23,42,0.45)] dark:border-slate-700 dark:bg-slate-950"
            x-show="!moving"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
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

            <div class="mt-6 flex items-center justify-between gap-3">
                <p class="hidden text-xs text-slate-500 sm:block dark:text-slate-400" x-show="!isLast">
                    {{ __('Next moves focus to the next area.') }}
                </p>
                <div class="ml-auto flex gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:pointer-events-none disabled:opacity-40 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-900"
                        x-bind:disabled="stepIndex === 0 || moving"
                        x-on:click="back()"
                    >
                        {{ __('Back') }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-11 min-w-[9rem] items-center justify-center rounded-xl px-5 text-sm font-semibold text-white shadow-sm transition hover:opacity-95 disabled:opacity-60"
                        style="background: var(--theme-accent, #2563eb);"
                        x-bind:disabled="moving"
                        x-on:click="next()"
                        x-text="isLast ? @js(__('Start working')) : @js(__('Next'))"
                    ></button>
                </div>
            </div>
        </div>
    </div>
</div>