<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Validates and normalizes AI website structure plans for the prompt wizard.
 */
final class WebsiteStructurePlan
{
    public const SOURCE_USER = 'user_requested';

    public const SOURCE_AI = 'ai_suggested';

    /**
     * Section types the renderer understands today (grouped by canonical page).
     *
     * @var array<string, list<string>>
     */
    public const SECTION_TYPES_BY_PAGE = [
      WebsiteWizardPagePlan::PAGE_HOME => [
          'hero',
          'about',
          'services',
          'highlights',
          'faq',
          'contact',
          'generic',
      ],
      WebsiteWizardPagePlan::PAGE_ABOUT => [
          'about',
          'mission_vision',
          'values',
          'team',
          'generic',
      ],
      WebsiteWizardPagePlan::PAGE_SERVICES => [
          'services',
          'details',
          'process',
          'faqs',
          'cta',
          'highlights',
          'generic',
      ],
      WebsiteWizardPagePlan::PAGE_BLOG => [
          'listing',
          'featured_post',
          'single_post',
          'newsletter',
          'generic',
      ],
      WebsiteWizardPagePlan::PAGE_CONTACT => [
          'contact',
          'form',
          'faq',
          'generic',
      ],
    ];

    /**
     * @return list<string>
     */
    public static function sectionTypesForPage(string $pageSlug): array
    {
        $types = self::SECTION_TYPES_BY_PAGE[$pageSlug] ?? ['generic'];

        if (! in_array('generic', $types, true)) {
            $types[] = 'generic';
        }

        return $types;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function sectionTypeOptionsForPage(string $pageSlug): array
    {
        return array_map(
            fn (string $type): array => [
                'value' => $type,
                'label' => $type === 'generic' ? __('Generic block') : Str::headline(str_replace('_', ' ', $type)),
            ],
            self::sectionTypesForPage($pageSlug),
        );
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function normalizeUserConfirmedPlan(array $plan): array
    {
        $pagesIn = is_array($plan['pages'] ?? null) ? $plan['pages'] : [];

        if ($pagesIn === []) {
            throw new RuntimeException(__('Add at least one page before confirming.'));
        }

        $normalizedPages = [];
        $pageOrder = [];
        $hasHome = false;

        foreach ($pagesIn as $rawPage) {
            if (! is_array($rawPage)) {
                continue;
            }

            $slug = (string) ($rawPage['slug'] ?? '');
            if (! in_array($slug, collect(WebsiteWizardPagePlan::pageOptions())->pluck('key')->all(), true)) {
                throw new RuntimeException(__('Page :slug is not supported. Use Home, About, Services, Blog, or Contact.', ['slug' => $slug]));
            }

            if ($slug === WebsiteWizardPagePlan::PAGE_HOME) {
                $hasHome = true;
            }

            $pageName = trim((string) ($rawPage['name'] ?? ''));
            if ($pageName === '') {
                $pageName = WebsiteMultiPage::pageLabel($slug);
            }

            $sectionsIn = is_array($rawPage['sections'] ?? null) ? $rawPage['sections'] : [];
            if ($sectionsIn === []) {
                throw new RuntimeException(__('Page :name must include at least one section.', ['name' => $pageName]));
            }

            $sections = [];
            $seenTypes = [];
            $orderFallback = 1;

            foreach ($sectionsIn as $rawSection) {
                if (! is_array($rawSection)) {
                    continue;
                }

                $type = self::normalizeSectionTypeForPage(
                    $slug,
                    (string) ($rawSection['type'] ?? ''),
                    (string) ($rawSection['name'] ?? ''),
                );

                if ($type === '') {
                    throw new RuntimeException(__('A section on :page has an invalid type.', ['page' => $pageName]));
                }

                if (isset($seenTypes[$type]) && $type !== 'generic') {
                    throw new RuntimeException(__('Duplicate section type :type on :page.', ['type' => $type, 'page' => $pageName]));
                }
                $seenTypes[$type] = true;

                $name = trim((string) ($rawSection['name'] ?? ''));
                if ($name === '') {
                    $name = Str::headline(str_replace('_', ' ', $type));
                }

                $source = (string) ($rawSection['source'] ?? self::SOURCE_AI);
                if (! in_array($source, [self::SOURCE_USER, self::SOURCE_AI], true)) {
                    $source = self::SOURCE_AI;
                }

                $order = (int) ($rawSection['order'] ?? 0);
                if ($order < 1) {
                    $order = $orderFallback;
                }

                $sections[] = [
                    'id' => trim((string) ($rawSection['id'] ?? '')) !== '' ? (string) $rawSection['id'] : (string) Str::uuid(),
                    'name' => mb_substr($name, 0, 120),
                    'type' => $type,
                    'description' => mb_substr(trim((string) ($rawSection['description'] ?? '')), 0, 500),
                    'order' => $order,
                    'source' => $source,
                    'structure_slot' => WebsiteSectionContentSchemas::sectionSlotKey($slug, $type, $order),
                ];

                $orderFallback = max($orderFallback, $order + 1);
            }

            $sections = self::sortSections($sections);

            WebsiteSectionDuplicateGuard::assertUniqueSlotsOnPage($sections, $pageName);

            $normalizedPages[] = [
                'name' => mb_substr($pageName, 0, 80),
                'slug' => $slug,
                'description' => mb_substr(trim((string) ($rawPage['description'] ?? '')), 0, 500),
                'sections' => $sections,
            ];

            $pageOrder[] = $slug;
        }

        if (! $hasHome) {
            throw new RuntimeException(__('Home is required.'));
        }

        // Home first, then user-defined order for remaining pages.
        $pageOrder = self::orderPageKeys($pageOrder);

        return [
            'pages' => self::sortPagesByOrder($normalizedPages, $pageOrder),
            'page_order' => $pageOrder,
            'confirmed' => true,
            'confirmed_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  list<string>  $pageOrder
     * @return list<string>
     */
    private static function orderPageKeys(array $pageOrder): array
    {
        $pageOrder = array_values(array_unique($pageOrder));
        $homeFirst = [WebsiteWizardPagePlan::PAGE_HOME];
        $rest = array_values(array_filter(
            $pageOrder,
            fn (string $slug): bool => $slug !== WebsiteWizardPagePlan::PAGE_HOME,
        ));

        return array_merge($homeFirst, $rest);
    }

    /**
     * @param  list<array<string, mixed>>  $pages
     * @param  list<string>  $pageOrder
     * @return list<array<string, mixed>>
     */
    private static function sortPagesByOrder(array $pages, array $pageOrder): array
    {
        $bySlug = [];
        foreach ($pages as $page) {
            $bySlug[(string) ($page['slug'] ?? '')] = $page;
        }

        $sorted = [];
        foreach ($pageOrder as $slug) {
            if (isset($bySlug[$slug])) {
                $sorted[] = $bySlug[$slug];
            }
        }

        return $sorted !== [] ? $sorted : $pages;
    }

    private static function normalizeSectionTypeForPage(string $pageSlug, string $type, string $name): string
    {
        $type = self::normalizeSectionType($type, $name);
        if ($type === '') {
            return '';
        }

        $allowed = self::sectionTypesForPage($pageSlug);

        return in_array($type, $allowed, true) ? $type : '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function defaultSectionsForPagePublic(string $pageKey, string $userPrompt): array
    {
        $sections = self::defaultSectionsForPage($pageKey, $userPrompt);
        foreach ($sections as $i => $section) {
            $sections[$i]['id'] = (string) Str::uuid();
        }

        return $sections;
    }

    /**
     * @var array<string, string>
     */
    private const PAGE_SLUG_ALIASES = [
        'home' => WebsiteWizardPagePlan::PAGE_HOME,
        'homepage' => WebsiteWizardPagePlan::PAGE_HOME,
        'index' => WebsiteWizardPagePlan::PAGE_HOME,
        'about' => WebsiteWizardPagePlan::PAGE_ABOUT,
        'about-us' => WebsiteWizardPagePlan::PAGE_ABOUT,
        'about_us' => WebsiteWizardPagePlan::PAGE_ABOUT,
        'our-story' => WebsiteWizardPagePlan::PAGE_ABOUT,
        'services' => WebsiteWizardPagePlan::PAGE_SERVICES,
        'service' => WebsiteWizardPagePlan::PAGE_SERVICES,
        'products' => WebsiteWizardPagePlan::PAGE_SERVICES,
        'product' => WebsiteWizardPagePlan::PAGE_SERVICES,
        'shop' => WebsiteWizardPagePlan::PAGE_SERVICES,
        'catalog' => WebsiteWizardPagePlan::PAGE_SERVICES,
        'store' => WebsiteWizardPagePlan::PAGE_SERVICES,
        'collections' => WebsiteWizardPagePlan::PAGE_SERVICES,
        'blog' => WebsiteWizardPagePlan::PAGE_BLOG,
        'news' => WebsiteWizardPagePlan::PAGE_BLOG,
        'articles' => WebsiteWizardPagePlan::PAGE_BLOG,
        'contact' => WebsiteWizardPagePlan::PAGE_CONTACT,
        'contact-us' => WebsiteWizardPagePlan::PAGE_CONTACT,
        'contact_us' => WebsiteWizardPagePlan::PAGE_CONTACT,
        'get-in-touch' => WebsiteWizardPagePlan::PAGE_CONTACT,
    ];

    /**
     * @var array<string, string>
     */
    private const SECTION_TYPE_ALIASES = [
        'hero' => 'hero',
        'hero-banner' => 'hero',
        'banner' => 'hero',
        'about' => 'about',
        'about-us' => 'about',
        'our-story' => 'about',
        'story' => 'about',
        'services' => 'services',
        'service' => 'services',
        'offerings' => 'services',
        'featured-products' => 'services',
        'products' => 'services',
        'product-grid' => 'services',
        'highlights' => 'highlights',
        'features' => 'highlights',
        'benefits' => 'highlights',
        'testimonials' => 'highlights',
        'reviews' => 'highlights',
        'faq' => 'faq',
        'faqs' => 'faq',
        'questions' => 'faq',
        'contact' => 'contact',
        'contact-form' => 'form',
        'form' => 'form',
        'mission' => 'mission_vision',
        'vision' => 'mission_vision',
        'mission-vision' => 'mission_vision',
        'mission_and_vision' => 'mission_vision',
        'values' => 'values',
        'team' => 'team',
        'our-team' => 'team',
        'details' => 'details',
        'process' => 'process',
        'how-it-works' => 'process',
        'cta' => 'cta',
        'call-to-action' => 'cta',
        'listing' => 'listing',
        'blog-listing' => 'listing',
        'featured-post' => 'featured_post',
        'featured_post' => 'featured_post',
        'single-post' => 'single_post',
        'single_post' => 'single_post',
        'newsletter' => 'newsletter',
        'subscribe' => 'newsletter',
        'generic' => 'generic',
        'custom' => 'generic',
    ];

    /**
     * @param  array<string, mixed>  $decoded
     * @return array{pages: list<array<string, mixed>>}
     */
    public static function normalizeFromAiPayload(array $decoded): array
    {
        $rawPages = $decoded['pages'] ?? null;

        if (! is_array($rawPages) || $rawPages === []) {
            throw new RuntimeException(__('AI structure response is missing pages.'));
        }

        /** @var array<string, array<string, mixed>> $merged */
        $merged = [];

        foreach ($rawPages as $index => $rawPage) {
            if (! is_array($rawPage)) {
                continue;
            }

            $canonical = self::normalizePageSlug(
                (string) ($rawPage['slug'] ?? ''),
                (string) ($rawPage['name'] ?? ''),
            );

            if ($canonical === '') {
                continue;
            }

            $pageName = trim((string) ($rawPage['name'] ?? ''));
            if ($pageName === '') {
                $pageName = WebsiteMultiPage::pageLabel($canonical);
            }

            $pageDescription = trim((string) ($rawPage['description'] ?? ''));

            $sections = self::normalizeSections(
                is_array($rawPage['sections'] ?? null) ? $rawPage['sections'] : [],
                $canonical,
            );

            if (! isset($merged[$canonical])) {
                $merged[$canonical] = [
                    'name' => $pageName,
                    'slug' => $canonical,
                    'description' => $pageDescription,
                    'sections' => [],
                ];
            } else {
                if ($merged[$canonical]['description'] === '' && $pageDescription !== '') {
                    $merged[$canonical]['description'] = $pageDescription;
                }
                if (mb_strlen($pageName) > mb_strlen((string) $merged[$canonical]['name'])) {
                    $merged[$canonical]['name'] = $pageName;
                }
            }

            foreach ($sections as $section) {
                $merged[$canonical]['sections'][] = $section;
            }
        }

        if (! isset($merged[WebsiteWizardPagePlan::PAGE_HOME])) {
            $merged = [WebsiteWizardPagePlan::PAGE_HOME => self::defaultHomePage()] + $merged;
        }

        $orderedKeys = WebsiteWizardPagePlan::normalizeSelection(array_keys($merged));
        $pages = [];

        foreach ($orderedKeys as $key) {
            if (! isset($merged[$key])) {
                continue;
            }

            $page = $merged[$key];
            $page['sections'] = self::dedupeSections($page['sections']);
            $page['sections'] = self::sortSections($page['sections']);
            $page['sections'] = self::finalizeWizardPageSections(
                $page['sections'],
                (string) ($page['slug'] ?? ''),
            );
            $pages[] = $page;
        }

        if ($pages === []) {
            throw new RuntimeException(__('AI structure response contained no usable pages.'));
        }

        return ['pages' => $pages];
    }

    /**
     * Keep AI/user section lists as returned (after dedupe). Only apply page defaults when empty.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    public static function finalizeWizardPageSections(array $sections, string $pageSlug): array
    {
        $pageSlug = strtolower(trim($pageSlug));

        $sections = array_values(array_filter($sections, fn ($s) => is_array($s)));

        usort($sections, function (array $a, array $b): int {
            $aUser = ($a['source'] ?? '') === self::SOURCE_USER ? 0 : 1;
            $bUser = ($b['source'] ?? '') === self::SOURCE_USER ? 0 : 1;

            if ($aUser !== $bUser) {
                return $aUser <=> $bUser;
            }

            return ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0));
        });

        if ($sections === []) {
            return self::sortSections(self::defaultSectionsForPage($pageSlug, ''));
        }

        return self::sortSections(self::renumberSectionOrders($sections));
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private static function renumberSectionOrders(array $sections): array
    {
        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            $sections[$index]['order'] = $index + 1;
        }

        return $sections;
    }

    /**
     * @param  list<string>  $pageKeys
     * @return array{pages: list<array<string, mixed>>}
     */
    public static function fallbackFromRegexPages(string $siteName, string $userPrompt, array $pageKeys): array
    {
        $pageKeys = WebsiteWizardPagePlan::normalizeSelection($pageKeys);
        $pages = [];

        foreach ($pageKeys as $key) {
            $pages[] = [
                'name' => WebsiteMultiPage::pageLabel($key),
                'slug' => $key,
                'description' => '',
                'sections' => self::defaultSectionsForPage($key, $userPrompt),
            ];
        }

        if ($pages === []) {
            $pages[] = self::defaultHomePage();
        }

        return [
            'pages' => $pages,
            'fallback' => true,
            'site_name' => $siteName,
        ];
    }

    /**
     * @param  array{pages: list<array<string, mixed>>}  $plan
     * @return list<string>
     */
    /**
     * @param  array{pages?: list<array<string, mixed>>}  $plan
     * @param  list<string>  $allowedPageKeys
     * @return array{pages: list<array<string, mixed>>}
     */
    public static function filterToPageKeys(array $plan, array $allowedPageKeys): array
    {
        $allowed = array_fill_keys(WebsiteWizardPagePlan::normalizeSelection($allowedPageKeys), true);
        $pages = [];

        foreach ($plan['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');

            if ($slug === '' || ! isset($allowed[$slug])) {
                continue;
            }

            $pages[] = $page;
        }

        if ($pages === []) {
            return self::fallbackFromRegexPages('', '', array_keys($allowed));
        }

        return array_merge($plan, ['pages' => $pages]);
    }

    /**
     * @param  array{pages?: list<array<string, mixed>>}  $plan
     * @return list<string>
     */
    public static function canonicalPageKeys(array $plan): array
    {
        if (is_array($plan['page_order'] ?? null) && $plan['page_order'] !== []) {
            return WebsiteWizardPagePlan::normalizeSelection($plan['page_order']);
        }

        $keys = [];
        foreach ($plan['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');

            if ($slug !== '') {
                $keys[] = $slug;
            }
        }

        return WebsiteWizardPagePlan::normalizeSelection($keys);
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array{pages: list<array<string, mixed>>}  $plan
     * @return array<string, mixed>
     */
    public static function attachToContent(array $content, array $plan): array
    {
        $content['structure_plan'] = $plan;
        $content['requested_pages'] = WebsiteWizardPagePlan::normalizeSelection(
            self::canonicalPageKeys($plan),
        );

        return $content;
    }

    /**
     * @return array<string, mixed>
     */
    private static function defaultHomePage(): array
    {
        return [
            'name' => WebsiteMultiPage::pageLabel(WebsiteWizardPagePlan::PAGE_HOME),
            'slug' => WebsiteWizardPagePlan::PAGE_HOME,
            'description' => '',
            'sections' => self::defaultSectionsForPage(WebsiteWizardPagePlan::PAGE_HOME, ''),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function defaultSectionsForPage(string $pageKey, string $userPrompt): array
    {
        $haystack = mb_strtolower($userPrompt);
        $source = self::SOURCE_AI;

        return match ($pageKey) {
            WebsiteWizardPagePlan::PAGE_HOME => [
                self::sectionRow('hero', __('Hero'), __('Primary headline and call to action.'), 1, $source),
                self::sectionRow('about', __('About preview'), __('Short introduction to the business.'), 2, $source),
                self::sectionRow('services', __('Services'), __('Key offerings or products.'), 3, $source),
                self::sectionRow('highlights', __('Highlights'), __('Trust signals or benefits.'), 4, $source),
                self::sectionRow('faq', __('FAQ'), __('Common questions.'), 5, $source),
                self::sectionRow('contact', __('Contact'), __('Contact call-to-action.'), 6, $source),
            ],
            WebsiteWizardPagePlan::PAGE_ABOUT => [
                self::sectionRow('about', __('About'), __('Company overview.'), 1, $source),
                self::sectionRow('mission_vision', __('Mission & vision'), __('Why the business exists.'), 2, $source),
                self::sectionRow('values', __('Values'), __('Core principles.'), 3, $source),
                self::sectionRow('generic', __('Story block'), __('Additional narrative.'), 4, $source),
            ],
            WebsiteWizardPagePlan::PAGE_SERVICES => [
                self::sectionRow('services', __('Services'), __('Offer overview.'), 1, $source),
                self::sectionRow('details', __('What we offer'), __('Service or product details.'), 2, $source),
                self::sectionRow('process', __('How it works'), __('Steps customers follow.'), 3, $source),
                self::sectionRow('cta', __('Get started'), __('Strong call to action.'), 4, $source),
            ],
            WebsiteWizardPagePlan::PAGE_BLOG => [
                self::sectionRow('listing', __('Posts'), __('Blog index.'), 1, $source),
                self::sectionRow('featured_post', __('Featured post'), __('Highlighted article.'), 2, $source),
                self::sectionRow('newsletter', __('Newsletter'), __('Email signup.'), 3, $source),
                self::sectionRow('generic', __('Updates'), __('Extra blog promo.'), 4, $source),
            ],
            WebsiteWizardPagePlan::PAGE_CONTACT => [
                self::sectionRow('contact', __('Contact'), __('How to reach you.'), 1, $source),
                self::sectionRow('form', __('Contact form'), __('Way to reach the business.'), 2, $source),
                self::sectionRow('faq', __('FAQ'), __('Common questions.'), 3, $source),
                self::sectionRow('generic', __('Visit us'), __('Hours or location note.'), 4, $source),
            ],
            default => str_contains($haystack, 'contact')
                ? [self::sectionRow('form', __('Contact'), __('Contact section.'), 1, $source)]
                : [],
        };
    }

    /**
     * @return array{name: string, type: string, description: string, order: int, source: string}
     */
    private static function sectionRow(
        string $type,
        string $name,
        string $description,
        int $order,
        string $source,
    ): array {
        return [
            'name' => $name,
            'type' => $type,
            'description' => $description,
            'order' => $order,
            'source' => in_array($source, [self::SOURCE_USER, self::SOURCE_AI], true)
                ? $source
                : self::SOURCE_AI,
        ];
    }

    private static function normalizePageSlug(string $slug, string $name): string
    {
        $slug = self::slugToken($slug !== '' ? $slug : $name);

        if ($slug === '') {
            return '';
        }

        if (isset(self::PAGE_SLUG_ALIASES[$slug])) {
            return self::PAGE_SLUG_ALIASES[$slug];
        }

        $allowed = collect(WebsiteWizardPagePlan::pageOptions())->pluck('key')->all();

        if (in_array($slug, $allowed, true)) {
            return $slug;
        }

        foreach (self::PAGE_SLUG_ALIASES as $alias => $canonical) {
            if (str_contains($slug, str_replace('_', '-', $alias)) || str_contains($slug, $alias)) {
                return $canonical;
            }
        }

        $nameSlug = self::slugToken($name);
        if ($nameSlug !== '' && isset(self::PAGE_SLUG_ALIASES[$nameSlug])) {
            return self::PAGE_SLUG_ALIASES[$nameSlug];
        }

        return '';
    }

    private static function slugToken(string $value): string
    {
        $value = mb_strtolower(trim($value));

        if ($value === '') {
            return '';
        }

        $value = preg_replace('/\s+page$/u', '', $value) ?? $value;

        return Str::slug($value, '_');
    }

    /**
     * @param  list<array<string, mixed>>  $rawSections
     * @return list<array<string, mixed>>
     */
    private static function normalizeSections(array $rawSections, string $pageKey): array
    {
        $allowed = self::SECTION_TYPES_BY_PAGE[$pageKey] ?? [];
        $normalized = [];
        $orderFallback = 1;

        foreach ($rawSections as $raw) {
            if (! is_array($raw)) {
                continue;
            }

            $type = self::normalizeSectionType(
                (string) ($raw['type'] ?? ''),
                (string) ($raw['name'] ?? ''),
            );

            if ($type === '' || ($allowed !== [] && ! in_array($type, $allowed, true))) {
                continue;
            }

            $name = trim((string) ($raw['name'] ?? ''));
            if ($name === '') {
                $name = Str::headline(str_replace('_', ' ', $type));
            }

            $description = trim((string) ($raw['description'] ?? ''));

            $order = (int) ($raw['order'] ?? 0);
            if ($order < 1) {
                $order = $orderFallback;
            }

            $source = (string) ($raw['source'] ?? self::SOURCE_AI);
            if (! in_array($source, [self::SOURCE_USER, self::SOURCE_AI], true)) {
                $source = self::SOURCE_AI;
            }

            $normalized[] = [
                'name' => $name,
                'type' => $type,
                'description' => $description,
                'order' => $order,
                'source' => $source,
            ];

            $orderFallback = max($orderFallback, $order + 1);
        }

        if ($normalized === [] && $pageKey === WebsiteWizardPagePlan::PAGE_HOME) {
            return self::defaultSectionsForPage($pageKey, '');
        }

        return $normalized;
    }

    private static function normalizeSectionType(string $type, string $name): string
    {
        $token = self::slugToken($type !== '' ? $type : $name);

        if ($token === '') {
            return '';
        }

        if (isset(self::SECTION_TYPE_ALIASES[$token])) {
            return self::SECTION_TYPE_ALIASES[$token];
        }

        $hyphenToken = str_replace('_', '-', $token);
        if (isset(self::SECTION_TYPE_ALIASES[$hyphenToken])) {
            return self::SECTION_TYPE_ALIASES[$hyphenToken];
        }

        $allowedFlat = [];
        foreach (self::SECTION_TYPES_BY_PAGE as $types) {
            foreach ($types as $t) {
                $allowedFlat[$t] = true;
            }
        }

        if (isset($allowedFlat[$token])) {
            return $token;
        }

        return '';
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private static function dedupeSections(array $sections): array
    {
        $seen = [];
        $out = [];

        foreach ($sections as $section) {
            $type = (string) ($section['type'] ?? '');

            if ($type === '' || isset($seen[$type])) {
                continue;
            }

            $seen[$type] = true;
            $out[] = $section;
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private static function sortSections(array $sections): array
    {
        usort($sections, function (array $a, array $b): int {
            return ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0));
        });

        $order = 1;
        foreach ($sections as $index => $section) {
            $section['order'] = $order;
            $sections[$index] = $section;
            $order++;
        }

        return $sections;
    }
}