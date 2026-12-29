@php
    use App\Notifications\WelcomeNewUserNotification;
    use App\Support\WelcomeEmailAssets;

    $teamName = (string) ($team ?? '');
    $ownerMessage = trim((string) ($ownerMessage ?? ''));
    $appName = WelcomeNewUserNotification::brandName();
    $logoDisplaySrc = WelcomeEmailAssets::brandLogoSrcForMail($message ?? null);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ __('You’ve been added to :team', ['team' => $teamName]) }}</title>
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
        @media only screen and (max-width: 620px) {
            .email-shell { width: 100% !important; }
            .email-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .email-header-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .email-brand-pill { display: block !important; margin-top: 12px !important; text-align: left !important; }
            .email-heading { font-size: 26px !important; line-height: 32px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#e8eaef; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#e8eaef;">
        <tr>
            <td align="center" style="padding:28px 16px 20px 16px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="640" class="email-shell" style="max-width:640px; width:100%;">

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

                    <tr>
                        <td style="padding:0; background-color:#ffffff; border-radius:0 0 16px 16px; border-top:3px solid #c4b5fd; box-shadow:0 10px 40px rgba(15,23,42,0.08);">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td class="email-pad" style="padding:40px 40px 12px 40px;">
                                        <h1 class="email-heading" style="margin:0; font-size:32px; line-height:38px; font-weight:700; letter-spacing:-0.03em; color:#0f172a;">
                                            {{ __('You’ve been added to :team', ['team' => e($teamName)]) }}
                                        </h1>
                                        <p style="margin:14px 0 0 0; font-size:16px; line-height:26px; color:#64748b;">
                                            <strong style="color:#0f172a;">{{ e($inviter ?? '') }}</strong>
                                            {{ __('invited you to their team workspace. Sign in with the details below.') }}
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="email-pad" style="padding:8px 40px 28px 40px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px;">
                                            <tr>
                                                <td style="padding:28px 24px;">
                                                    <p style="margin:0 0 6px 0; font-size:13px; line-height:20px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.04em;">{{ __('Email') }}</p>
                                                    <p style="margin:0 0 20px 0; font-size:16px; line-height:24px; font-weight:600; color:#0f172a;">{{ e($email ?? '') }}</p>
                                                    <p style="margin:0 0 6px 0; font-size:13px; line-height:20px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.04em;">{{ __('Password') }}</p>
                                                    <p style="margin:0; font-size:16px; line-height:24px; font-weight:600; color:#0f172a; font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">{{ e($password ?? '') }}</p>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="email-pad" align="center" style="padding:0 40px 28px 40px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center">
                                            <tr>
                                                <td align="center" style="border-radius:12px; background-color:#5457d6;">
                                                    <!--[if mso]>
                                                    <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" href="{{ e($link ?? '') }}" style="height:48px;v-text-anchor:middle;width:220px;" arcsize="25%" strokecolor="#5457d6" fillcolor="#5457d6">
                                                        <w:anchorlock/>
                                                        <center style="color:#ffffff;font-family:sans-serif;font-size:15px;font-weight:bold;">{{ __('Open workspace') }}</center>
                                                    </v:roundrect>
                                                    <![endif]-->
                                                    <!--[if !mso]><!-->
                                                    <a href="{{ e($link ?? '') }}" target="_blank" style="display:inline-block; padding:16px 32px; border-radius:12px; background-color:#5457d6; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none;">{{ __('Open workspace') }}</a>
                                                    <!--<![endif]-->
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                @if ($ownerMessage !== '')
                                    <tr>
                                        <td class="email-pad" style="padding:0 40px 24px 40px;">
                                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-left:4px solid #5457d6;">
                                                <tr>
                                                    <td style="padding:4px 0 4px 16px;">
                                                        <p style="margin:0; font-size:15px; line-height:24px; color:#475569;">
                                                            {{ __('Message from') }}
                                                            <strong style="color:#0f172a;">{{ e($inviter ?? '') }}</strong>:
                                                            <span style="color:#0f172a;">{{ e($ownerMessage) }}</span>
                                                        </p>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="email-pad" style="padding:0 40px 32px 40px;">
                                        <p style="margin:0; font-size:15px; line-height:24px; color:#64748b;">
                                            {{ __('Change your password after your first sign-in. Need help? Sign in and open Support from the side menu.') }}
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="email-pad" style="padding:0 40px 0 40px;">
                                        <div style="height:1px; background-color:#e2e8f0; line-height:1px; font-size:0;">&nbsp;</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="email-pad" align="center" style="padding:24px 40px 36px 40px; font-size:14px; line-height:22px; color:#94a3b8; text-align:center;">
                                        <p style="margin:0 0 8px 0;">
                                            {{ __('Button not working?') }}
                                            <a href="{{ e($link ?? '') }}" target="_blank" style="color:#5457d6; font-weight:600; text-decoration:underline;">{{ __('Open your workspace here') }}</a>
                                        </p>
                                        <p style="margin:0;">{{ __('You got this email because you were added to a :app team.', ['app' => $appName]) }}</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>