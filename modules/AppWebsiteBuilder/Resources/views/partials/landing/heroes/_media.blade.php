@if ($heroBackgroundImage !== '')
    <div class="lp-hero-media pointer-events-none absolute inset-0" aria-hidden="true">
        <img
            src="{{ $heroBackgroundImage }}"
            alt=""
            class="lp-hero-bg lp-hero-bg--editable h-full w-full max-h-full max-w-full"
            data-custom-fit="1"
            style="object-fit: {{ $heroBgFit ?? 'cover' }}; object-position: {{ $heroBgObjectPosition ?? 'center center' }};"
            loading="eager"
            fetchpriority="high"
            decoding="async"
            referrerpolicy="no-referrer"
            onerror="this.onerror=null;this.src=@js($imageFallbacks['hero'] ?? '');"
        />
        <div @class([
            'lp-hero-overlay absolute inset-0',
            'lp-hero-overlay--fullscreen' => $heroStyle === 'fullscreen-overlay',
            'lp-hero-overlay--banner' => $heroStyle === 'banner',
            'lp-hero-overlay--default' => ! in_array($heroStyle, ['banner', 'fullscreen-overlay'], true),
            'lp-hero-overlay--brand' => $heroUsesDefaultOverlay,
        ])></div>
    </div>
@else
    <div class="absolute inset-0 lp-brand-band" aria-hidden="true"></div>
@endif