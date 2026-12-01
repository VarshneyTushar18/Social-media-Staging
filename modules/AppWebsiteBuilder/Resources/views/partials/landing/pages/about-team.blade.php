@php
    $members = [
        ['name' => __('Leadership'), 'role' => __('Founder'), 'bio' => __('Sets direction and keeps quality high.')],
        ['name' => __('Operations'), 'role' => __('Customer success'), 'bio' => __('Makes sure every client feels supported.')],
        ['name' => __('Creative'), 'role' => __('Design & brand'), 'bio' => __('Shapes how :name shows up in the world.', ['name' => $siteName])],
    ];
@endphp

<section class="lp-brand-section scroll-mt-16 border-b px-4 py-12 sm:px-6 sm:py-16">
    <div class="mx-auto max-w-5xl text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Team') }}</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ __('People behind :name', ['name' => $siteName]) }}</h2>
    </div>
    <ul class="lp-grid-3 mx-auto mt-8 grid max-w-5xl gap-5 sm:mt-10">
        @foreach ($members as $member)
            <li class="lp-brand-card lp-service-square-card rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
                <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-full text-lg font-bold text-white" style="background: {{ $brand }};">
                    {{ mb_substr($member['name'], 0, 1) }}
                </span>
                <h3 class="mt-4 text-base font-semibold text-slate-900">{{ $member['name'] }}</h3>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $member['role'] }}</p>
                <p class="mt-2 text-sm text-slate-600">{{ $member['bio'] }}</p>
            </li>
        @endforeach
    </ul>
</section>