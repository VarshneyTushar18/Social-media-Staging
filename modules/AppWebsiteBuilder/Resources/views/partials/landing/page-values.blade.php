@php
    $valuesStyle = (string) ($layout['values'] ?? 'icon-grid');
    $items = \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::valuesItems($content, $siteName);
@endphp

<section class="scroll-mt-16 border-b border-slate-100 bg-white px-4 py-12 sm:px-6 sm:py-16">
    <div class="mx-auto max-w-5xl">
        <div @class(['text-center' => $valuesStyle !== 'split-cards'])>
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Our values') }}</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900 md:text-2xl lg:text-3xl">{{ __('What drives :name', ['name' => $siteName]) }}</h2>
        </div>

        @if ($valuesStyle === 'list')
            <ul class="mx-auto mt-8 max-w-2xl space-y-4 sm:mt-10">
                @foreach ($items as $item)
                    <li class="lp-brand-card rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
                        <h3 class="text-base font-semibold text-slate-900">{{ $item['title'] }}</h3>
                        @if (($item['description'] ?? '') !== '')
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $item['description'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @elseif ($valuesStyle === 'split-cards')
            <ul class="lp-grid-2 mt-8 grid gap-5 sm:mt-10 sm:gap-6">
                @foreach ($items as $item)
                    <li class="lp-brand-card lp-card-copy flex h-full min-h-0 flex-col rounded-2xl border p-5 shadow-sm sm:p-6">
                        <h3 class="text-base font-semibold leading-snug text-slate-900">{{ $item['title'] }}</h3>
                        @if (($item['description'] ?? '') !== '')
                            <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">{{ $item['description'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="lp-grid-3 lp-highlight-grid lp-equal-row-cards mt-8 grid gap-5 sm:mt-10 sm:gap-6">
                @foreach ($items as $index => $item)
                    <li class="lp-brand-card lp-card-copy flex h-full min-h-0 flex-col rounded-2xl border p-5 text-center shadow-sm sm:p-6">
                        <span class="lp-brand-icon-fill mx-auto inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-sm font-bold">
                            {{ $index + 1 }}
                        </span>
                        <h3 class="mt-3 text-base font-semibold leading-snug text-slate-900">{{ $item['title'] }}</h3>
                        @if (($item['description'] ?? '') !== '')
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $item['description'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>