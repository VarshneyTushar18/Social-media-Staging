@php
    $teamStyle = (string) ($layout['team'] ?? 'grid');
    $usePhase3Data = (bool) ($designPhase3 ?? false);

    $placeholderMembers = [
        ['name' => __('Leadership'), 'role' => __('Founder'), 'bio' => __('Sets direction and keeps quality high.')],
        ['name' => __('Operations'), 'role' => __('Customer success'), 'bio' => __('Makes sure every client feels supported.')],
        ['name' => __('Creative'), 'role' => __('Design & brand'), 'bio' => __('Shapes how :name shows up in the world.', ['name' => $siteName])],
    ];

    $members = $placeholderMembers;

    if ($usePhase3Data && is_array($structuredSection ?? null)) {
        $fromAi = [];
        foreach ((array) data_get($structuredSection, 'items', []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $name = trim((string) data_get($item, 'name', ''));
            if ($name === '') {
                continue;
            }
            $fromAi[] = [
                'name' => $name,
                'role' => trim((string) data_get($item, 'role', '')),
                'bio' => trim((string) data_get($item, 'blurb', data_get($item, 'bio', ''))),
            ];
        }
        if ($fromAi !== []) {
            $members = $fromAi;
        }
    }

    $sectionHeadline = trim((string) data_get($structuredSection ?? [], 'headline', ''));
    $title = $sectionHeadline !== ''
        ? $sectionHeadline
        : __('People behind :name', ['name' => $siteName]);

    $isLargeCards = $usePhase3Data && $teamStyle === 'large-cards';
    $isHoverGrid = $usePhase3Data && $teamStyle === 'grid-with-hover';
@endphp

<section class="lp-brand-section scroll-mt-16 border-b px-4 py-12 sm:px-6 sm:py-16">
    <div class="mx-auto max-w-5xl text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Team') }}</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $title }}</h2>
    </div>
    <ul @class([
        'mx-auto mt-8 max-w-5xl sm:mt-10',
        'lp-grid-3 grid gap-5' => ! $isLargeCards,
        'grid gap-6' => $isLargeCards,
        'sm:grid-cols-2' => $isLargeCards && count($members) > 1,
        'lg:grid-cols-2' => $isLargeCards && count($members) > 2,
    ])>
        @foreach ($members as $member)
            <li @class([
                'lp-brand-card lp-team-card rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm',
                'lp-team-card--hover' => $isHoverGrid,
                'sm:p-8 sm:text-left' => $isLargeCards,
            ])>
                <span @class([
                    'inline-flex items-center justify-center rounded-full font-bold text-white',
                    'mx-auto h-14 w-14 text-lg' => ! $isLargeCards,
                    'h-16 w-16 text-xl' => $isLargeCards,
                ]) style="background: {{ $brand }};">
                    {{ mb_substr($member['name'], 0, 1) }}
                </span>
                <h3 @class([
                    'text-base font-semibold text-slate-900',
                    'mt-4' => ! $isLargeCards,
                    'mt-5 text-lg sm:text-xl' => $isLargeCards,
                ])>{{ $member['name'] }}</h3>
                @if (($member['role'] ?? '') !== '')
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $member['role'] }}</p>
                @endif
                @if (($member['bio'] ?? '') !== '')
                    <p @class([
                        'mt-2 text-sm text-slate-600',
                        'sm:text-base leading-relaxed' => $isLargeCards,
                    ])>{{ $member['bio'] }}</p>
                @endif
            </li>
        @endforeach
    </ul>
</section>