@php
    use App\Support\WelcomeEmailAssets;

    $appName = (string) ($appName ?? 'DigiERP');
    $code = preg_replace('/\D+/', '', (string) ($code ?? ''));
    $digits = array_pad(str_split(substr($code, 0, 6)), 6, '');
    $expiresInMinutes = (int) ($expiresInMinutes ?? 10);
    $year = (int) ($year ?? now()->year);
    $supportUrl = (string) ($supportUrl ?? url('/contact'));

    $logoDisplaySrc = WelcomeEmailAssets::brandLogoSrcForMail($message ?? null);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ __('Verify your email') }} — {{ $appName }}</title>
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        @media only screen and (max-width: 620px) {
            .email-shell { width: 100% !important; }
            .email-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .email-header-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .email-brand-pill { display: block !important; margin-top: 12px !important; text-align: left !important; }
            .otp-digit-box {
                width: 42px !important;
                min-width: 42px !important;
                height: 52px !important;
            }
            .otp-digit-text { font-size: 24px !important; line-height: 52px !important; }
            .otp-gap { width: 4px !important; min-width: 4px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#e8eaef; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#e8eaef;">
        <tr>
            <td align="center" style="padding:28px 16px 20px 16px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="640" class="email-shell" style="max-width:640px; width:100%;">

                    {{-- Header bar --}}
                    <tr>
                        <td class="email-header-pad" style="padding:20px 28px; background-color:#0b1224; border-radius:16px 16px 0 0;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td align="left" valign="middle" style="vertical-align:middle;">
                                        @if ($logoDisplaySrc)
                                            <img src="{{ $logoDisplaySrc }}" width="210" alt="Tech2Globe" style="display:block; width:210px; max-width:72%; height:auto;">
                                        @else
                                            <p style="margin:0; font-size:18px; font-weight:700; color:#f8fafc;">Tech2Globe</p>
                                        @endif
                                    </td>
                                    <td align="right" valign="middle" class="email-brand-pill" style="vertical-align:middle; white-space:nowrap;">
                                        <span style="display:inline-block; padding:8px 0 8px 16px; font-size:17px; font-weight:700; letter-spacing:-0.02em; color:#f8fafc;">{{ $appName }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Card --}}
                    <tr>
                        <td style="padding:0; background-color:#ffffff; border-radius:0 0 16px 16px; border-top:3px solid #c4b5fd; box-shadow:0 10px 40px rgba(15,23,42,0.08);">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td class="email-pad" style="padding:40px 40px 8px 40px;">
                                        <h1 style="margin:0; font-size:32px; line-height:38px; font-weight:700; letter-spacing:-0.03em; color:#0f172a;">
                                            {{ __('Verify your email') }}
                                        </h1>
                                        <p style="margin:14px 0 0 0; font-size:16px; line-height:26px; color:#64748b;">
                                            {{ __('Enter this code to finish creating your :app account.', ['app' => $appName]) }}
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="email-pad" align="center" style="padding:28px 40px 12px 40px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto;">
                                            <tr>
                                                @foreach ($digits as $index => $digit)
                                                    @if ($index > 0)
                                                        <td class="otp-gap" style="width:8px; min-width:8px; font-size:0; line-height:0;">&nbsp;</td>
                                                    @endif
                                                    <td
                                                        class="otp-digit-box"
                                                        align="center"
                                                        valign="middle"
                                                        style="width:56px; min-width:56px; height:68px; background-color:#f3f0ff; border:1px solid #d8d0ff; border-radius:10px; vertical-align:middle;"
                                                    >
                                                        <span
                                                            class="otp-digit-text"
                                                            style="display:block; font-size:30px; line-height:68px; font-weight:700; color:#171a2b; text-align:center; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;"
                                                        >{{ $digit }}</span>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="email-pad" align="center" style="padding:8px 40px 28px 40px;">
                                        <p style="margin:0; font-size:15px; line-height:24px; color:#64748b;">
                                            {{ trans_choice('This code expires in :count minute.|This code expires in :count minutes.', $expiresInMinutes, ['count' => $expiresInMinutes]) }}
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="email-pad" style="padding:0 40px 0 40px;">
                                        <div style="height:1px; background-color:#e2e8f0; line-height:1px; font-size:0;">&nbsp;</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="email-pad" style="padding:24px 40px 36px 40px;">
                                        <p style="margin:0; font-size:14px; line-height:22px; color:#94a3b8; text-align:center;">
                                            {{ __('Never share this code with anyone. If you didn’t try to sign up, you can safely ignore this email.') }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td align="center" style="padding:24px 16px 8px 16px;">
                            <p style="margin:0 0 8px 0; font-size:14px; line-height:22px; color:#64748b;">
                                {{ __('Need help?') }}
                                <a href="{{ $supportUrl }}" style="color:#2563eb; font-weight:600; text-decoration:underline;">{{ __('Contact support') }}</a>
                            </p>
                            <p style="margin:0; font-size:13px; line-height:20px; color:#94a3b8;">
                                © {{ $year }} {{ $appName }}. {{ __('All rights reserved.') }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>