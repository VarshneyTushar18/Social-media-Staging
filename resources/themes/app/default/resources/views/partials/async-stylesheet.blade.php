@props(['href', 'preload' => true])

@if (config('performance.async_plugin_stylesheets', true))
    @if ($preload)
        <link rel="preload" href="{{ $href }}" as="style" fetchpriority="low">
    @endif
    <link rel="stylesheet" href="{{ $href }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ $href }}"></noscript>
@else
    <link rel="stylesheet" href="{{ $href }}">
@endif