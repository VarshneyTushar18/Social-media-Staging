<a
    href="{{ $link['href'] }}"
    @if($previewEmbed ?? false) wire:navigate @endif
    @class(array_merge(
        [
            'shrink-0 font-medium transition',
            $linkClassSize ?? 'text-sm',
        ],
        $navContrastLight
            ? ['text-slate-300 hover:text-white']
            : ['text-slate-600 hover:text-slate-900']
    ))
    @if (! empty($linkCloseMobile))
        x-on:click="mobileNav = false"
    @endif
>{{ $link['label'] }}</a>