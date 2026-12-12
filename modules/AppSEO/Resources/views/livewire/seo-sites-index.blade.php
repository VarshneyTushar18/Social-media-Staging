<div class="space-y-6 min-w-0">
    @php
        $projectName = $project?->name ?? __('Project');
    @endphp

    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('SEO')"
        :title="__('Sites')"
        :description="__('Watch public URLs for this project. Scores are filled in automatically by a weekly SEO health check. You do not need to run anything here.')"
    />

    @if (session('success'))
        <x-ui.alert variant="success" :description="session('success')" inline />
    @endif

    <x-ui.alert
        variant="info"
        inline
        :title="__('How saved sites work')"
    >
        <p class="text-sm/6 opacity-90">
            {{ __('Add a public URL to watch it. We do not scan when you save.') }}
            {{ __(':schedule we run a non-AI SEO health check on each saved URL, using your monthly non-AI audit allowance.', ['schedule' => $weeklySchedule]) }}
            {{ __('Open a site to see score trend and history. PageSpeed Insights and Health check are separate on-demand tools.') }}
        </p>
    </x-ui.alert>

    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <p class="text-sm" style="color: var(--theme-muted-text-color);">
            {{ __('Using :used of :max saved sites on this project.', ['used' => (int) $sitesUsed, 'max' => (int) $sitesMax]) }}
        </p>
        @if ($nonAiAuditsLabel)
            <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ $nonAiAuditsLabel }}</p>
        @endif
        <p class="text-sm" style="color: var(--theme-muted-text-color);">
            {{ __('If the monthly non-AI audit cap is reached, that week is skipped and we mark the site so you know.') }}
        </p>
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.input wire:model="url" :label="__('Page URL')" placeholder="https://example.com" autocomplete="off" :error="$errors->first('url')" wire:loading.attr="disabled" wire:target="addSite" />
            <x-ui.input wire:model="label" :label="__('Label')" placeholder="{{ __('Homepage') }}" autocomplete="off" maxlength="120" :error="$errors->first('label')" wire:loading.attr="disabled" wire:target="addSite" />
        </div>
        <x-ui.button type="button" wire:click="addSite" wire:loading.attr="disabled" wire:target="addSite">
            <span wire:loading.remove wire:target="addSite">{{ __('Add site') }}</span>
            <span wire:loading wire:target="addSite">{{ __('Saving…') }}</span>
        </x-ui.button>
    </x-ui.card>

    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <h2 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Saved for this project') }}</h2>
        @if ($sites->isEmpty())
            <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('No sites yet. Add a public URL above.') }}</p>
        @else
            <ul class="divide-y" style="border-color: rgba(var(--theme-border-color-rgb), 0.4);">
                @foreach ($sites as $site)
                    <li class="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $site->label }}</p>
                            <p class="mt-0.5 break-all text-xs" style="color: var(--theme-muted-text-color);">{{ $site->url }}</p>
                            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">
                                @if ($site->isCapSkipped())
                                    {{ __('Weekly re-check skipped: monthly audit cap reached.') }}
                                @elseif ($site->hasFailedCheckPending())
                                    {{ __('Last weekly check failed') }}
                                    @if ($site->last_failed_at)
                                        · {{ $site->last_failed_at->format('M d, Y') }}
                                    @endif
                                @elseif ($site->last_score !== null)
                                    {{ __('Last score') }}: {{ (int) $site->last_score }}
                                    @if ($site->last_audited_at)
                                        · {{ $site->last_audited_at->format('M d, Y') }}
                                    @endif
                                @else
                                    {{ __('Waiting for the first Sunday check. Saving a site does not run a scan.') }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-ui.button :href="route('portal.agents.seo.sites.show', $site)" variant="outline" size="sm" wire:navigate>
                                {{ __('Open') }}
                            </x-ui.button>
                            <x-ui.button type="button" variant="ghost" size="sm" wire:click="removeSite({{ (int) $site->id }})" wire:confirm="{{ __('Remove this saved site?') }}">
                                {{ __('Remove') }}
                            </x-ui.button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>