<?php

namespace Modules\AppWebsiteBuilder\Support;

final class WebsiteWizardPagePlan
{
    public const PAGE_HOME = 'home';

    public const PAGE_ABOUT = 'about';

    public const PAGE_SERVICES = 'services';

    public const PAGE_BLOG = 'blog';

    public const PAGE_CONTACT = 'contact';

    /**
     * @return list<array{key: string, label: string, locked?: bool}>
     */
    public static function pageOptions(): array
    {
        return [
            [
                'key' => self::PAGE_HOME,
                'label' => __('Home'),
                'locked' => true,
            ],
            [
                'key' => self::PAGE_ABOUT,
                'label' => __('About'),
            ],
            [
                'key' => self::PAGE_SERVICES,
                'label' => __('Services'),
            ],
            [
                'key' => self::PAGE_BLOG,
                'label' => __('Blog'),
            ],
            [
                'key' => self::PAGE_CONTACT,
                'label' => __('Contact'),
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function defaultSelection(): array
    {
        return [
            self::PAGE_HOME,
        ];
    }

    /**
     * @param  list<string>  $selected
     * @return list<string>
     */
    public static function normalizeSelection(array $selected): array
    {
        $allowed = collect(self::pageOptions())->pluck('key')->all();
        $selected = array_values(array_unique(array_filter(
            $selected,
            fn (string $key): bool => in_array($key, $allowed, true),
        )));

        if (! in_array(self::PAGE_HOME, $selected, true)) {
            array_unshift($selected, self::PAGE_HOME);
        }

        $order = array_flip($allowed);

        usort($selected, fn (string $a, string $b): int => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return $selected;
    }

    /**
     * Pages step list: Home (always) plus other pages only when the user named them in the prompt.
     *
     * @return list<string>
     */
    public static function pagesStepFromPrompt(string $prompt): array
    {
        $haystack = mb_strtolower(trim($prompt));
        $optional = [];

        if ($haystack !== '' && preg_match('/\bpages?\s*:\s*([^\n.]+)/iu', $prompt, $matches) === 1) {
            foreach (self::parseExplicitPageList((string) ($matches[1] ?? '')) as $key) {
                if ($key !== self::PAGE_HOME) {
                    $optional[] = $key;
                }
            }
        }

        foreach (self::strictOptionalPagePatterns() as $key => $pattern) {
            if (preg_match($pattern, $haystack) === 1) {
                $optional[] = $key;
            }
        }

        $optional = array_values(array_unique($optional));

        return self::normalizeSelection(array_merge([self::PAGE_HOME], $optional));
    }

    /**
     * @param  list<string>  $visibleKeys
     * @return list<array{key: string, label: string, locked?: bool}>
     */
    public static function visiblePageOptions(array $visibleKeys): array
    {
        $all = self::pageOptions();
        $visibleKeys = self::normalizeSelection($visibleKeys);

        return array_values(array_filter(
            $all,
            fn (array $option): bool => in_array((string) ($option['key'] ?? ''), $visibleKeys, true),
        ));
    }

    /**
     * @return array<string, string>
     */
    private static function strictOptionalPagePatterns(): array
    {
        return [
            self::PAGE_ABOUT => '/\babout(?:\s+us)?(?:\s+page)?\b/u',
            self::PAGE_SERVICES => '/\bservices(?:\s+page)?\b|\bservice\s+page\b/u',
            self::PAGE_BLOG => '/\bblog(?:\s+page)?\b/u',
            self::PAGE_CONTACT => '/\bcontact(?:\s+page)?\b(?!\s+us\b)/u',
        ];
    }

    /**
     * @return list<string>
     */
    private static function parseExplicitPageList(string $segment): array
    {
        $segment = mb_strtolower(trim($segment));

        if ($segment === '') {
            return [];
        }

        $parts = preg_split('/\s*(?:,|&|\/|\band\b)\s*/u', $segment) ?: [];
        $keys = [];

        foreach ($parts as $part) {
            $token = trim(preg_replace('/\s+page$/u', '', $part) ?? '');

            if ($token === '') {
                continue;
            }

            $key = match ($token) {
                'home', 'homepage' => self::PAGE_HOME,
                'about' => self::PAGE_ABOUT,
                'service', 'services' => self::PAGE_SERVICES,
                'blog' => self::PAGE_BLOG,
                'contact' => self::PAGE_CONTACT,
                default => null,
            };

            if ($key !== null) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * @param  list<string>  $selected
     * @return array<string, mixed>
     */
    public static function applyToContent(array $content, array $selected): array
    {
        return WebsiteMultiPage::splitContentIntoPages($content, $selected);
    }

    /**
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @return list<string>
     */
    public static function pageKeysFromStructurePlan(array $structurePlan): array
    {
        if (($structurePlan['pages'] ?? null) === null) {
            return self::defaultSelection();
        }

        return WebsiteStructurePlan::canonicalPageKeys($structurePlan);
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @return array<string, mixed>
     */
    public static function applyStructurePlanToContent(array $content, array $structurePlan): array
    {
        $content = WebsiteStructurePlan::attachToContent($content, $structurePlan);

        return WebsiteMultiPage::splitContentIntoPages(
            $content,
            self::pageKeysFromStructurePlan($structurePlan),
        );
    }
}