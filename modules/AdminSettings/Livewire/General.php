<?php

namespace Modules\AdminSettings\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AdminSettings\Support\OptionStore;

#[Title('General settings')]
class General extends Component
{
    protected OptionStore $options;

    public string $website_title = '';

    public string $website_description = '';

    public string $website_keyword = '';

    public string $website_favicon = '';

    public string $website_logo_dark = '';

    public string $website_logo_light = '';

    public string $website_logo_brand_dark = '';

    public string $website_logo_brand_light = '';

    public string $format_date = 'M d, Y';

    public string $format_datetime = 'M d, Y H:i';

    public string $app_timezone = 'UTC';

    public string $contact_company_name = '';

    public string $contact_company_website = '';

    public string $contact_email = '';

    public string $contact_phone_number = '';

    public string $contact_working_hours = '';

    public string $contact_location = '';

    public function boot(OptionStore $options): void
    {
        $this->options = $options;
    }

    public function mount(): void
    {
        $this->website_title = $this->optionOrDefault('website_title', config('site.title', config('app.name', 'Stackposts')));
        $this->website_description = $this->optionOrDefault('website_description', config('site.description', ''));
        $this->website_keyword = $this->optionOrDefault('website_keyword', config('site.keywords', ''));
        $this->website_favicon = (string) $this->options->get('website_favicon', 'public/img/favicon.png');
        $this->website_logo_dark = (string) $this->options->get('website_logo_dark', 'public/img/logo-dark.png');
        $this->website_logo_light = (string) $this->options->get('website_logo_light', 'public/img/logo-light.png');
        $this->website_logo_brand_dark = (string) $this->options->get('website_logo_brand_dark', 'public/img/logo-brand-dark.png');
        $this->website_logo_brand_light = (string) $this->options->get('website_logo_brand_light', 'public/img/logo-brand-light.png');
        $this->format_date = (string) $this->options->get('format_date', 'M d, Y');
        $this->format_datetime = (string) $this->options->get('format_datetime', 'M d, Y H:i');
        $this->app_timezone = (string) $this->options->get('app_timezone', config('app.timezone', 'UTC'));
        $this->contact_company_name = (string) $this->options->get('contact_company_name', 'Your Company Name');
        $this->contact_company_website = (string) $this->options->get('contact_company_website', 'https://yourcompany.com');
        $this->contact_email = (string) $this->options->get('contact_email', 'support@yourcompany.com');
        $this->contact_phone_number = (string) $this->options->get('contact_phone_number', '+1 234 567 890');
        $this->contact_working_hours = (string) $this->options->get('contact_working_hours', 'Mon - Fri: 09:00 AM - 06:00 PM');
        $this->contact_location = (string) $this->options->get('contact_location', '123 Main Street, City, Country');
    }

    public function save()
    {
        $fields = [
            'website_title', 'website_description', 'website_keyword',
            'website_favicon', 'website_logo_dark', 'website_logo_light', 'website_logo_brand_dark', 'website_logo_brand_light',
            'format_date', 'format_datetime', 'app_timezone',
            'contact_company_name', 'contact_company_website', 'contact_email', 'contact_phone_number', 'contact_working_hours', 'contact_location',
        ];

        foreach ($fields as $field) {
            $this->{$field} = trim($this->{$field});
        }

        $mediaRules = ['nullable', 'string', 'max:2048', 'not_regex:/^(?!https?:\/\/)[a-z][a-z0-9+.\-]*:/i', 'not_regex:/[<>"`]/'];
        $dateFormats = collect($this->dateFormatOptions())->pluck('value')
            ->push((string) $this->options->get('format_date', 'M d, Y'))
            ->unique()->values()->all();
        $dateTimeFormats = collect($this->dateTimeFormatOptions())->pluck('value')
            ->push((string) $this->options->get('format_datetime', 'M d, Y H:i'))
            ->unique()->values()->all();

        $validated = $this->validate([
            'website_title' => ['required', 'string', 'min:2', 'max:255'],
            'website_description' => ['nullable', 'string', 'max:500'],
            'website_keyword' => ['nullable', 'string', 'max:500'],
            'website_favicon' => $mediaRules,
            'website_logo_dark' => $mediaRules,
            'website_logo_light' => $mediaRules,
            'website_logo_brand_dark' => $mediaRules,
            'website_logo_brand_light' => $mediaRules,
            'format_date' => ['required', 'string', 'max:100', Rule::in($dateFormats)],
            'format_datetime' => ['required', 'string', 'max:100', Rule::in($dateTimeFormats)],
            'app_timezone' => ['required', 'timezone:all', Rule::in(timezone_options())],
            'contact_company_name' => ['nullable', 'string', 'max:255'],
            'contact_company_website' => ['nullable', 'url:http,https', 'max:255'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
            'contact_phone_number' => ['nullable', 'string', 'max:100', 'regex:/^[\p{L}\d+().\-\s\/#*,:]+$/u'],
            'contact_working_hours' => ['nullable', 'string', 'max:255'],
            'contact_location' => ['nullable', 'string', 'max:255'],
        ], [
            '*.not_regex' => __('Enter a valid media path, file id, or http(s) URL.'),
            'contact_company_website.url' => __('Enter a valid website URL starting with http:// or https://.'),
            'contact_phone_number.regex' => __('The phone number contains invalid characters.'),
            'format_date.in' => __('Select a valid date format.'),
            'format_datetime.in' => __('Select a valid date and time format.'),
        ]);

        foreach ($validated as $key => $value) {
            if (str_starts_with($key, 'website_logo') || $key === 'website_favicon') {
                $value = $this->normalizeMediaAssetValue((string) $value);
            }

            $this->options->set($key, $value);
        }

        $this->dispatch('settings-saved');
    }

    protected function normalizeMediaAssetValue(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $value)) {
            $host = parse_url($value, PHP_URL_HOST);
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: request()->getHost();

            if ($host !== null && $appHost !== null && strcasecmp($host, $appHost) !== 0) {
                return $value;
            }
        }

        $path = parse_url($value, PHP_URL_PATH) ?: $value;
        $query = parse_url($value, PHP_URL_QUERY);
        $basePath = trim((string) request()->getBaseUrl(), '/');

        $path = ltrim($path, '/');

        if ($basePath !== '' && str_starts_with($path, $basePath.'/')) {
            $path = substr($path, strlen($basePath) + 1);
        }

        foreach (['storage/app/public/', 'public/storage/', 'storage/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        return $query ? $path.'?'.$query : $path;
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    protected function dateFormatOptions(): array
    {
        return [
            ['value' => 'M d, Y', 'label' => now()->format('M d, Y').' (M d, Y)'],
            ['value' => 'd/m/Y', 'label' => now()->format('d/m/Y').' (d/m/Y)'],
            ['value' => 'm/d/Y', 'label' => now()->format('m/d/Y').' (m/d/Y)'],
            ['value' => 'Y-m-d', 'label' => now()->format('Y-m-d').' (Y-m-d)'],
            ['value' => 'd M Y', 'label' => now()->format('d M Y').' (d M Y)'],
        ];
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    protected function dateTimeFormatOptions(): array
    {
        return [
            ['value' => 'M d, Y H:i', 'label' => now()->format('M d, Y H:i').' (M d, Y H:i)'],
            ['value' => 'd/m/Y H:i', 'label' => now()->format('d/m/Y H:i').' (d/m/Y H:i)'],
            ['value' => 'm/d/Y h:i A', 'label' => now()->format('m/d/Y h:i A').' (m/d/Y h:i A)'],
            ['value' => 'Y-m-d H:i:s', 'label' => now()->format('Y-m-d H:i:s').' (Y-m-d H:i:s)'],
            ['value' => 'd M Y H:i', 'label' => now()->format('d M Y H:i').' (d M Y H:i)'],
        ];
    }

    protected function optionOrDefault(string $key, string $default = ''): string
    {
        $value = $this->options->get($key);

        if ($value === null) {
            return $default;
        }

        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : $default;
    }

    public function render(): View
    {
        return view('adminsettings::livewire.general', [
            'dateFormatOptions' => $this->dateFormatOptions(),
            'dateTimeFormatOptions' => $this->dateTimeFormatOptions(),
            'timezoneOptions' => timezone_select_options(),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('General settings'),
        ]);
    }
}
