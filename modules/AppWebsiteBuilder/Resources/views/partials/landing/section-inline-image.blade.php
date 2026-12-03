@php
    $imageUrl = trim((string) ($imageUrl ?? ''));
    $imageAlt = trim((string) ($imageAlt ?? ''));
    $aspectClass = (string) ($aspectClass ?? 'aspect-[21/9]');
    $wrapperClass = trim((string) ($wrapperClass ?? 'mb-8'));
    $imgClass = trim((string) ($imgClass ?? 'w-full rounded-2xl shadow-lg object-cover object-center'));
    $fallbackKey = (string) ($fallbackKey ?? 'about');
@endphp

@if ($imageUrl !== '')
    <figure @class([$wrapperClass])>
        <img
            src="{{ $imageUrl }}"
            alt="{{ $imageAlt }}"
            @class([$aspectClass, $imgClass])
            loading="lazy"
            referrerpolicy="no-referrer"
            decoding="async"
            @if (filled($imageFallbacks[$fallbackKey] ?? null))
                onerror="this.onerror=null;this.src=@js($imageFallbacks[$fallbackKey] ?? '');"
            @endif
        />
    </figure>
@endif