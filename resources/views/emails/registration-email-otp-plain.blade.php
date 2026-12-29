@php
    $appName = (string) ($appName ?? 'DigiERP');
    $code = preg_replace('/\D+/', '', (string) ($code ?? ''));
    $expiresInMinutes = (int) ($expiresInMinutes ?? 10);
    $supportUrl = (string) ($supportUrl ?? url('/contact'));
@endphp
{{ __('Verify your email') }} — {{ $appName }}

{{ __('Enter this code to finish creating your :app account.', ['app' => $appName]) }}

{{ __('Your verification code:') }} {{ $code }}

{{ trans_choice('This code expires in :count minute.|This code expires in :count minutes.', $expiresInMinutes, ['count' => $expiresInMinutes]) }}

{{ __('Never share this code with anyone. If you didn’t try to sign up, you can safely ignore this email.') }}

{{ __('Need help?') }} {{ $supportUrl }}