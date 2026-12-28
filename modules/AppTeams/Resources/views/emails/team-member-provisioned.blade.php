@php
    $teamName = (string) ($team ?? '');
    $ownerMessage = trim((string) ($ownerMessage ?? ''));
    $logoPath = collect([
        public_path('img/live-brand/brand-dark.webp'),
        public_path('img/logo-brand-dark.png'),
    ])->first(fn (string $path) => is_file($path)) ?? public_path('img/logo-brand-dark.png');
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ __('Welcome to Digierp!') }}</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        @media only screen and (max-width: 480px) {
            .email-outer-padding { padding-left: 16px !important; padding-right: 16px !important; }
            .email-inner-padding { padding-left: 24px !important; padding-right: 24px !important; }
            .email-heading { font-size: 26px !important; line-height: 32px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#eceef2; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#eceef2;">
        <tr>
            <td align="center" class="email-outer-padding" style="padding:32px 24px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="610" style="max-width:610px; width:100%; background-color:#ffffff;">
                    <tr>
                        <td class="email-inner-padding" style="padding:40px 48px 32px 48px;">
                            @if (isset($message) && is_file($logoPath))
                                <img src="{{ $message->embed($logoPath) }}" width="180" alt="Tech2Globe" style="display:block; width:180px; max-width:100%; height:auto;">
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="email-inner-padding" style="padding:0 48px 24px 48px;">
                            <h1 class="email-heading" style="margin:0; font-size:32px; line-height:38px; font-weight:700; color:#0f172a;">{{ __('Welcome to Digierp!') }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-inner-padding" style="padding:0 48px 28px 48px; font-size:16px; line-height:26px; color:#334155;">
                            <p style="margin:0;">
                                <strong style="color:#0f172a;">{{ e($inviter ?? '') }}</strong>
                                {{ __('added you to the team workspace') }}
                                <strong style="color:#0f172a;">{{ e($teamName) }}</strong>.
                                {{ __('Here are your account details:') }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-inner-padding" style="padding:0 48px 28px 48px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border:1px solid #e2e8f0; border-radius:12px;">
                                <tr>
                                    <td align="center" style="padding:30px 24px 28px 24px;">
                                        <p style="margin:0 0 16px 0; font-size:18px; line-height:24px; font-weight:700; color:#0f172a;">{{ e($teamName) }}</p>
                                        <p style="margin:0; font-size:15px; line-height:24px; color:#475569;">
                                            {{ __('Email:') }} <span style="color:#0f172a;">{{ e($email ?? '') }}</span>
                                        </p>
                                        <p style="margin:8px 0 0 0; font-size:15px; line-height:24px; color:#475569;">
                                            {{ __('Password:') }} <span style="color:#0f172a;">{{ e($password ?? '') }}</span>
                                        </p>
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin-top:28px;">
                                            <tr>
                                                <td align="center" style="border-radius:6px;">
                                                    <!--[if mso]>
                                                    <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ e($link ?? '') }}" style="height:44px;v-text-anchor:middle;width:220px;" arcsize="14%" strokecolor="#5457d6" fillcolor="#5457d6">
                                                        <w:anchorlock/>
                                                        <center style="color:#ffffff;font-family:sans-serif;font-size:15px;font-weight:bold;">{{ __('Open workspace') }}</center>
                                                    </v:roundrect>
                                                    <![endif]-->
                                                    <!--[if !mso]><!-->
                                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                                        <tr>
                                                            <td align="center" bgcolor="#5457d6" style="background-color:#5457d6; border-radius:6px; mso-padding-alt:14px 32px; padding:14px 32px; line-height:20px;">
                                                                <a href="{{ e($link ?? '') }}" target="_blank" style="color:#ffffff; font-weight:bold; font-size:15px; line-height:20px; text-decoration:none; display:block;">{{ __('Open workspace') }}</a>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                    <!--<![endif]-->
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @if ($ownerMessage !== '')
                        <tr>
                            <td class="email-inner-padding" style="padding:0 48px 24px 48px; font-size:15px; line-height:24px; color:#334155;">
                                <p style="margin:0; color:#334155;">
                                    {{ __('Message from') }}
                                    <strong style="color:#0f172a;">{{ e($inviter ?? '') }}</strong>:
                                    <span style="color:#0f172a;">{{ e($ownerMessage) }}</span>
                                </p>
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="email-inner-padding" style="padding:0 48px 32px 48px; font-size:15px; line-height:24px; color:#334155;">
                            <p style="margin:0;">{{ __('Please change your password after your first sign-in. We\'re glad you\'re here!') }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-inner-padding" style="padding:0 48px 24px 48px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="border-top:1px solid #e2e8f0; font-size:0; line-height:0;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-inner-padding" style="padding:8px 48px 32px 48px;">
                            <h2 style="margin:0 0 12px 0; font-size:18px; line-height:24px; font-weight:700; color:#0f172a;">{{ __('Need help getting started?') }}</h2>
                            <p style="margin:0 0 8px 0; font-size:15px; line-height:24px; color:#475569;">{{ __('Sign in and open Support from the side menu.') }}</p>
                            <p style="margin:0; font-size:15px; line-height:24px; color:#475569;">
                                {{ __('Button not working?') }}
                                <a href="{{ e($link ?? '') }}" target="_blank" style="color:#5457d6; text-decoration:underline;">{{ __('Open your workspace here.') }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-inner-padding" style="padding:0 48px 24px 48px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="border-top:1px solid #e2e8f0; font-size:0; line-height:0;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-inner-padding" align="center" style="padding:8px 48px 40px 48px; font-size:13px; line-height:20px; color:#64748b; text-align:center;">
                            <p style="margin:0 0 6px 0;">{{ __('Made by Tech2Globe') }}</p>
                            <p style="margin:0;">{{ __('You received this because you were added to a Digierp team.') }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>