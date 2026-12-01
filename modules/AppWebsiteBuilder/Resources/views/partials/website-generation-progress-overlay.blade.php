@php
    $aiImagesEnabled = (bool) ($aiImagesEnabled ?? false);

    $generationSteps = [
        [
            'id' => 'content',
            'label' => __('Writing your site content'),
            'detail' => __('AI is drafting headlines, services, highlights, FAQ, and contact copy.'),
            'ms' => 14000,
        ],
        [
            'id' => 'layout',
            'label' => __('Choosing layout & colors'),
            'detail' => __('Applying layout, theme surface, and brand colors from your prompt.'),
            'ms' => 4500,
        ],
        [
            'id' => 'icons',
            'label' => __('Adding icons & sections'),
            'detail' => __('Polishing service and highlight icons and section structure.'),
            'ms' => 3500,
        ],
        [
            'id' => 'save',
            'label' => __('Saving your draft'),
            'detail' => __('Creating your site record so preview can open.'),
            'ms' => 2500,
        ],
    ];

    if ($aiImagesEnabled) {
        $generationSteps[] = [
            'id' => 'photos',
            'label' => __('Generating AI images'),
            'detail' => __('Creating images for your landing page. This may take a few minutes.'),
            'ms' => 120000,
        ];
    }

    $generationSteps[] = [
        'id' => 'complete',
        'label' => __('Complete'),
        'detail' => __('Opening your site preview…'),
        'ms' => 3000,
    ];
@endphp

<div
    x-cloak
    x-show="open"
    class="fixed inset-0 z-[9999] flex items-center justify-center px-4 py-8"
    style="background: rgba(15, 23, 42, 0.78); backdrop-filter: blur(8px);"
    role="dialog"
    aria-modal="true"
    aria-labelledby="website-gen-progress-title"
    aria-live="polite"
    x-data="{
        open: false,
        activeIndex: 0,
        timer: null,
        steps: @js($generationSteps),
        start() {
            this.stop();
            this.open = true;
            this.activeIndex = 0;
            this.scheduleNext();
        },
        stop() {
            this.open = false;
            if (this.timer) {
                clearTimeout(this.timer);
                this.timer = null;
            }
        },
        scheduleNext() {
            const step = this.steps[this.activeIndex];
            const delay = step?.ms ?? 2500;
            if (this.timer) {
                clearTimeout(this.timer);
            }
            if (this.activeIndex >= this.steps.length - 1) {
                return;
            }
            if (step?.id === 'photos') {
                return;
            }
            this.timer = setTimeout(() => {
                if (this.activeIndex < this.steps.length - 1) {
                    this.activeIndex += 1;
                    this.scheduleNext();
                }
            }, delay);
        },
        finishFromServer() {
            const completeIdx = this.steps.length - 1;
            const photosIdx = this.steps.findIndex((step) => step?.id === 'photos');

            if (this.timer) {
                clearTimeout(this.timer);
                this.timer = null;
            }

            const showComplete = () => {
                this.activeIndex = completeIdx;
                this.timer = setTimeout(() => this.stop(), 1600);
            };

            if (photosIdx >= 0 && this.activeIndex < photosIdx) {
                this.activeIndex = photosIdx;
                this.timer = setTimeout(showComplete, 500);

                return;
            }

            if (photosIdx >= 0 && this.activeIndex === photosIdx) {
                this.timer = setTimeout(showComplete, 400);

                return;
            }

            showComplete();
        },
        stepStatus(index) {
            if (index < this.activeIndex) return 'done';
            if (index === this.activeIndex) return 'active';
            return 'pending';
        },
        stepIconClass(index) {
            const status = this.stepStatus(index);
            if (status === 'done') return 'fa-check';
            if (status === 'active') return 'fa-spinner fa-spin';
            return 'fa-circle text-[8px]';
        },
        stepIconStyle(index) {
            const status = this.stepStatus(index);
            if (status === 'done') return 'background: rgba(16,185,129,0.16); color: rgb(5,150,105);';
            if (status === 'active') return 'background: rgba(var(--theme-accent-rgb), 0.16); color: var(--theme-accent);';
            return 'background: rgba(var(--theme-border-color-rgb), 0.35); color: var(--theme-muted-text-color);';
        },
    }"
    x-on:website-gen-progress-start.window="start()"
    x-on:website-gen-progress-stop.window="finishFromServer()"
    x-on:livewire:navigating.window="stop()"
>
    <div
        class="w-full max-w-md overflow-hidden rounded-[1.25rem] border shadow-[0_28px_80px_-24px_rgba(15,23,42,0.55)]"
        style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: var(--theme-surface-overlay);"
    >
        <div class="border-b px-5 py-4 sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
            <div class="flex items-start gap-3">
                <span
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                    style="background: rgba(var(--theme-accent-rgb), 0.14); color: var(--theme-accent);"
                >
                    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <h2 id="website-gen-progress-title" class="text-base font-semibold" style="color: var(--theme-header-text-color);">
                        {{ __('Building your website') }}
                    </h2>
                    <p class="mt-0.5 text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
                        {{ __('This can take a minute. Keep this tab open.') }}
                    </p>
                </div>
            </div>
        </div>

        <ol class="max-h-[min(60vh,28rem)] space-y-0 overflow-y-auto px-3 py-4 sm:px-4">
            @foreach ($generationSteps as $index => $step)
                <li
                    class="flex items-start gap-3 rounded-xl px-2 py-2.5 transition-colors"
                    x-bind:class="activeIndex === {{ $index }} ? 'bg-[color:rgba(var(--theme-accent-rgb),0.08)]' : ''"
                >
                    <span
                        class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                        x-bind:style="stepIconStyle({{ $index }})"
                    >
                        <i class="fa-solid" x-bind:class="stepIconClass({{ $index }})" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 pt-0.5">
                        <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">
                            {{ $step['label'] }}
                        </p>
                        @if (filled($step['detail'] ?? null))
                            <p
                                class="mt-0.5 text-xs leading-relaxed"
                                style="color: var(--theme-muted-text-color);"
                                x-show="activeIndex === {{ $index }}"
                                x-cloak
                            >
                                {{ $step['detail'] }}
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</div>

@once
    <script>
        document.addEventListener('livewire:init', () => {
            if (window.__websiteGenerateProgressHook) {
                return;
            }

            window.__websiteGenerateProgressHook = true;

            Livewire.hook('commit', ({ component, respond }) => {
                respond(() => {
                    const form = component.el?.querySelector?.('[data-website-generate-form][data-generating=\"true\"]');

                    if (!form) {
                        return;
                    }

                    form.setAttribute('data-generating', 'false');
                    window.dispatchEvent(new CustomEvent('website-gen-progress-stop'));
                });
            });
        });
    </script>
@endonce