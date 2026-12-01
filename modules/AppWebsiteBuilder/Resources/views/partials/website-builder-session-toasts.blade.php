@php
    // status, error, warning — app shell (shell.blade.php) already toasts these once.
    $sessionToastVariants = [
        'success' => 'success',
    ];
@endphp

@foreach ($sessionToastVariants as $sessionKey => $variant)
    @if (session($sessionKey))
        <x-ui.alert :variant="$variant" :description="session($sessionKey)" />
    @endif
@endforeach
