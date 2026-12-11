<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SeoAiOutputValidator
{
    /**
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    public static function validateInterpret(array $decoded): array
    {
        $validator = Validator::make($decoded, [
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'summary' => ['required', 'string', 'max:600'],
            'strengths' => ['nullable', 'array', 'max:12'],
            'strengths.*' => ['string', 'max:200'],
            'fixes' => ['nullable', 'array', 'max:30'],
            'fixes.*.area' => ['required', 'string', 'max:120'],
            'fixes.*.issue' => ['required', 'string', 'max:400'],
            'fixes.*.recommendation' => ['required', 'string', 'max:500'],
            'suggested_seo_patches' => ['nullable', 'array'],
            'suggested_seo_patches.pages' => ['nullable', 'array'],
            'suggested_seo_patches.pages.*.seo_title' => ['nullable', 'string', 'max:70'],
            'suggested_seo_patches.pages.*.meta_description' => ['nullable', 'string', 'max:160'],
            'suggested_seo_patches.pages.*.canonical_url' => ['nullable', 'string', 'max:2048'],
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        $clean = $validator->validated();
        $clean['summary'] = WebsitePageSeo::sanitizePlainText((string) $clean['summary'], 600);

        if (isset($clean['suggested_seo_patches']['pages']) && is_array($clean['suggested_seo_patches']['pages'])) {
            foreach ($clean['suggested_seo_patches']['pages'] as $page => $fields) {
                if (! is_array($fields)) {
                    continue;
                }
                $clean['suggested_seo_patches']['pages'][$page] = WebsitePageSeo::validatePatch($fields);
            }
        }

        return $clean;
    }
}