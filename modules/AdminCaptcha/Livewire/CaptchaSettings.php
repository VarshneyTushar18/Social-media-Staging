<?php

namespace Modules\AdminCaptcha\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AdminSettings\Support\OptionStore;

#[Title('Captcha Settings')]
class CaptchaSettings extends Component
{
    protected OptionStore $options;

    public string $captcha_type = 'disable';

    public string $auth_google_recaptcha_status = '1';
    public string $auth_google_recaptcha_site_key = '';
    public string $auth_google_recaptcha_secret_key = '';

    public string $auth_cloudflare_turnstile_status = '1';
    public string $auth_cloudflare_turnstile_site_key = '';
    public string $auth_cloudflare_turnstile_secret_key = '';

    public function boot(OptionStore $options): void
    {
        $this->options = $options;
    }

    public function mount(): void
    {
        foreach ($this->stateKeys() as $key => $default) {
            $this->{$key} = (string) $this->options->get($key, $default);
        }
    }

    public function save(): void
    {
        foreach (array_keys($this->stateKeys()) as $key) {
            $this->{$key} = trim($this->{$key});
        }

        $recaptchaActive = $this->captcha_type === 'recaptcha' && $this->auth_google_recaptcha_status === '1';
        $turnstileActive = $this->captcha_type === 'turnstile' && $this->auth_cloudflare_turnstile_status === '1';

        $validated = $this->validate([
            'captcha_type' => ['required', 'in:disable,recaptcha,turnstile'],
            'auth_google_recaptcha_status' => ['required', 'in:0,1'],
            'auth_google_recaptcha_site_key' => [Rule::requiredIf($recaptchaActive), 'nullable', 'string', 'max:255', 'not_regex:/\s/'],
            'auth_google_recaptcha_secret_key' => [Rule::requiredIf($recaptchaActive), 'nullable', 'string', 'max:255', 'not_regex:/\s/'],
            'auth_cloudflare_turnstile_status' => ['required', 'in:0,1'],
            'auth_cloudflare_turnstile_site_key' => [Rule::requiredIf($turnstileActive), 'nullable', 'string', 'max:255', 'not_regex:/\s/'],
            'auth_cloudflare_turnstile_secret_key' => [Rule::requiredIf($turnstileActive), 'nullable', 'string', 'max:255', 'not_regex:/\s/'],
        ], [
            '*.required' => __('This key is required while this captcha provider is active.'),
            '*.not_regex' => __('This value may not contain spaces.'),
            'captcha_type.required' => __('Select a captcha type.'),
            'captcha_type.in' => __('Select a valid captcha type.'),
        ]);

        foreach ($validated as $key => $value) {
            $this->options->set($key, $value);
        }

        $this->dispatch('settings-saved');
    }

    /**
     * @return array<string, string>
     */
    protected function stateKeys(): array
    {
        return [
            'captcha_type' => 'disable',
            'auth_google_recaptcha_status' => '1',
            'auth_google_recaptcha_site_key' => '',
            'auth_google_recaptcha_secret_key' => '',
            'auth_cloudflare_turnstile_status' => '1',
            'auth_cloudflare_turnstile_site_key' => '',
            'auth_cloudflare_turnstile_secret_key' => '',
        ];
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    protected function toggleOptions(): array
    {
        return [
            ['value' => '1', 'label' => 'Enable'],
            ['value' => '0', 'label' => 'Disable'],
        ];
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    protected function captchaTypeOptions(): array
    {
        return [
            ['value' => 'disable', 'label' => 'Disable'],
            ['value' => 'recaptcha', 'label' => 'Google reCaptcha V2'],
            ['value' => 'turnstile', 'label' => 'Cloudflare Turnstile'],
        ];
    }

    public function render(): View
    {
        return view('admincaptcha::index', [
            'toggleOptions' => $this->toggleOptions(),
            'captchaTypeOptions' => $this->captchaTypeOptions(),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Captcha Settings'),
        ]);
    }
}
