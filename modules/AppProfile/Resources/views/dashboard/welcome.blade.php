@php
    $creditRemainingLabel = $credits['unlimited']
        ? __('Unlimited')
        : number_format((int) ($credits['remaining'] ?? 0));
    $displayName = $user?->name ?: $user?->username ?: __('there');
@endphp

<div class="workspace-member-welcome min-w-0 max-w-full" data-portal-tour="dashboard-welcome">
    <section
        class="overflow-hidden rounded-[1.55rem] border px-5 py-6 sm:px-7 sm:py-7"
        style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15, 23, 42, 0.16);"
    >
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em]" style="color: var(--theme-muted-text-color);">
                    {{ $dateBadge ?? mb_strtoupper(now()->translatedFormat('j F Y')) }}
                </p>
                <p class="mt-1.5 text-[11px] font-semibold uppercase tracking-[0.16em]" style="color: var(--theme-muted-text-color);">
                    {{ $roleLabel ?? __('Team member') }}
                </p>
                <h1 class="mt-4 text-[1.65rem] font-semibold tracking-[-0.04em] sm:text-[1.85rem]" style="color: var(--theme-header-text-color);">
                    {{ __('Welcome back, :name', ['name' => $displayName]) }}
                </h1>
                <p class="mt-2 text-sm leading-6" style="color: var(--theme-muted-text-color);">
                    {{ __('You\'re working in :workspace.', ['workspace' => $workspaceTeamName ?? __('Workspace')]) }}
                </p>
            </div>

            <div class="grid w-full shrink-0 gap-3 sm:grid-cols-2 lg:w-auto lg:min-w-[18rem]">
                <div
                    class="rounded-[1.1rem] border px-4 py-3.5"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.48); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
                >
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Available credits') }}</p>
                    <p class="mt-2 text-lg font-semibold tracking-[-0.02em]" style="color: var(--theme-success-color);">{{ $creditRemainingLabel }}</p>
                </div>
                <div
                    class="rounded-[1.1rem] border px-4 py-3.5"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.48); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
                >
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Agency') }}</p>
                    <p class="mt-2 text-lg font-semibold tracking-[-0.02em]" style="color: var(--theme-header-text-color);">{{ $agencyName ?? __('Agency') }}</p>
                </div>
            </div>
        </div>
    </section>
</div>