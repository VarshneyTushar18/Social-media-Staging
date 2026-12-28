@php
    use App\Support\WelcomeEmailAssets;

    $appName = (string) ($appName ?? config('app.name', 'DigiERP'));
    $displayName = trim((string) ($displayName ?? ''));
    $firstName = $displayName !== '' ? strtok($displayName, ' ') : __('there');
    $dashboardUrl = (string) ($dashboardUrl ?? url('/'));
    $exploreUrl = (string) ($exploreUrl ?? url('/').'#capabilities');
    $privacyUrl = (string) ($privacyUrl ?? url('/privacy-policy'));
    $termsUrl = (string) ($termsUrl ?? url('/terms-of-use'));
    $year = (int) ($year ?? now()->year);

    $heroImageSrc = WelcomeEmailAssets::imageSrc('hero.png');
    $agents = [
        [
            'title' => __('Social Media Agent'),
            'body' => __('Create, schedule and publish social media content.'),
            'bg' => '#f3f0ff',
            'image' => 'agent-social.png',
            'glyph' => '📣',
        ],
        [
            'title' => __('SEO Agent'),
            'body' => __('Improve rankings and grow your search visibility.'),
            'bg' => '#eff6ff',
            'image' => 'agent-seo.png',
            'glyph' => '🔍',
        ],
        [
            'title' => __('Website Builder'),
            'body' => __('Build and manage professional websites with AI.'),
            'bg' => '#ecfdf5',
            'image' => 'agent-website.png',
            'glyph' => '🌐',
        ],
        [
            'title' => __('Email Marketing'),
            'body' => __('Design campaigns and connect with your audience.'),
            'bg' => '#fff7ed',
            'image' => 'agent-email.png',
            'glyph' => '✉️',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ __('Welcome to :app! Let\'s get started.', ['app' => $appName]) }}</title>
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
            .email-agent-col { display: block !important; width: 100% !important; max-width: 100% !important; }
            .email-hero-img { width: 100% !important; max-width: 100% !important; height: auto !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#e8eaef; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#e8eaef;">
        <tr>
            <td align="center" style="padding:24px 16px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="640" class="email-shell" style="max-width:640px; width:100%; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 8px 32px rgba(15,23,42,0.08);">

                    {{-- Hero (marketing homepage asset) --}}
                    <tr>
                        <td style="padding:0; line-height:0; font-size:0; background-color:#0b0f1f;">
                            @if ($heroImageSrc)
                                <a href="{{ e($dashboardUrl) }}" target="_blank" style="text-decoration:none; display:block;">
                                    <img
                                        class="email-hero-img"
                                        src="{{ $heroImageSrc }}"
                                        width="640"
                                        alt="{{ __('One platform. Multiple AI agents. Automate everything.') }}"
                                        style="display:block; width:100%; max-width:640px; height:auto; border:0;"
                                    >
                                </a>
                            @endif
                        </td>
                    </tr>

                    {{-- Personal welcome --}}
                    <tr>
                        <td class="email-pad" style="padding:40px 40px 12px 40px;">
                            <h2 style="margin:0 0 16px 0; font-size:28px; line-height:34px; font-weight:700; letter-spacing:-0.02em; color:#0f172a;">
                                {{ __('Welcome to :app! Let\'s get started.', ['app' => $appName]) }}
                            </h2>
                            <p style="margin:0; font-size:16px; line-height:26px; color:#475569;">
                                {{ __('Hi :name, your account is ready. You can now manage social media, SEO, websites and email from one intelligent workspace.', ['name' => $firstName]) }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-pad" align="center" style="padding:28px 40px 40px 40px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center">
                                <tr>
                                    <td align="center" style="border-radius:12px; background-color:#1e293b;">
                                        <!--[if mso]>
                                        <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" href="{{ e($dashboardUrl) }}" style="height:48px;v-text-anchor:middle;width:240px;" arcsize="25%" strokecolor="#1e293b" fillcolor="#1e293b">
                                            <w:anchorlock/>
                                            <center style="color:#ffffff;font-family:sans-serif;font-size:15px;font-weight:bold;">{{ __('Open dashboard') }} →</center>
                                        </v:roundrect>
                                        <![endif]-->
                                        <!--[if !mso]><!-->
                                        <a href="{{ e($dashboardUrl) }}" target="_blank" style="display:inline-block; padding:16px 32px; border-radius:12px; background-color:#1e293b; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none;">{{ __('Open dashboard') }} →</a>
                                        <!--<![endif]-->
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Agents grid --}}
                    <tr>
                        <td class="email-pad" style="padding:8px 40px 12px 40px;">
                            <h3 style="margin:0; font-size:22px; line-height:28px; font-weight:700; letter-spacing:-0.02em; color:#0f172a; text-align:center;">
                                {{ __('Explore your :app AI agents', ['app' => $appName]) }}
                            </h3>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-pad" style="padding:20px 32px 36px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                @foreach (array_chunk($agents, 2) as $row)
                                    <tr>
                                        @foreach ($row as $agent)
                                            <td class="email-agent-col" width="50%" style="width:50%; padding:8px; vertical-align:top;">
                                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-radius:16px; background-color:{{ $agent['bg'] }}; border:1px solid rgba(15,23,42,0.06);">
                                                    <tr>
                                                        <td align="center" style="padding:16px 16px 4px 16px;">
                                                            @php($agentImageSrc = WelcomeEmailAssets::imageSrc($agent['image']))
                                                            @if ($agentImageSrc)
                                                                <img src="{{ $agentImageSrc }}" width="120" height="120" alt="" style="display:block; width:120px; max-width:100%; height:auto; margin:0 auto;">
                                                            @else
                                                                <p style="margin:0; font-size:40px; line-height:48px; text-align:center;">{{ $agent['glyph'] }}</p>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td style="padding:0 16px 20px 16px;">
                                                            <p style="margin:0 0 8px 0; font-size:15px; font-weight:700; color:#0f172a;">{{ $agent['title'] }}</p>
                                                            <p style="margin:0; font-size:13px; line-height:20px; color:#64748b;">{{ $agent['body'] }}</p>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="email-pad" style="padding:0 40px 20px 40px;">
                            <p style="margin:0; font-size:15px; line-height:24px; color:#334155;">
                                {{ __('Regards,') }}<br>
                                <strong style="color:#0f172a;">{{ __(':app Team', ['app' => $appName]) }}</strong>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-pad" style="padding:0 40px 32px 40px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="border-top:1px solid #e2e8f0; font-size:0; line-height:0;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-pad" align="center" style="padding:0 40px 40px 40px; font-size:12px; line-height:20px; color:#94a3b8; text-align:center;">
                            <p style="margin:0;">
                                © {{ $year }} {{ $appName }}. {{ __('All rights reserved.') }}
                                |
                                <a href="{{ e($privacyUrl) }}" target="_blank" style="color:#64748b; text-decoration:underline;">{{ __('Privacy Policy') }}</a>
                                |
                                <a href="{{ e($termsUrl) }}" target="_blank" style="color:#64748b; text-decoration:underline;">{{ __('Terms of Use') }}</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>