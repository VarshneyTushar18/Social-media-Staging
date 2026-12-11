<div class="space-y-6 min-w-0">
    @php
        $projectName = $project?->name ?? __('Project');
    @endphp

    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('SEO')"
        :title="__('PageSpeed Insights')"
        :description="__('Real Google Lighthouse scores for your URL — clear verdicts, vitals, and developer-ready fix list.')"
    />

    @unless ($pageSpeedConfigured)
        <x-ui.alert
            variant="warning"
            inline
            :description="__('Add the PageSpeed Insights API key under Admin → AI Settings → SEO integrations to enable tests.')"
        />
    @endunless

    <x-ui.card class="p-6 sm:p-8 space-y-5">
        <div class="grid gap-5 lg:grid-cols-[1fr_auto] lg:items-end">
            <div class="space-y-4">
                <x-ui.input wire:model="auditUrl" :label="__('Page URL')" placeholder="https://yoursite.com/page" autocomplete="off" />
                @error('auditUrl')
                    <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <x-ui.radio-group
                    name="psi_strategy"
                    wire:model.live="strategy"
                    :label="__('Test as')"
                    :options="[
                        ['value' => 'mobile', 'label' => __('Mobile (recommended)')],
                        ['value' => 'desktop', 'label' => __('Desktop')],
                    ]"
                    :value="$strategy"
                />
            </div>
            <x-ui.button type="button" wire:click="runPageSpeedTest" wire:loading.attr="disabled" wire:target="runPageSpeedTest" class="w-full lg:w-auto min-w-[11rem]">
                <span wire:loading.remove wire:target="runPageSpeedTest">
                    <i class="fa-solid fa-play mr-2 text-[11px]"></i>
                    {{ __('Analyze page') }}
                </span>
                <span wire:loading.flex wire:target="runPageSpeedTest" class="inline-flex items-center gap-2">
                    <x-ui.spinner size="sm" tone="white" />
                    {{ __('Running Lighthouse…') }}
                </span>
            </x-ui.button>
        </div>
        <p class="text-xs leading-relaxed" style="color: var(--theme-muted-text-color);">
            {{ __('Powered by Google PageSpeed Insights API. Typical runtime 20–40 seconds. Same URL data can improve Health check performance signals.') }}
        </p>
    </x-ui.card>

    @if (is_array($report))
        @include('appwebsitebuilder::partials.pagespeed-result-report', ['report' => $report])
    @elseif ($pageSpeedConfigured)
        <x-ui.card class="p-8 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl" style="background: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent);">
                <i class="fa-solid fa-gauge-high text-2xl"></i>
            </div>
            <h2 class="mt-4 text-lg font-semibold" style="color: var(--theme-header-text-color);">{{ __('See how fast your page feels') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm" style="color: var(--theme-muted-text-color);">
                {{ __('Enter a URL above to get performance, accessibility, SEO, and a prioritized fix list you can share with your team.') }}
            </p>
        </x-ui.card>
    @endif
</div>