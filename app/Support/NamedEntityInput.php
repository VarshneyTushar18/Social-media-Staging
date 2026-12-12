<?php

namespace App\Support;

final class NamedEntityInput
{
    /**
     * @return array<int, string>
     */
    public static function rules(int $min = 2, int $max = 100): array
    {
        return ['required', 'string', 'min:'.$min, 'max:'.$max, 'regex:/\p{L}/u'];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $field, string $label, int $min = 2, int $max = 100): array
    {
        return [
            $field.'.required' => __('This field is required.'),
            $field.'.min' => __(':label must be at least :min characters.', ['label' => $label, 'min' => $min]),
            $field.'.max' => __(':label must be :max characters or fewer.', ['label' => $label, 'max' => $max]),
            $field.'.regex' => __(':label must include letters, not only numbers or symbols.', ['label' => $label]),
        ];
    }

    public static function normalize(?string $value): string
    {
        return preg_replace('/\s+/', ' ', trim((string) $value)) ?? '';
    }
}
