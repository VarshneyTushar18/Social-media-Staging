<?php

namespace Modules\AppWebsiteBuilder\Support;

use Livewire\Component;

final class WebsiteBuilderUi
{
    /**
     * Show a toast that auto-dismisses (same bus as the app shell).
     */
    public static function toast(Component $livewire, string $type, string $message, ?string $title = null): void
    {
        $detail = array_filter([
            'type' => in_array($type, ['error', 'warning', 'success'], true) ? $type : 'success',
            'title' => $title,
            'message' => $message,
        ], static fn ($value) => $value !== null && $value !== '');

        $livewire->js(sprintf(
            'window.dispatchEvent(new CustomEvent("app-toast", { detail: %s }))',
            json_encode($detail, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
        ));
    }

    public static function toastSuccess(Component $livewire, string $message, ?string $title = null): void
    {
        self::toast($livewire, 'success', $message, $title);
    }

    public static function toastError(Component $livewire, string $message, ?string $title = null): void
    {
        self::toast($livewire, 'error', self::formatErrorMessageForToast($message), $title);
    }

    public static function formatErrorMessageForToast(string $message): string
    {
        $message = trim($message);

        if ($message === '') {
            return $message;
        }

        if (preg_match('#https?://\S+#', $message, $matches)) {
            $url = rtrim($matches[0], '.,);]');
            $text = preg_replace('#\s+at\s+'.preg_quote($matches[0], '#').'[\s.]*$#iu', '', $message);
            $text = preg_replace('#\s+'.preg_quote($matches[0], '#').'[\s.]*$#iu', '', $text);
            $text = trim(rtrim($text, '. '));

            if (str_contains($url, 'platform.openai.com')) {
                $text = $text !== ''
                    ? preg_replace('/\s*Add credits to continue using the API\.?\s*$/iu', '', $text)
                    : '';
                $text = trim($text);

                if ($text === '' || stripos($text, 'no credits') !== false) {
                    $text = __('Your OpenAI API has no credits. Add billing here:');
                }
            }

            if ($text !== '') {
                return rtrim($text, '.').".\n".$url;
            }

            return $url;
        }

        return $message;
    }

    public static function toastWarning(Component $livewire, string $message, ?string $title = null): void
    {
        self::toast($livewire, 'warning', $message, $title);
    }
}
