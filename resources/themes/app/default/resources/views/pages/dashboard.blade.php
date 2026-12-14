@component(theme_view('layouts.app', 'app'), ['title' => __('Dashboard')])
    @php
        $widthClasses = [
            'compact' => 'lg:col-span-4',
            'half' => 'lg:col-span-6',
            'wide' => 'lg:col-span-8',
            'full' => 'lg:col-span-12',
        ];
    @endphp

    <div class="space-y-8 lg:space-y-10">
        @if (($welcomeItems ?? []) !== [])
            <div class="space-y-7 lg:space-y-8">
                @foreach ($welcomeItems as $item)
                    <section>
                        {!! $item['content'] !!}
                    </section>
                @endforeach
            </div>
        @endif

        @if ($dashboardItems === [])
            <x-ui.empty
                :title="__('No dashboard items registered')"
                :description="__('Start by registering widgets from admin modules with register_admin_dashboard_item().')"
            />
        @else
            <div class="grid gap-x-5 gap-y-8 lg:gap-y-10 lg:grid-cols-12">
                @foreach ($dashboardItems as $item)
                    <section class="{{ $widthClasses[$item['width'] ?? 'half'] ?? $widthClasses['half'] }}">
                        {!! $item['content'] !!}
                    </section>
                @endforeach
            </div>
        @endif
    </div>
@endcomponent
