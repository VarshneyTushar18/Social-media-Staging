<?php

namespace Modules\AdminLanguages\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Modules\AdminLanguages\Models\Language;
use Modules\AdminLanguages\Support\LanguageMaintenanceService;
use Modules\AdminLanguages\Support\TranslationCatalog;

#[Title('Translation overrides')]
class TranslationsPage extends Component
{
    use WithFileUploads;
    use WithPagination;

    protected string $pageName = 'page';

    public Language $language;

    public string $search = '';

    public array $translations = [];

    public array $fieldMap = [];

    public mixed $importFile = null;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    protected TranslationCatalog $catalog;

    protected LanguageMaintenanceService $maintenance;

    public function boot(TranslationCatalog $catalog, LanguageMaintenanceService $maintenance): void
    {
        $this->catalog = $catalog;
        $this->maintenance = $maintenance;
    }

    public function mount(Language $language): void
    {
        $this->language = $language;
    }

    public function updatingSearch(): void
    {
        $this->resetPage($this->pageName);
    }

    public function saveTranslations(): void
    {
        $this->validate([
            'translations' => ['array'],
            'translations.*' => ['nullable', 'string', 'max:65535'],
        ], [
            'translations.*.string' => __('Each translation must be text.'),
            'translations.*.max' => __('Each translation may not be greater than 65535 characters.'),
        ]);

        $payload = [];

        foreach ($this->translations as $field => $value) {
            $key = $this->fieldMap[$field] ?? null;

            if (! is_string($key) || $field !== $this->fieldName($key) || mb_strlen($key) > 255) {
                continue;
            }

            $payload[$key] = (string) $value;
        }

        $this->catalog->saveOverrides($this->language->code, $payload);
        $this->statusMessage = __('Language saved successfully.');
        $this->errorMessage = null;
    }

    public function importTranslations(): void
    {
        $validated = $this->validate([
            'importFile' => ['required', 'file', 'mimes:json', 'max:10240'],
        ], [
            'importFile.required' => __('Please choose a JSON file to import.'),
            'importFile.mimes' => __('The translation file must be a JSON file.'),
            'importFile.max' => __('The translation file may not be larger than 10 MB.'),
        ]);

        $contents = file_get_contents($validated['importFile']->getRealPath());
        $payload = json_decode($contents ?: '{}', true);
        $payload = is_array($payload) ? $this->sanitizeTranslationPayload($payload) : null;

        if ($payload === null) {
            $this->errorMessage = __('The import file must be a JSON object of translation keys and text values.');
            $this->statusMessage = null;

            return;
        }

        $this->catalog->import($this->language->code, $payload);
        $this->reset('importFile');
        $this->statusMessage = __('Language saved successfully.');
        $this->errorMessage = null;
        $this->resetPage($this->pageName);
    }

    public function updateLanguages(): void
    {
        $count = $this->maintenance->updateMissing($this->language);

        $this->statusMessage = $count > 0
            ? __('Updated :count missing translations.', ['count' => $count])
            : __('No missing translations found.');

        $this->errorMessage = null;
    }

    public function autoTranslate(): void
    {
        $this->maintenance->createLanguage($this->language);

        $this->statusMessage = __('Auto translation completed successfully.');
        $this->errorMessage = null;
    }

    public function render(): View
    {
        $items = $this->catalog->paginatedForLocale(
            $this->language->code,
            $this->search,
            30
        );

        $this->fieldMap = [];

        foreach ($items as $item) {
            $field = $this->fieldName((string) $item['key']);
            $this->fieldMap[$field] = (string) $item['key'];

            if (! array_key_exists($field, $this->translations)) {
                $this->translations[$field] = (string) ($item['override'] ?? $item['value']);
            }
        }

        return view('adminlanguages::livewire.translations-page', [
            'items' => $items,
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Translation overrides'),
        ]);
    }

    public function fieldName(string $key): string
    {
        return 'k_'.md5($key);
    }

    protected function sanitizeTranslationPayload(array $payload): ?array
    {
        if ($payload !== [] && array_is_list($payload)) {
            return null;
        }

        $sanitized = [];

        foreach ($payload as $key => $value) {
            if ($value !== null && ! is_string($value) && ! is_int($value) && ! is_float($value)) {
                return null;
            }

            $key = trim((string) $key);

            if ($key === '' || mb_strlen($key) > 255 || mb_strlen((string) $value) > 65535) {
                continue;
            }

            $sanitized[$key] = (string) $value;
        }

        return $sanitized;
    }
}
