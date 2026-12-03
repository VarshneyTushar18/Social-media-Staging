<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Str;

/**
 * Per-section OpenAI JSON expectations and normalization for structure-driven prompt sites.
 */
final class WebsiteSectionContentSchemas
{
    /**
     * @return list<string>
     */
    public static function supportedTypes(): array
    {
        $types = [];
        foreach (WebsiteStructurePlan::SECTION_TYPES_BY_PAGE as $list) {
            foreach ($list as $type) {
                $types[$type] = true;
            }
        }

        return array_keys($types);
    }

    public static function isSupported(string $type): bool
    {
        $type = strtolower(trim($type));

        return in_array($type, self::supportedTypes(), true);
    }

    /**
     * @param  array<string, mixed>  $meta  structure_plan section row (name, description, source, …)
     */
    public static function userPromptForSection(
        string $siteName,
        string $ownerPrompt,
        string $pageSlug,
        string $pageName,
        string $sectionType,
        array $meta,
        string $designJson,
        bool $phase4Generation = false,
    ): string {
        $sectionName = trim((string) ($meta['name'] ?? ''));
        $sectionDescription = trim((string) ($meta['description'] ?? ''));

        $schema = self::jsonSchemaInstructions($sectionType, $phase4Generation);

        $outputRules = [
            '- Include "type" set to "'.$sectionType.'".',
            '- Match the schema for this section type:',
            $schema,
            '- Do not invent extra sections or pages.',
            '- Short CTA labels max 4 words / 40 chars.',
            '- Icons: Font Awesome 6 solid slug without fa- prefix.',
            '- image_query: 3–8 English words matching industry (when applicable).',
        ];

        if (WebsiteDesignPhase5::willApplyOnNewGeneration() && WebsiteContentLanguage::isConfiguredEnglishOnly()) {
            $outputRules[] = '- '.WebsiteContentLanguage::phase5EnglishOnlyPromptRule();
        } elseif ($phase4Generation) {
            $outputRules[] = '- '.WebsiteContentLanguage::languagePromptRule();
        }

        return implode("\n", array_filter([
            'Write landing-page content for ONE section only. Return JSON only — no markdown.',
            'Global design system (use for tone and consistency; do not repeat full theme in output):',
            $designJson,
            '',
            'Site name: '.$siteName,
            'Page: '.$pageName.' (slug: '.$pageSlug.')',
            'Section type: '.$sectionType,
            $sectionName !== '' ? 'Section label from owner plan: '.$sectionName : null,
            $sectionDescription !== '' ? 'Section intent: '.$sectionDescription : null,
            '',
            'Business brief:',
            $ownerPrompt,
            '',
            'Output rules:',
            ...$outputRules,
        ]));
    }

    public static function jsonSchemaInstructions(string $type, bool $phase4Generation = false): string
    {
        return match ($type) {
            'hero' => 'hero: headline, subheadline, cta_text, image_query, image_alt',
            'about' => 'about: headline, body (2 short paragraphs), image_query, image_alt',
            'services', 'details' => 'services/details: headline, items[3-6]{title, description, icon}',
            'highlights' => 'highlights: headline, subheadline, items[4-6]{title, description, icon}',
            'faq', 'faqs' => 'faq: headline, subheadline, items[3-5]{question, answer}',
            'contact' => 'contact: headline, body, email_placeholder, phone_placeholder, image_query',
            'form' => 'form: headline, body, email_placeholder, phone_placeholder',
            'mission_vision' => 'mission_vision: headline, body (mission paragraph then blank line then vision paragraph)',
            'values' => 'values: headline, items[3-6]{title, description}',
            'team' => $phase4Generation
                ? WebsiteDesignV4Prompt::teamSchemaLine()
                : 'team: headline, body, items[2-4]{name, role, blurb}',
            'process' => 'process: headline, items[3-5]{title, description}',
            'cta' => 'cta: headline, body, cta_text',
            'listing', 'featured_post', 'single_post', 'newsletter' => self::blogSectionSchema($type),
            default => 'generic: headline, subheadline, body, cta_text (optional)',
        };
    }

    protected static function blogSectionSchema(string $type): string
    {
        return match ($type) {
            'listing' => 'listing: headline, subheadline',
            'featured_post' => 'featured_post: headline, title, excerpt',
            'single_post' => 'single_post: title, body',
            'newsletter' => 'newsletter: headline, body, cta_text',
            default => 'headline, body',
        };
    }

    /**
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    public static function normalizeSectionPayload(string $type, array $decoded, array $meta): array
    {
        $type = strtolower(trim($type));
        $decoded['type'] = $type;
        $decoded['section_name'] = trim((string) ($meta['name'] ?? ''));
        $decoded['section_source'] = (string) ($meta['source'] ?? WebsiteStructurePlan::SOURCE_AI);
        $decoded['generation_status'] = 'completed';
        if (trim((string) ($meta['structure_slot'] ?? '')) !== '') {
            $decoded['structure_slot'] = trim((string) $meta['structure_slot']);
        }

        if (isset($decoded['headline'])) {
            $decoded['headline'] = trim((string) $decoded['headline']);
        }

        if ($type === 'hero' && isset($decoded['cta_text'])) {
            $decoded['cta_text'] = WebsiteLandingHeaderCopy::shortHeroCta((string) $decoded['cta_text']);
        }

        if (in_array($type, ['services', 'details'], true) && isset($decoded['items']) && is_array($decoded['items'])) {
            $decoded['items'] = array_values(array_filter($decoded['items'], fn ($item) => is_array($item)));
        }

        if ($type === 'form' && ! isset($decoded['type'])) {
            $decoded['type'] = 'form';
        }

        if (! self::isSupported($type)) {
            $decoded['type'] = 'generic';
            $decoded['generic_kind'] = $type;
            $decoded['render_as'] = 'generic';
        }

        return self::coerceSectionTextFields($decoded);
    }

    /**
     * Normalize AI section copy so array paragraphs become editor/render-safe strings.
     */
    public static function coerceText(mixed $value): string
    {
        if (is_array($value)) {
            $parts = [];

            foreach ($value as $part) {
                $text = is_array($part) ? self::coerceText($part) : trim((string) $part);

                if ($text !== '') {
                    $parts[] = $text;
                }
            }

            return implode("\n\n", $parts);
        }

        return trim((string) ($value ?? ''));
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    public static function coerceSectionTextFields(array $section): array
    {
        foreach (['body', 'subheadline'] as $key) {
            if (! array_key_exists($key, $section)) {
                continue;
            }

            if (is_array($section[$key])) {
                $section[$key] = self::coerceText($section[$key]);
            }
        }

        return $section;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function coerceStoredTextFields(array $content): array
    {
        if (is_array($content['sections'] ?? null)) {
            foreach ($content['sections'] as $index => $section) {
                if (is_array($section)) {
                    $content['sections'][$index] = self::coerceSectionTextFields($section);
                }
            }
        }

        if (is_array($content['structured_sections'] ?? null)) {
            foreach ($content['structured_sections'] as $pageKey => $sections) {
                if (! is_array($sections)) {
                    continue;
                }

                foreach ($sections as $index => $section) {
                    if (is_array($section)) {
                        $content['structured_sections'][$pageKey][$index] = self::coerceSectionTextFields($section);
                    }
                }
            }
        }

        if (is_array($content['pages'] ?? null)) {
            foreach ($content['pages'] as $pageKey => $section) {
                if (is_array($section)) {
                    $content['pages'][$pageKey] = self::coerceSectionTextFields($section);
                }
            }
        }

        if (is_array($content['completed_section_slots'] ?? null)) {
            foreach ($content['completed_section_slots'] as $slot => $section) {
                if (is_array($section)) {
                    $content['completed_section_slots'][$slot] = self::coerceSectionTextFields($section);
                }
            }
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public static function sectionSlotKey(string $pageSlug, string $type, int $order): string
    {
        return $pageSlug.':'.$type.':'.max(1, $order);
    }
}