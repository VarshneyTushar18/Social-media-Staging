<div class="space-y-6 min-w-0">
    @php
        $projectName = $project?->name ?? __('Project');
        $scores = collect($trend)->pluck('score')->map(fn ($score) => (int) $score)->all();
        $maxScore = max(100, $scores === [] ? 100 : max($scores));
        $count = max(1, count($scores));
        $siteHeaderDescription = __('Weekly SEO health history for :url. This page fills in automatically. It is not PageSpeed Insights.', [
            'url' => (string) $site->url,
        ]);
    @endphp

    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('Sites')"
        :title="$site->label"
        :description="$siteHeaderDescription"
        :translate-title="false"
        :translate-description="false"
    >
        <x-slot:actions>
            <x-ui.button :href="route('portal.agents.seo.sites')" variant="outline" size="sm" wire:navigate>
                {{ __('All sites') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.sub-header>

    @if ($site->isCapSkipped())
        <x-ui.alert
            variant="warning"
            inline
            :title="__('This week was skipped')"
            :description="__('The automatic weekly check did not run because this workspace reached its monthly non-AI audit allowance. The next weekly check will run if allowance remains.')"
        />
    @endif

    @if ($site->hasFailedCheckPending())
        <x-ui.alert
            variant="danger"
            inline
            :title="__('Last weekly check failed')"
            :description="trim((string) $site->last_error) !== '' ? (string) $site->last_error : __('We could not complete the automatic health check. We will try again on the next scheduled run.')"
        />
    @endif

    <x-ui.alert
        variant="info"
        inline
        :title="__('This page is automatic')"
    >
        <p class="text-sm/6 opacity-90">
            {{ __(':schedule we run a non-AI SEO health check on this URL and store the score here.', ['schedule' => $weeklySchedule]) }}
            {{ __('You do not click Run on this page. Use Health check if you need an audit now, or PageSpeed Insights for a Lighthouse test. A drop of 5 points or more sends a notification.') }}
        </p>
    </x-ui.alert>

    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <h2 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Score trend') }}</h2>
        <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('Each point is one weekly health score for this URL (0-100).') }}</p>
        @if ($scores === [])
            <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('No weekly checks yet. The first point appears after the Sunday automatic job. Until then this chart stays empty. That is expected.') }}</p>
        @else
            <svg viewBox="0 0 320 120" class="h-36 w-full" role="img" aria-label="{{ __('Score trend') }}">
                <polyline
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    class="text-indigo-500"
                    points="{{ collect($scores)->values()->map(function ($score, $index) use ($count, $maxScore) {
                        $x = $count === 1 ? 160 : ($index / max(1, $count - 1)) * 300 + 10;
                        $y = 110 - ($score / max(1, $maxScore) * 100);
                        return round($x, 1).','.round($y, 1);
                    })->implode(' ') }}"
                />
            </svg>
            <p class="text-xs" style="color: var(--theme-muted-text-color);">
                {{ implode(' · ', collect($trend)->map(fn ($point) => e((string) ($point['at'] ?? '')).' '.(int) ($point['score'] ?? 0))->all()) }}
            </p>
        @endif
    </x-ui.card>

    @if ($runs->count() >= 2)
    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <h2 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Compare two runs') }}</h2>
        <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('Pick an earlier week and a later week to see what improved or got worse.') }}</p>
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.select wire:model.live="compareFrom" :label="__('Earlier run')">
                <option value="">{{ __('Select') }}</option>
                @foreach ($runs as $run)
                    <option value="{{ (int) $run->id }}">{{ $run->created_at?->format('M d, Y H:i') ?? ('#'.$run->id) }} · {{ (int) (is_array($run->result) ? ($run->result['score'] ?? 0) : 0) }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select wire:model.live="compareTo" :label="__('Later run')">
                <option value="">{{ __('Select') }}</option>
                @foreach ($runs as $run)
                    <option value="{{ (int) $run->id }}">{{ $run->created_at?->format('M d, Y H:i') ?? ('#'.$run->id) }} · {{ (int) (is_array($run->result) ? ($run->result['score'] ?? 0) : 0) }}</option>
                @endforeach
            </x-ui.select>
        </div>
        @if (is_array($comparison))
            <p class="text-sm" style="color: var(--theme-header-text-color);">
                {{ __('Score') }}: {{ (int) $comparison['from_score'] }} → {{ (int) $comparison['to_score'] }}
                ({{ ((int) $comparison['delta']) >= 0 ? '+' : '' }}{{ (int) $comparison['delta'] }})
            </p>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase" style="color: var(--theme-muted-text-color);">{{ __('Improved') }}</p>
                    <ul class="mt-2 space-y-1 text-sm">
                        @forelse ($comparison['improved'] as $item)
                            <li>{{ e((string) $item) }}</li>
                        @empty
                            <li style="color: var(--theme-muted-text-color);">{{ __('None') }}</li>
                        @endforelse
                    </ul>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase" style="color: var(--theme-muted-text-color);">{{ __('Got worse') }}</p>
                    <ul class="mt-2 space-y-1 text-sm">
                        @forelse ($comparison['worse'] as $item)
                            <li>{{ e((string) $item) }}</li>
                        @empty
                            <li style="color: var(--theme-muted-text-color);">{{ __('None') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endif
    </x-ui.card>
    @endif

    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <h2 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Run history') }}</h2>
        <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('A dated list of automatic weekly health checks for this site.') }}</p>
        @if ($runs->isEmpty())
            <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('No weekly checks stored yet. History starts after the first Sunday job.') }}</p>
        @else
            <ul class="divide-y" style="border-color: rgba(var(--theme-border-color-rgb), 0.4);">
                @foreach ($runs as $run)
                    @php $score = (int) (is_array($run->result) ? ($run->result['score'] ?? 0) : 0); @endphp
                    <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ $run->created_at?->format('M d, Y H:i') ?? '' }}</p>
                        <p class="text-lg font-semibold tabular-nums" style="color: var(--theme-header-text-color);">{{ $score }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>
