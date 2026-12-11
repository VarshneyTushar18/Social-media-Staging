<div class="space-y-6 min-w-0">
    @php
        $projectName = $project?->name ?? __('Project');
    @endphp

    <div class="min-w-0 scroll-mt-[calc(var(--app-shell-header-height,79px)+0.75rem)] pt-2 sm:pt-3">
        <x-ui.sub-header
            :eyebrow="$projectName.' / '.__('SEO')"
            :title="__('SEO health check')"
            :description="__('Technical signals plus AI interpretation. Cached public fetches are free.')"
        />
    </div>

    @if (session('success'))
        <x-ui.alert variant="success" :description="session('success')" inline />
    @endif

    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <x-ui.input wire:model="auditUrl" :label="__('Website URL')" placeholder="https://example.com" />
        <p class="text-sm" style="color: var(--theme-muted-text-color);">
            {{ __('AI cost: :credits per successful run.', ['credits' => $aiCostLabel]) }}
            @if ($aiRunsRemaining)
                · {{ $aiRunsRemaining }}
            @endif
            @if ($nonAiRemaining)
                · {{ $nonAiRemaining }}
            @endif
        </p>
        <x-ui.button type="button" wire:click="runSeoAudit" wire:loading.attr="disabled">
            {{ __('Run health check') }}
        </x-ui.button>
    </x-ui.card>

    @if (is_array($auditResult))
        <x-ui.card class="p-6 sm:p-8 space-y-4">
            <h2 class="text-lg font-semibold" style="color: var(--theme-header-text-color);">
                {{ __('Score') }}: {{ (int) ($auditResult['score'] ?? 0) }}/100
            </h2>
            <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ e((string) ($auditResult['summary'] ?? '')) }}</p>
            @if (! empty($auditResult['fixes']))
                <ul class="space-y-2 text-sm">
                    @foreach ($auditResult['fixes'] as $fix)
                        <li wire:key="fix-{{ md5(json_encode($fix)) }}">
                            <strong>{{ e((string) ($fix['area'] ?? '')) }}</strong>:
                            {{ e((string) ($fix['issue'] ?? '')) }}
                            — {{ e((string) ($fix['recommendation'] ?? '')) }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    @endif

    @if (count($auditHistory ?? []) > 0)
        <x-ui.card class="p-6">
            <h2 class="text-base font-semibold mb-3" style="color: var(--theme-header-text-color);">{{ __('Recent audits') }}</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($auditHistory as $entry)
                    <li wire:key="hist-{{ $entry['run_id'] }}">{{ e((string) ($entry['label'] ?? '')) }}</li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</div>