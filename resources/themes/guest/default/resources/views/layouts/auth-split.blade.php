<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <script>document.documentElement.dataset.guestShell = 'auth';</script>
        @include(theme_view('partials.head', 'guest'))
        @livewireStyles
        <style>
            .guest-auth-split-aside {
                background:
                    radial-gradient(circle at 22% 18%, rgba(139, 92, 246, 0.22), transparent 28%),
                    radial-gradient(circle at 78% 72%, rgba(34, 211, 238, 0.14), transparent 32%),
                    linear-gradient(180deg, #04050d 0%, #070814 38%, #090b19 100%);
            }

            .guest-auth-split-aside .guest-auth-split-aside-title {
                color: #f8fafc;
            }

            .guest-auth-split-aside .guest-auth-split-aside-foot {
                color: rgba(255, 255, 255, 0.55);
            }

            .guest-auth-split-step {
                border-color: transparent;
                background: transparent;
                color: rgba(255, 255, 255, 0.82);
            }

            .guest-auth-split-step .guest-auth-split-step-num {
                border-color: rgba(255, 255, 255, 0.38);
                color: #f8fafc;
            }

            .guest-auth-split-step--active {
                border-color: rgba(167, 139, 250, 0.65);
                background: linear-gradient(135deg, rgba(139, 92, 246, 0.28) 0%, rgba(99, 102, 241, 0.2) 48%, rgba(34, 211, 238, 0.12) 100%);
                color: #f8fafc;
                box-shadow: 0 0 32px -12px rgba(139, 92, 246, 0.55);
            }

            .guest-auth-split-step--active .guest-auth-split-step-num {
                border-color: rgba(196, 181, 253, 0.9);
                background: linear-gradient(135deg, #8b5cf6 0%, #6366f1 55%, #22d3ee 100%);
                color: #fff;
            }

            .guest-auth-split-aside .auth-brand-logo-dark {
                display: block;
            }

            .guest-auth-split-aside .auth-brand-logo-light {
                display: none;
            }

            html[data-theme-resolved='light'] .guest-auth-split-main .auth-brand-logo-light {
                display: block;
            }

            html[data-theme-resolved='light'] .guest-auth-split-main .auth-brand-logo-dark {
                display: none;
            }

            html[data-theme-resolved='dark'] .guest-auth-split-main .auth-brand-logo-dark {
                display: block;
            }

            html[data-theme-resolved='dark'] .guest-auth-split-main .auth-brand-logo-light {
                display: none;
            }

            .guest-auth-split-main {
                --theme-body-bg: #ffffff;
                --theme-input-surface: #ffffff;
                --theme-input-text: #0f172a;
                --theme-input-placeholder: #94a3b8;
                --theme-border-color: #e2e8f0;
                --theme-header-text-color: #0f172a;
                --theme-header-active: #0f172a;
                --theme-muted-text-color: #64748b;
                --theme-button-soft-bg: #f8fafc;
                --theme-button-soft-text: #0f172a;
                --theme-surface-bg: #ffffff;
                --theme-surface-base: #f8fafc;
                --theme-accent: #7c3aed;
                --theme-accent-rgb: 124, 58, 237;
                --theme-header-panel-bg: #f8fafc;
                --theme-header-panel-border: #e2e8f0;
                --theme-link-color: #6366f1;
                --theme-link-hover-color: #4f46e5;
                background: #ffffff;
                color: #0f172a;
            }

            .guest-auth-split-main .guest-auth-form-scope h1,
            .guest-auth-split-main .guest-auth-form-scope h2 {
                color: #0f172a;
            }

            .guest-auth-split-main .guest-auth-form-scope .guest-auth-muted {
                color: #64748b;
            }

            .guest-auth-split-main .guest-auth-form-scope .guest-auth-footer {
                color: #64748b;
            }

            .guest-auth-split-main .guest-auth-form-scope label {
                color: #334155 !important;
            }

            .guest-auth-split-main .guest-auth-split-signup-btn {
                background: linear-gradient(135deg, #8b5cf6 0%, #4f46e5 48%, #6366f1 100%) !important;
                border: none !important;
                color: #ffffff !important;
                box-shadow: 0 0 32px rgba(99, 102, 241, 0.34), 0 22px 48px -26px rgba(34, 211, 238, 0.35) !important;
            }

            .guest-auth-split-main .guest-auth-split-signup-btn:hover {
                background: linear-gradient(135deg, #a78bfa 0%, #6366f1 48%, #818cf8 100%) !important;
                opacity: 1 !important;
            }

            .guest-auth-split-main .ui-select-menu-panel {
                border-color: #e2e8f0 !important;
                background-color: #ffffff !important;
                color: #0f172a !important;
            }

            .guest-auth-split-main .guest-auth-form-scope label.group > span.inline-flex.h-5 {
                border-color: #cbd5e1 !important;
                background-color: #ffffff !important;
            }

            .guest-auth-split-main .guest-auth-form-scope label.group > input.peer:checked + span.inline-flex.h-5 {
                border-color: #7c3aed !important;
                background-color: #7c3aed !important;
                color: #ffffff !important;
            }

            .guest-auth-split-main .guest-marketing-action-button,
            .guest-auth-split-main .guest-marketing-locale-button {
                border-color: #e2e8f0 !important;
                background: #f8fafc !important;
            }

            .guest-auth-split-main .guest-auth-form-scope .relative > button[type='button'] span.inline-flex.h-8.w-8 {
                border-color: #e2e8f0 !important;
                background: #f8fafc !important;
            }

            .guest-auth-split-main .guest-auth-form-scope .relative > button[type='button'] i[class*='fa-'] {
                color: #6366f1 !important;
            }
        </style>
    </head>
    @php
        $brandOptions = app(\Modules\AdminSettings\Support\OptionStore::class);
        $siteTitle = trim((string) $brandOptions->get('website_title', ''));
        $siteTitle = $siteTitle !== '' ? $siteTitle : config('site.title', config('app.name', 'Stackposts'));
        $authLogoDarkPath = (string) ($brandOptions->get('website_logo_brand_dark')
            ?: $brandOptions->get('website_logo_dark')
            ?: 'public/img/logo-brand-dark.png');
        $authLogoLightPath = (string) ($brandOptions->get('website_logo_brand_light')
            ?: $brandOptions->get('website_logo_light')
            ?: 'public/img/logo-brand-light.png');
        $resolvedAuthLogoDark = brand_asset_url($authLogoDarkPath, 'public/img/logo-brand-dark.png');
        $resolvedAuthLogoLight = brand_asset_url($authLogoLightPath, 'public/img/logo-brand-light.png');
        $fallbackAuthLogoDark = brand_asset_url('', 'public/img/logo-brand-dark.png');
        $fallbackAuthLogoLight = brand_asset_url('', 'public/img/logo-brand-light.png');
    @endphp
    <body class="guest-auth-page min-h-screen antialiased" style="font-family: var(--theme-font-sans);">
        <div class="relative min-h-screen lg:grid lg:grid-cols-[minmax(0,0.44fr)_minmax(0,0.56fr)]">
            <div class="guest-auth-split-aside relative hidden flex-col justify-between px-10 py-10 lg:flex xl:px-14 xl:py-12">
                <a href="{{ route('home') }}" class="relative inline-flex" wire:navigate>
                    <img src="{{ $resolvedAuthLogoLight }}" alt="{{ $siteTitle }}" class="auth-brand-logo-light h-12 w-auto max-w-[14rem] object-contain object-left" onerror="this.onerror=null;this.src='{{ $fallbackAuthLogoLight }}';">
                    <img src="{{ $resolvedAuthLogoDark }}" alt="{{ $siteTitle }}" class="auth-brand-logo-dark h-12 w-auto max-w-[14rem] object-contain object-left" onerror="this.onerror=null;this.src='{{ $fallbackAuthLogoDark }}';">
                </a>

                <div class="relative max-w-md space-y-10">
                    <h2 class="guest-auth-split-aside-title text-4xl font-semibold leading-[1.08] tracking-[-0.04em] xl:text-[2.65rem]">
                        {{ __('Your workspace is four steps away') }}
                    </h2>

                    <ol class="space-y-5">
                        @foreach ([
                            ['n' => 1, 'label' => __('Verify your email'), 'key' => 'verify'],
                            ['n' => 2, 'label' => __('Choose your plan'), 'key' => 'plan'],
                            ['n' => 3, 'label' => __('Create your project'), 'key' => 'project'],
                            ['n' => 4, 'label' => __('Set up your agent'), 'key' => 'agent'],
                        ] as $onboardingStep)
                            <li
                                @class([
                                    'guest-auth-split-step flex items-center gap-4 rounded-2xl border px-3 py-2.5 text-sm font-medium transition',
                                    'guest-auth-split-step--active px-4 py-3.5' => $onboardingStep['key'] === 'verify',
                                ])
                                data-onboarding-step="{{ $onboardingStep['key'] }}"
                            >
                                <span class="guest-auth-split-step-num inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border text-xs font-bold">
                                    {{ $onboardingStep['n'] }}
                                </span>
                                <span>{{ $onboardingStep['label'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <p class="guest-auth-split-aside-foot relative text-sm">
                    {{ __('For freelancers and agencies') }}
                </p>
            </div>

            <div class="guest-auth-split-main relative flex min-h-screen flex-col">
                <div class="flex items-center justify-end gap-3 px-6 pt-6 sm:px-10 lg:absolute lg:right-0 lg:top-0 lg:z-10 lg:px-10 lg:pt-8">
                    @include(theme_view('partials.appearance-toggle', 'guest'))
                    @include(theme_view('partials.auth-language-switcher', 'guest'))
                </div>

                <div class="flex flex-1 flex-col justify-center px-6 py-10 sm:px-10 lg:px-14 lg:py-16">
                    <div class="guest-auth-form-scope mx-auto w-full max-w-xl">
                        <a href="{{ route('home') }}" class="mb-8 inline-flex lg:hidden" wire:navigate>
                            <img src="{{ $resolvedAuthLogoDark }}" alt="{{ $siteTitle }}" class="auth-brand-logo-dark h-10 w-auto object-contain" onerror="this.onerror=null;this.src='{{ $fallbackAuthLogoDark }}';">
                            <img src="{{ $resolvedAuthLogoLight }}" alt="{{ $siteTitle }}" class="auth-brand-logo-light h-10 w-auto object-contain" onerror="this.onerror=null;this.src='{{ $fallbackAuthLogoLight }}';">
                        </a>
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('livewire:init', () => {
                const syncSteps = () => {
                    const step = document.querySelector('[data-registration-step]')?.getAttribute('data-registration-step') || 'form';
                    const activeKey = step === 'verify' ? 'verify' : 'verify';
                    document.querySelectorAll('[data-onboarding-step]').forEach((el) => {
                        const isActive = el.getAttribute('data-onboarding-step') === activeKey;
                        el.classList.toggle('guest-auth-split-step--active', isActive);
                    });
                };
                syncSteps();
                Livewire.hook('morph.updated', syncSteps);
            });
        </script>
        @include(theme_view('partials.embed-code-body', 'guest'))
        @livewireScripts
    </body>
</html>