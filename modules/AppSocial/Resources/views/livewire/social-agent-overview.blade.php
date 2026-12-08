@php
    $projectName = $project?->name ?? __('Project');
@endphp

<div class="min-w-0 max-w-full space-y-8 lg:space-y-10">
    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('Social Media')"
        :title="__('Social Media overview')"
        :description="__('Publishing, channels, and AI Studio at a glance.')"
    />

    @include(theme_view('partials.dashboard-main-grid', 'app'), ['dashboardItems' => $dashboardItems])
</div>
