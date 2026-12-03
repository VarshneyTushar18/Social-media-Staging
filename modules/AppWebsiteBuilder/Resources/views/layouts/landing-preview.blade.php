<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ current_locale_direction() }}">
<head>
    @include(theme_view('partials.head', 'app'), ['title' => $title ?? null])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    @include('appwebsitebuilder::partials.landing.landing-preview-device-overrides')
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="antialiased bg-white text-slate-900">
    {{ $slot }}
</body>
</html>