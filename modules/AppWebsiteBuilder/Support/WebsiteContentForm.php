<?php

namespace Modules\AppWebsiteBuilder\Support;

class WebsiteContentForm
{
    /**
     * Section types in saved JSON order (no enrich() filler).
     *
     * @return list<string>
     */
    public static function sectionTypesInStoredOrder(array $stored): array
    {
        $types = [];

        foreach ((array) ($stored['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = strtolower(trim((string) ($section['type'] ?? '')));

            if ($type === '' || in_array($type, $types, true)) {
                continue;
            }

            $types[] = $type;
        }

        return $types;
    }

    /**
     * Edit panel blocks top-to-bottom for this site (nav first, footer last when saved).
     *
     * @return list<string>
     */
    /**
     * Tab labels for the section editor (nav → … → footer).
     *
     * @return list<array{key: string, label: string}>
     */
    public static function editorPanelTabs(array $stored): array
    {
        $labels = [
            'nav' => __('Nav'),
            'hero' => __('Hero'),
            'about' => __('About'),
            'services' => __('Services'),
            'highlights' => __('Highlights'),
            'faq' => __('FAQ'),
            'contact' => __('Contact'),
            'footer' => __('Footer'),
        ];

        $tabs = [];

        foreach (self::editorSectionOrder($stored) as $key) {
            if (! isset($labels[$key])) {
                continue;
            }

            $tabs[] = ['key' => $key, 'label' => $labels[$key]];
        }

        return $tabs;
    }

    public static function editorSectionOrder(array $stored): array
    {
        $types = self::sectionTypesInStoredOrder($stored);

        if ($types === []) {
            return [];
        }

        $order = ['nav'];

        foreach ($types as $type) {
            if (in_array($type, ['nav', 'footer'], true)) {
                continue;
            }

            $order[] = $type;
        }

        if ($types !== [] && ! in_array('footer', $order, true)) {
            $order[] = 'footer';
        }

        return $order;
    }

    /**
     * Body section types for preview order (saved order, no enrich() filler).
     *
     * @return list<string>
     */
    public static function editorBodySectionTypes(array $stored): array
    {
        $canonical = WebsiteAiLayout::canonicalBodySectionOrder();

        if (! is_array($stored['sections'] ?? null)) {
            return $canonical;
        }

        return array_values(array_filter(
            self::sectionTypesInStoredOrder($stored),
            fn (string $type): bool => in_array($type, $canonical, true),
        ));
    }

    public static function editorShowsHero(array $stored): bool
    {
        return self::hasStoredSection($stored, 'hero');
    }

    public static function editorShowsFooter(array $stored): bool
    {
        return self::hasStoredSection($stored, 'footer');
    }

    public static function hasStoredSection(array $stored, string $type): bool
    {
        foreach ((array) ($stored['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) === strtolower($type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $items
     */
    protected static function editorListMinimum(array $items): int
    {
        $count = 0;

        foreach ($items as $item) {
            if (is_array($item)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  list<string>  $bodySections
     */
    protected static function editsBodySection(array $bodySections, string $type): bool
    {
        return in_array($type, $bodySections, true);
    }
    /**
     * @return list<array{href: string, label: string}>
     */
    public static function defaultNavLinks(): array
    {
        return [
            ['href' => '#home', 'label' => __('Home')],
            ['href' => '#about', 'label' => __('About')],
            ['href' => '#services', 'label' => __('Services')],
            ['href' => '#faq', 'label' => __('FAQ')],
            ['href' => '#contact', 'label' => __('Contact')],
        ];
    }

    /**
     * @return list<array{href: string, label: string}>
     */
    public static function normalizeImageFit(?string $fit): string
    {
        return in_array($fit, ['cover', 'contain'], true) ? $fit : 'cover';
    }

    public static function normalizeImageFocal(?string $focal): string
    {
        return in_array($focal, ['top', 'center', 'bottom'], true) ? $focal : 'center';
    }

    /**
     * Store only the Font Awesome glyph name (e.g. "headset"), not the full class.
     */
    public static function normalizeIconSlug(?string $icon): string
    {
        $icon = strtolower(trim((string) $icon));
        if ($icon === '') {
            return '';
        }

        $styleTokens = ['fa-solid', 'fa-regular', 'fa-brands', 'solid', 'regular', 'brands'];
        $parts = preg_split('/\s+/', $icon) ?: [];
        $glyph = '';

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '' || in_array($part, $styleTokens, true)) {
                continue;
            }

            if (str_starts_with($part, 'fa-')) {
                $name = substr($part, 3);
                if (! in_array($name, ['solid', 'regular', 'brands'], true)) {
                    $glyph = $name;
                }

                continue;
            }

            if ($glyph === '') {
                $glyph = $part;
            }
        }

        if ($glyph !== '') {
            return preg_replace('/[^a-z0-9-]/', '', $glyph) ?? '';
        }

        return preg_replace('/[^a-z0-9-]/', '', $icon) ?? '';
    }

    public static function iconSlugToPickerValue(?string $slug): string
    {
        $slug = self::normalizeIconSlug($slug);

        return $slug !== '' ? 'fa-solid fa-'.$slug : '';
    }

    public static function imageFocalToObjectPosition(?string $focal): string
    {
        return match (self::normalizeImageFocal($focal)) {
            'top' => 'center 22%',
            'bottom' => 'center 78%',
            default => 'center center',
        };
    }

    public static function footerCopyrightTextForForm(array $footer, string $siteName): string
    {
        $text = trim((string) data_get($footer, 'copyright_text', ''));

        if ($text !== '') {
            return $text;
        }

        $siteName = trim($siteName);
        $base = '© '.date('Y').' '.$siteName;
        $legacyNote = trim((string) data_get($footer, 'copyright_note', ''));

        return $legacyNote !== '' ? $base.' · '.$legacyNote : $base;
    }

    /**
     * @return list<array{href: string, label: string}>
     */
    public static function navLinksFromStored(array $stored): array
    {
        $raw = $stored['nav_links'] ?? null;

        if (! is_array($raw) || $raw === []) {
            return self::defaultNavLinks();
        }

        $links = [];

        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }

            $label = trim((string) ($row['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $href = trim((string) ($row['href'] ?? '#'));

            if ($href === '') {
                $href = '#';
            }

            $links[] = ['href' => $href, 'label' => $label];
        }

        return $links !== [] ? $links : self::defaultNavLinks();
    }

    /**
     * @param  list<string>|null  $bodySections  Saved body types (omit to derive from $stored)
     * @return array<string, mixed>
     */
    public static function fromStoredContent(array $stored, string $fallbackSiteName, ?array $bodySections = null): array
    {
        $bodySections ??= self::editorBodySectionTypes($stored);

        $hero = self::section($stored, 'hero');
        $about = self::section($stored, 'about');
        $services = self::section($stored, 'services');
        $highlights = self::section($stored, 'highlights');
        $faq = self::section($stored, 'faq');
        $contact = self::section($stored, 'contact');
        $footer = self::section($stored, 'footer');

        $serviceItemsRaw = (array) data_get($services, 'items', []);
        $highlightItemsRaw = (array) data_get($highlights, 'items', []);
        $faqItemsRaw = (array) data_get($faq, 'items', []);

        return [
            'siteName' => (string) ($stored['site_name'] ?? $fallbackSiteName),
            'siteLogoUrl' => trim((string) ($stored['site_logo_url'] ?? '')),
            'tagline' => (string) ($stored['tagline'] ?? ''),
            'brandPrimary' => (string) ($stored['brand_primary'] ?? '#5b4dff'),
            'navLinks' => self::navLinksFromStored($stored),
            'navCtaText' => trim((string) ($stored['nav_cta_text'] ?? '')) !== ''
                ? trim((string) $stored['nav_cta_text'])
                : trim((string) data_get($hero, 'cta_text', '')),
            'heroHeadline' => self::editorShowsHero($stored) ? (string) data_get($hero, 'headline', '') : '',
            'heroSubheadline' => self::editorShowsHero($stored) ? (string) data_get($hero, 'subheadline', '') : '',
            'heroCtaText' => self::editorShowsHero($stored) ? (string) data_get($hero, 'cta_text', '') : '',
            'heroImageUrl' => self::editorShowsHero($stored)
                ? (string) ($stored['hero_image_url'] ?? data_get($hero, 'image_url', ''))
                : '',
            'heroImageFit' => self::normalizeImageFit((string) ($stored['hero_image_fit'] ?? 'cover')),
            'heroImageFocal' => self::normalizeImageFocal((string) ($stored['hero_image_focal'] ?? 'center')),
            'aboutHeadline' => self::editsBodySection($bodySections, 'about') ? (string) data_get($about, 'headline', '') : '',
            'aboutBody' => self::editsBodySection($bodySections, 'about')
                ? WebsiteSectionContentSchemas::coerceText(data_get($about, 'body', ''))
                : '',
            'aboutImageUrl' => self::editsBodySection($bodySections, 'about') ? (string) data_get($about, 'image_url', '') : '',
            'aboutImageFit' => self::editsBodySection($bodySections, 'about')
                ? self::normalizeImageFit((string) data_get($about, 'image_fit', 'contain'))
                : 'contain',
            'aboutImageFocal' => self::editsBodySection($bodySections, 'about')
                ? self::normalizeImageFocal((string) data_get($about, 'image_focal', 'center'))
                : 'center',
            'servicesHeadline' => self::editsBodySection($bodySections, 'services') ? (string) data_get($services, 'headline', '') : '',
            'serviceItems' => self::editsBodySection($bodySections, 'services')
                ? self::mapItems($serviceItemsRaw, self::editorListMinimum($serviceItemsRaw))
                : [],
            'highlightsHeadline' => self::editsBodySection($bodySections, 'highlights') ? (string) data_get($highlights, 'headline', '') : '',
            'highlightsSubheadline' => self::editsBodySection($bodySections, 'highlights') ? (string) data_get($highlights, 'subheadline', '') : '',
            'highlightItems' => self::editsBodySection($bodySections, 'highlights')
                ? self::mapItems(
                    $highlightItemsRaw,
                    max(WebsiteLandingAssets::HIGHLIGHT_ITEM_TARGET, self::editorListMinimum($highlightItemsRaw)),
                )
                : [],
            'faqHeadline' => self::editsBodySection($bodySections, 'faq') ? (string) data_get($faq, 'headline', '') : '',
            'faqSubheadline' => self::editsBodySection($bodySections, 'faq') ? (string) data_get($faq, 'subheadline', '') : '',
            'faqItems' => self::editsBodySection($bodySections, 'faq')
                ? self::mapFaqItems($faqItemsRaw, self::editorListMinimum($faqItemsRaw))
                : [],
            'contactHeadline' => self::editsBodySection($bodySections, 'contact') ? (string) data_get($contact, 'headline', '') : '',
            'contactBody' => self::editsBodySection($bodySections, 'contact')
                ? WebsiteSectionContentSchemas::coerceText(data_get($contact, 'body', ''))
                : '',
            'contactImageUrl' => self::editsBodySection($bodySections, 'contact') ? (string) data_get($contact, 'image_url', '') : '',
            'contactEmail' => self::editsBodySection($bodySections, 'contact') ? (string) data_get($contact, 'email_placeholder', '') : '',
            'contactPhone' => self::editsBodySection($bodySections, 'contact') ? (string) data_get($contact, 'phone_placeholder', '') : '',
            'footerTagline' => trim((string) data_get($footer, 'tagline', '')) !== ''
                ? trim((string) data_get($footer, 'tagline', ''))
                : trim((string) ($stored['tagline'] ?? '')),
            'footerExploreHeading' => trim((string) data_get($footer, 'explore_heading', '')) !== ''
                ? trim((string) data_get($footer, 'explore_heading', ''))
                : (string) __('Explore'),
            'footerExploreSubheading' => (string) data_get($footer, 'explore_subheading', ''),
            'footerConnectHeading' => trim((string) data_get($footer, 'connect_heading', '')) !== ''
                ? trim((string) data_get($footer, 'connect_heading', ''))
                : (string) __('Connect'),
            'footerFacebookUrl' => (string) data_get($footer, 'facebook_url', ''),
            'footerInstagramUrl' => (string) data_get($footer, 'instagram_url', ''),
            'footerLinkedinUrl' => (string) data_get($footer, 'linkedin_url', ''),
            'footerCopyrightText' => self::footerCopyrightTextForForm(
                $footer,
                (string) ($stored['site_name'] ?? $fallbackSiteName),
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @param  list<string>|null  $editableBodySections
     * @return array<string, mixed>
     */
    public static function toStoredContent(
        array $stored,
        array $form,
        ?array $editableBodySections = null,
        bool $patchHero = true,
    ): array {
        $editableBodySections ??= WebsiteAiLayout::canonicalBodySectionOrder();
        $stored['site_name'] = WebsiteLandingHeaderCopy::shortSiteName(trim((string) ($form['siteName'] ?? '')));
        $siteLogoUrl = trim((string) ($form['siteLogoUrl'] ?? ''));
        if ($siteLogoUrl === '') {
            unset($stored['site_logo_url']);
            $stored['site_logo_declined'] = true;
        } else {
            $stored['site_logo_url'] = $siteLogoUrl;
            unset($stored['site_logo_declined']);
        }
        $stored['tagline'] = trim((string) ($form['tagline'] ?? ''));
        $stored['brand_primary'] = WebsiteLandingAssets::sanitizeHexPublic(
            (string) ($form['brandPrimary'] ?? ''),
            '#5b4dff'
        );

        $navLinks = [];

        foreach ((array) ($form['navLinks'] ?? []) as $link) {
            if (! is_array($link)) {
                continue;
            }

            $label = trim((string) ($link['label'] ?? ''));
            $href = trim((string) ($link['href'] ?? ''));

            if ($label === '') {
                continue;
            }

            $navLinks[] = [
                'href' => $href !== '' ? $href : '#',
                'label' => $label,
            ];
        }

        $stored['nav_links'] = $navLinks !== [] ? $navLinks : self::defaultNavLinks();

        $navCta = WebsiteLandingHeaderCopy::shortNavCta(trim((string) ($form['navCtaText'] ?? '')));
        $stored['nav_cta_text'] = $navCta !== '' ? $navCta : null;

        $heroImageUrl = trim((string) ($form['heroImageUrl'] ?? ''));

        if ($patchHero && self::hasStoredSection($stored, 'hero')) {
            $heroPatch = [
                'type' => 'hero',
                'headline' => trim((string) ($form['heroHeadline'] ?? '')),
                'subheadline' => trim((string) ($form['heroSubheadline'] ?? '')),
                'cta_text' => WebsiteLandingHeaderCopy::shortHeroCta(trim((string) ($form['heroCtaText'] ?? ''))),
            ];

            if ($heroImageUrl !== '') {
                $heroPatch['image_url'] = $heroImageUrl;
            }

            $stored['sections'] = self::patchSection($stored, 'hero', $heroPatch);

            if ($heroImageUrl === '') {
                $stored['sections'] = self::unsetSectionKeys($stored, 'hero', ['image_url']);
                unset($stored['hero_image_url']);
            } else {
                $stored['hero_image_url'] = $heroImageUrl;
            }

            $stored['hero_image_fit'] = self::normalizeImageFit((string) ($form['heroImageFit'] ?? 'cover'));
            $stored['hero_image_focal'] = self::normalizeImageFocal((string) ($form['heroImageFocal'] ?? 'center'));
        }

        $aboutImageUrl = trim((string) ($form['aboutImageUrl'] ?? ''));

        if (self::editsBodySection($editableBodySections, 'about')) {
            $aboutPatch = [
                'type' => 'about',
                'headline' => trim((string) ($form['aboutHeadline'] ?? '')),
                'body' => trim((string) ($form['aboutBody'] ?? '')),
                'image_fit' => self::normalizeImageFit((string) ($form['aboutImageFit'] ?? 'contain')),
                'image_focal' => self::normalizeImageFocal((string) ($form['aboutImageFocal'] ?? 'center')),
            ];

            if ($aboutImageUrl !== '') {
                $aboutPatch['image_url'] = $aboutImageUrl;
            }

            $stored['sections'] = self::patchSection($stored, 'about', $aboutPatch);

            if ($aboutImageUrl === '') {
                $stored['sections'] = self::unsetSectionKeys($stored, 'about', ['image_url', 'image_url_secondary']);
            }
        }

        if (self::editsBodySection($editableBodySections, 'services')) {
            $stored['sections'] = self::patchSection($stored, 'services', [
                'type' => 'services',
                'headline' => trim((string) ($form['servicesHeadline'] ?? '')),
                'items' => self::mergeItemCopy(
                    (array) data_get(self::section($stored, 'services'), 'items', []),
                    (array) ($form['serviceItems'] ?? []),
                ),
            ]);
        }

        if (self::editsBodySection($editableBodySections, 'highlights')) {
            $stored['sections'] = self::patchSection($stored, 'highlights', [
                'type' => 'highlights',
                'headline' => trim((string) ($form['highlightsHeadline'] ?? '')),
                'subheadline' => trim((string) ($form['highlightsSubheadline'] ?? '')),
                'items' => self::mergeItemCopy(
                    (array) data_get(self::section($stored, 'highlights'), 'items', []),
                    (array) ($form['highlightItems'] ?? []),
                ),
            ]);
        }

        if (self::editsBodySection($editableBodySections, 'faq')) {
            $stored['sections'] = self::patchSection($stored, 'faq', [
                'type' => 'faq',
                'headline' => trim((string) ($form['faqHeadline'] ?? '')),
                'subheadline' => trim((string) ($form['faqSubheadline'] ?? '')),
                'items' => self::mergeFaqItems(
                    (array) data_get(self::section($stored, 'faq'), 'items', []),
                    (array) ($form['faqItems'] ?? []),
                ),
            ]);
        }

        $contactImageUrl = trim((string) ($form['contactImageUrl'] ?? ''));

        if (self::editsBodySection($editableBodySections, 'contact')) {
            $contactPatch = [
                'type' => 'contact',
                'headline' => trim((string) ($form['contactHeadline'] ?? '')),
                'body' => trim((string) ($form['contactBody'] ?? '')),
                'email_placeholder' => trim((string) ($form['contactEmail'] ?? '')),
                'phone_placeholder' => trim((string) ($form['contactPhone'] ?? '')),
            ];

            if ($contactImageUrl !== '') {
                $contactPatch['image_url'] = $contactImageUrl;
            }

            $stored['sections'] = self::patchSection($stored, 'contact', $contactPatch);

            if ($contactImageUrl === '') {
                $stored['sections'] = self::unsetSectionKeys($stored, 'contact', ['image_url']);
            }
        }

        $stored['sections'] = self::patchSection($stored, 'footer', [
            'type' => 'footer',
            'tagline' => trim((string) ($form['footerTagline'] ?? '')),
            'explore_heading' => trim((string) ($form['footerExploreHeading'] ?? '')) ?: __('Explore'),
            'explore_subheading' => trim((string) ($form['footerExploreSubheading'] ?? '')),
            'connect_heading' => trim((string) ($form['footerConnectHeading'] ?? '')) ?: __('Connect'),
            'facebook_url' => trim((string) ($form['footerFacebookUrl'] ?? '')),
            'instagram_url' => trim((string) ($form['footerInstagramUrl'] ?? '')),
            'linkedin_url' => trim((string) ($form['footerLinkedinUrl'] ?? '')),
            'copyright_text' => trim((string) ($form['footerCopyrightText'] ?? '')),
        ]);

        return $stored;
    }

    /**
     * @return array<string, string>
     */
    public static function validationRules(): array
    {
        return [
            'siteName' => 'required|string|max:24',
            'siteLogoUrl' => 'nullable|string|max:4096',
            'tagline' => 'nullable|string|max:200',
            'brandPrimary' => 'nullable|string|max:20',
            'navLinks' => 'array',
            'navLinks.*.href' => 'nullable|string|max:120',
            'navLinks.*.label' => 'nullable|string|max:80',
            'navCtaText' => 'nullable|string|max:22',
            'heroHeadline' => 'nullable|string|max:200',
            'heroSubheadline' => 'nullable|string|max:500',
            'heroCtaText' => 'nullable|string|max:40',
            'heroImageUrl' => 'nullable|string|max:4096',
            'heroImageFit' => 'nullable|string|in:cover,contain',
            'heroImageFocal' => 'nullable|string|in:top,center,bottom',
            'aboutImageFit' => 'nullable|string|in:cover,contain',
            'aboutImageFocal' => 'nullable|string|in:top,center,bottom',
            'aboutHeadline' => 'nullable|string|max:200',
            'aboutBody' => 'nullable|string|max:5000',
            'aboutImageUrl' => 'nullable|string|max:4096',
            'servicesHeadline' => 'nullable|string|max:200',
            'serviceItems' => 'array',
            'serviceItems.*.title' => 'nullable|string|max:120',
            'serviceItems.*.description' => 'nullable|string|max:500',
            'serviceItems.*.image_url' => 'nullable|string|max:4096',
            'serviceItems.*.icon' => 'nullable|string|max:40',
            'highlightsHeadline' => 'nullable|string|max:200',
            'highlightsSubheadline' => 'nullable|string|max:300',
            'highlightItems' => 'array',
            'highlightItems.*.title' => 'nullable|string|max:120',
            'highlightItems.*.description' => 'nullable|string|max:500',
            'highlightItems.*.image_url' => 'nullable|string|max:4096',
            'highlightItems.*.icon' => 'nullable|string|max:40',
            'faqHeadline' => 'nullable|string|max:200',
            'faqSubheadline' => 'nullable|string|max:300',
            'faqItems' => 'array',
            'faqItems.*.question' => 'nullable|string|max:300',
            'faqItems.*.answer' => 'nullable|string|max:2000',
            'contactHeadline' => 'nullable|string|max:200',
            'contactImageUrl' => 'nullable|string|max:4096',
            'contactBody' => 'nullable|string|max:2000',
            'contactEmail' => 'nullable|string|max:120',
            'contactPhone' => 'nullable|string|max:40',
            'footerTagline' => 'nullable|string|max:200',
            'footerExploreHeading' => 'nullable|string|max:80',
            'footerExploreSubheading' => 'nullable|string|max:160',
            'footerConnectHeading' => 'nullable|string|max:80',
            'footerFacebookUrl' => 'nullable|string|max:500',
            'footerInstagramUrl' => 'nullable|string|max:500',
            'footerLinkedinUrl' => 'nullable|string|max:500',
            'footerCopyrightText' => 'nullable|string|max:300',
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    protected static function section(array $stored, string $type): array
    {
        foreach ((array) ($stored['sections'] ?? []) as $section) {
            if (is_array($section) && strtolower((string) ($section['type'] ?? '')) === strtolower($type)) {
                return $section;
            }
        }

        return ['type' => $type];
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @param  array<int, array<string, mixed>>  $formItems
     * @return array<int, array<string, mixed>>
     */
    protected static function mergeItemCopy(array $existing, array $formItems): array
    {
        $merged = [];
        $count = max(count($existing), count($formItems));

        for ($i = 0; $i < $count; $i++) {
            $base = is_array($existing[$i] ?? null) ? $existing[$i] : [];
            $form = is_array($formItems[$i] ?? null) ? $formItems[$i] : [];
            $titleForm = trim((string) ($form['title'] ?? ''));
            $descriptionForm = trim((string) ($form['description'] ?? ''));
            $base['title'] = $titleForm !== '' ? $titleForm : trim((string) ($base['title'] ?? $base['name'] ?? ''));
            $base['description'] = $descriptionForm !== ''
                ? $descriptionForm
                : trim((string) ($base['description'] ?? $base['body'] ?? $base['text'] ?? ''));

            $imageUrlForm = trim((string) ($form['image_url'] ?? ''));
            if ($imageUrlForm !== '') {
                $base['image_url'] = $imageUrlForm;
            } elseif (array_key_exists('image_url', $form)) {
                unset($base['image_url']);
            }

            if (array_key_exists('icon', $form)) {
                $iconForm = self::normalizeIconSlug((string) $form['icon']);
                if ($iconForm !== '') {
                    $base['icon'] = $iconForm;
                } else {
                    unset($base['icon']);
                }
            }

            foreach (['image_query', 'image_alt', 'icon'] as $mediaKey) {
                if (array_key_exists($mediaKey, $base) && filled($base[$mediaKey])) {
                    continue;
                }

                if (array_key_exists($mediaKey, $form) && filled($form[$mediaKey])) {
                    $base[$mediaKey] = $form[$mediaKey];
                }
            }

            $merged[] = $base;
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $patch
     * @return array<int, array<string, mixed>>
     */
    /**
     * @param  list<string>  $keys
     * @return array<int, array<string, mixed>>
     */
    protected static function unsetSectionKeys(array $stored, string $type, array $keys): array
    {
        $sections = is_array($stored['sections'] ?? null) ? $stored['sections'] : [];

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) !== strtolower($type)) {
                continue;
            }

            foreach ($keys as $key) {
                unset($section[$key]);
            }

            $sections[$index] = $section;
            break;
        }

        return array_values($sections);
    }

    /**
     * @param  array<string, mixed>  $patch
     * @return array<int, array<string, mixed>>
     */
    protected static function patchSection(array $stored, string $type, array $patch): array
    {
        $sections = is_array($stored['sections'] ?? null) ? $stored['sections'] : [];
        $found = false;

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) === strtolower($type)) {
                $sections[$index] = array_merge($section, $patch);
                $found = true;
                break;
            }
        }

        if (! $found) {
            $sections[] = $patch;
        }

        return array_values($sections);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array{title: string, description: string, image_url: string}>
     */
    protected static function mapItems(array $items, int $minimum): array
    {
        $mapped = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $mapped[] = [
                'title' => trim((string) ($item['title'] ?? $item['name'] ?? '')),
                'description' => trim((string) ($item['description'] ?? $item['body'] ?? $item['text'] ?? '')),
                'image_url' => trim((string) ($item['image_url'] ?? '')),
                'icon' => self::normalizeIconSlug((string) ($item['icon'] ?? '')),
            ];
        }

        while (count($mapped) < $minimum) {
            $mapped[] = ['title' => '', 'description' => '', 'image_url' => '', 'icon' => ''];
        }

        return $mapped;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array{question: string, answer: string}>
     */
    protected static function mapFaqItems(array $items, int $minimum): array
    {
        $mapped = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $mapped[] = [
                'question' => trim((string) ($item['question'] ?? '')),
                'answer' => trim((string) ($item['answer'] ?? '')),
            ];
        }

        while (count($mapped) < $minimum) {
            $mapped[] = ['question' => '', 'answer' => ''];
        }

        return $mapped;
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @param  array<int, array<string, mixed>>  $formItems
     * @return array<int, array<string, mixed>>
     */
    protected static function mergeFaqItems(array $existing, array $formItems): array
    {
        $merged = [];
        $count = max(count($existing), count($formItems));

        for ($i = 0; $i < $count; $i++) {
            $base = is_array($existing[$i] ?? null) ? $existing[$i] : [];
            $form = is_array($formItems[$i] ?? null) ? $formItems[$i] : [];
            $question = trim((string) ($form['question'] ?? ''));
            $answer = trim((string) ($form['answer'] ?? ''));

            $base['question'] = $question !== '' ? $question : trim((string) ($base['question'] ?? ''));
            $base['answer'] = $answer !== '' ? $answer : trim((string) ($base['answer'] ?? ''));

            $merged[] = $base;
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $stored
     * @return array{form: array<string, mixed>, layout: array<string, mixed>, theme: array<string, mixed>}
     */
    public static function aiEditBaselineForPrompt(array $stored, string $siteName): array
    {
        $layout = is_array($stored['layout_config'] ?? null) ? $stored['layout_config'] : [];
        $layoutKeys = array_merge(array_keys(WebsiteAiLayout::allowedVariants()), ['skin']);
        $layoutExport = [];

        foreach ($layoutKeys as $key) {
            if (array_key_exists($key, $layout)) {
                $layoutExport[$key] = $layout[$key];
            }
        }

        return [
            'form' => self::fromStoredContent($stored, $siteName),
            'layout' => $layoutExport,
            'theme' => is_array($stored['theme'] ?? null) ? $stored['theme'] : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     * @param  array<string, mixed>  $decoded
     * @return array{stored: array<string, mixed>, image_actions: array<string, mixed>}
     */
    public static function applyAiEditResponse(
        array $stored,
        array $decoded,
        string $fallbackSiteName,
        string $editInstruction = '',
    ): array {
        $editInstruction = trim($editInstruction);
        $beforeBrand = strtolower((string) ($stored['brand_primary'] ?? ''));

        $baseline = self::fromStoredContent($stored, $fallbackSiteName);
        $form = self::normalizeAiEditForm($decoded, $baseline);

        $bodySections = self::editorBodySectionTypes($stored);
        $stored = self::toStoredContent(
            $stored,
            $form,
            $bodySections,
            self::editorShowsHero($stored),
        );

        $hasDecodedLayout = is_array($decoded['layout'] ?? null) && $decoded['layout'] !== [];
        $hasDecodedTheme = is_array($decoded['theme'] ?? null) && $decoded['theme'] !== [];

        if ($hasDecodedLayout) {
            $layout = is_array($stored['layout_config'] ?? null) ? $stored['layout_config'] : [];
            $stored['layout_config'] = WebsiteAiLayout::patchLayout($layout, $decoded['layout']);
        } elseif (WebsiteAiEditIntent::requestsUiChange($editInstruction)) {
            $layout = is_array($stored['layout_config'] ?? null) ? $stored['layout_config'] : [];
            $patch = WebsiteAiLayout::inferPatchFromEditInstruction($editInstruction);

            if ($patch !== []) {
                $stored['layout_config'] = WebsiteAiLayout::patchLayout($layout, $patch);
            }
        }

        $userPrompt = (string) ($stored['user_prompt'] ?? '');
        $brand = (string) ($stored['brand_primary'] ?? '#5b4dff');
        $afterBrand = strtolower($brand);
        $brandChanged = $afterBrand !== '' && $afterBrand !== $beforeBrand;

        if ($hasDecodedTheme) {
            $stored['theme'] = WebsiteAiTheme::resolve($decoded['theme'], $userPrompt, $brand, $editInstruction);
        } elseif (WebsiteAiEditIntent::requestsUiChange($editInstruction)) {
            $stored['theme'] = WebsiteAiTheme::resolve([], $userPrompt, $brand, $editInstruction);
        } elseif ($brandChanged) {
            $themeInput = is_array($stored['theme'] ?? null) ? $stored['theme'] : [];
            $stored['theme'] = WebsiteAiTheme::resolve($themeInput, $userPrompt, $brand, $editInstruction);
        }

        if ($hasDecodedTheme || $brandChanged
            || (! $hasDecodedTheme && WebsiteAiEditIntent::requestsUiChange($editInstruction))) {
            $stored = WebsiteThemeTokens::refreezeOnContent($stored);
        }

        $imageActions = is_array($decoded['image_actions'] ?? null) ? $decoded['image_actions'] : [];
        $imageActions = WebsiteAiEditIntent::filterImageActions($imageActions, $editInstruction);

        return [
            'stored' => $stored,
            'image_actions' => $imageActions,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{ui_changed: bool, images_changed: bool, copy_changed: bool}
     */
    public static function summarizeAiEditChanges(array $before, array $after): array
    {
        $uiChanged = json_encode($before['layout_config'] ?? []) !== json_encode($after['layout_config'] ?? [])
            || json_encode($before['theme'] ?? []) !== json_encode($after['theme'] ?? [])
            || strtolower((string) ($before['brand_primary'] ?? '')) !== strtolower((string) ($after['brand_primary'] ?? ''));

        $imageBefore = [
            (string) ($before['hero_image_url'] ?? ''),
            self::sectionImageUrlForSummary($before, 'about'),
            self::sectionImageUrlForSummary($before, 'contact'),
        ];
        $imageAfter = [
            (string) ($after['hero_image_url'] ?? ''),
            self::sectionImageUrlForSummary($after, 'about'),
            self::sectionImageUrlForSummary($after, 'contact'),
        ];
        $imagesChanged = $imageBefore !== $imageAfter;

        $copyChanged = self::textFingerprint($before) !== self::textFingerprint($after);

        return [
            'ui_changed' => $uiChanged,
            'images_changed' => $imagesChanged,
            'copy_changed' => $copyChanged,
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    protected static function sectionImageUrlForSummary(array $stored, string $type): string
    {
        foreach ((array) ($stored['sections'] ?? []) as $section) {
            if (! is_array($section) || strtolower((string) ($section['type'] ?? '')) !== $type) {
                continue;
            }

            return trim((string) ($section['image_url'] ?? ''));
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    protected static function textFingerprint(array $stored): string
    {
        $parts = [
            (string) ($stored['site_name'] ?? ''),
            (string) ($stored['tagline'] ?? ''),
        ];

        foreach ((array) ($stored['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }

            foreach (['headline', 'subheadline', 'body', 'cta_text'] as $key) {
                $parts[] = (string) ($section[$key] ?? '');
            }
        }

        return md5(implode('|', $parts));
    }

    /**
     * @param  array<string, mixed>  $decoded
     * @param  array<string, mixed>  $baseline
     * @return array<string, mixed>
     */
    protected static function normalizeAiEditForm(array $decoded, array $baseline): array
    {
        $source = is_array($decoded['form'] ?? null) ? $decoded['form'] : $decoded;
        $form = $baseline;

        $camelKeys = array_keys($baseline);

        foreach ($camelKeys as $key) {
            if (array_key_exists($key, $source)) {
                $form[$key] = $source[$key];
            }
        }

        $snakeMap = [
            'site_name' => 'siteName',
            'site_logo_url' => 'siteLogoUrl',
            'nav_cta_text' => 'navCtaText',
            'nav_links' => 'navLinks',
            'hero_headline' => 'heroHeadline',
            'hero_subheadline' => 'heroSubheadline',
            'hero_cta_text' => 'heroCtaText',
            'hero_image_url' => 'heroImageUrl',
            'about_headline' => 'aboutHeadline',
            'about_body' => 'aboutBody',
            'about_image_url' => 'aboutImageUrl',
            'services_headline' => 'servicesHeadline',
            'service_items' => 'serviceItems',
            'highlights_headline' => 'highlightsHeadline',
            'highlights_subheadline' => 'highlightsSubheadline',
            'highlight_items' => 'highlightItems',
            'faq_headline' => 'faqHeadline',
            'faq_subheadline' => 'faqSubheadline',
            'faq_items' => 'faqItems',
            'contact_headline' => 'contactHeadline',
            'contact_body' => 'contactBody',
            'contact_image_url' => 'contactImageUrl',
            'contact_email' => 'contactEmail',
            'contact_phone' => 'contactPhone',
            'footer_tagline' => 'footerTagline',
            'footer_explore_heading' => 'footerExploreHeading',
            'footer_explore_subheading' => 'footerExploreSubheading',
            'footer_connect_heading' => 'footerConnectHeading',
            'footer_facebook_url' => 'footerFacebookUrl',
            'footer_instagram_url' => 'footerInstagramUrl',
            'footer_linkedin_url' => 'footerLinkedinUrl',
            'footer_copyright_text' => 'footerCopyrightText',
            'brand_primary' => 'brandPrimary',
        ];

        foreach ($snakeMap as $snake => $camel) {
            if (array_key_exists($snake, $source)) {
                $form[$camel] = $source[$snake];
            }
        }

        if (isset($source['navLinks']) && is_array($source['navLinks'])) {
            $form['navLinks'] = self::normalizeNavLinksFromAi($source['navLinks'], $baseline['navLinks'] ?? []);
        } elseif (isset($source['nav_links']) && is_array($source['nav_links'])) {
            $form['navLinks'] = self::normalizeNavLinksFromAi($source['nav_links'], $baseline['navLinks'] ?? []);
        }

        if (isset($form['serviceItems']) && is_array($form['serviceItems'])) {
            $form['serviceItems'] = self::normalizeListItemsFromAi(
                $form['serviceItems'],
                is_array($baseline['serviceItems'] ?? null) ? $baseline['serviceItems'] : [],
            );
        }

        if (isset($form['highlightItems']) && is_array($form['highlightItems'])) {
            $form['highlightItems'] = self::normalizeListItemsFromAi(
                $form['highlightItems'],
                is_array($baseline['highlightItems'] ?? null) ? $baseline['highlightItems'] : [],
            );
        }

        if (isset($form['faqItems']) && is_array($form['faqItems'])) {
            $form['faqItems'] = self::normalizeFaqItemsFromAi(
                $form['faqItems'],
                is_array($baseline['faqItems'] ?? null) ? $baseline['faqItems'] : [],
            );
        }

        $form['siteName'] = WebsiteLandingHeaderCopy::shortSiteName(trim((string) ($form['siteName'] ?? '')));

        return $form;
    }

    /**
     * @param  array<int, mixed>  $links
     * @param  array<int, mixed>  $fallback
     * @return array<int, array{href: string, label: string}>
     */
    protected static function normalizeNavLinksFromAi(array $links, array $fallback): array
    {
        $normalized = [];

        foreach ($links as $link) {
            if (! is_array($link)) {
                continue;
            }

            $label = trim((string) ($link['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $href = trim((string) ($link['href'] ?? '#'));

            $normalized[] = [
                'href' => $href !== '' ? $href : '#',
                'label' => $label,
            ];
        }

        return $normalized !== [] ? $normalized : (is_array($fallback) ? $fallback : self::defaultNavLinks());
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<int, mixed>  $fallback
     * @return array<int, array{title: string, description: string, image_url: string, icon: string}>
     */
    protected static function normalizeListItemsFromAi(array $items, array $fallback): array
    {
        $normalized = [];

        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $base = is_array($fallback[$index] ?? null) ? $fallback[$index] : [
                'title' => '',
                'description' => '',
                'image_url' => '',
                'icon' => '',
            ];

            $normalized[] = [
                'title' => trim((string) ($item['title'] ?? $item['name'] ?? $base['title'] ?? '')),
                'description' => trim((string) ($item['description'] ?? $item['body'] ?? $base['description'] ?? '')),
                'image_url' => trim((string) ($item['image_url'] ?? $base['image_url'] ?? '')),
                'icon' => self::normalizeIconSlug((string) ($item['icon'] ?? $base['icon'] ?? '')),
            ];
        }

        return $normalized !== [] ? $normalized : $fallback;
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<int, mixed>  $fallback
     * @return array<int, array{question: string, answer: string}>
     */
    protected static function normalizeFaqItemsFromAi(array $items, array $fallback): array
    {
        $normalized = [];

        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $base = is_array($fallback[$index] ?? null) ? $fallback[$index] : ['question' => '', 'answer' => ''];

            $normalized[] = [
                'question' => trim((string) ($item['question'] ?? $base['question'] ?? '')),
                'answer' => trim((string) ($item['answer'] ?? $base['answer'] ?? '')),
            ];
        }

        return $normalized !== [] ? $normalized : $fallback;
    }

    /**
     * @param  array<string, mixed>  $stored
     * @param  array<string, mixed>  $actions
     * @return array<string, mixed>
     */
    public static function applyAiImageActions(array $stored, array $actions): array
    {
        if (! empty($actions['regenerate_logo'])) {
            unset($stored['site_logo_url'], $stored['site_logo_declined']);
        }

        if (! empty($actions['regenerate_hero'])) {
            unset($stored['hero_image_url']);
            $stored['sections'] = self::unsetSectionKeys($stored, 'hero', ['image_url']);
        }

        if (! empty($actions['regenerate_about'])) {
            $stored['sections'] = self::unsetSectionKeys($stored, 'about', ['image_url', 'image_url_secondary']);
        }

        if (! empty($actions['regenerate_contact'])) {
            $stored['sections'] = self::unsetSectionKeys($stored, 'contact', ['image_url']);
        }

        if (! empty($actions['fill_service_images']) || ! empty($actions['regenerate_service_images'])) {
            $sections = is_array($stored['sections'] ?? null) ? $stored['sections'] : [];

            foreach ($sections as $index => $section) {
                if (! is_array($section) || strtolower((string) ($section['type'] ?? '')) !== 'services') {
                    continue;
                }

                $items = is_array($section['items'] ?? null) ? $section['items'] : [];

                foreach ($items as $itemIndex => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    unset($item['image_url']);
                    $items[$itemIndex] = $item;
                }

                $section['items'] = $items;
                $sections[$index] = $section;
                break;
            }

            $stored['sections'] = $sections;
        }

        return $stored;
    }

    /**
     * Text-only snapshot for AI revise prompts (no image URLs or layout).
     *
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    public static function snapshotForAiEdit(array $stored): array
    {
        $sections = [];

        foreach ((array) ($stored['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = strtolower((string) ($section['type'] ?? ''));
            if ($type === '') {
                continue;
            }

            $snap = ['type' => $type];

            foreach (['headline', 'subheadline', 'body', 'cta_text'] as $key) {
                $value = trim((string) ($section[$key] ?? ''));

                if ($value !== '') {
                    $snap[$key] = $value;
                }
            }

            if ($type === 'contact') {
                $snap['email_placeholder'] = (string) ($section['email_placeholder'] ?? '');
                $snap['phone_placeholder'] = (string) ($section['phone_placeholder'] ?? '');
            }

            if ($type === 'footer') {
                foreach (['tagline', 'explore_heading', 'connect_heading', 'copyright_text'] as $key) {
                    $value = trim((string) ($section[$key] ?? ''));

                    if ($value !== '') {
                        $snap[$key] = $value;
                    }
                }
            }

            $items = (array) ($section['items'] ?? []);

            if ($items !== []) {
                $snap['items'] = [];

                foreach ($items as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $row = [];

                    foreach (['title', 'description', 'icon', 'question', 'answer'] as $key) {
                        if (! array_key_exists($key, $item)) {
                            continue;
                        }

                        $value = $key === 'icon'
                            ? self::normalizeIconSlug((string) $item[$key])
                            : trim((string) $item[$key]);

                        if ($value !== '') {
                            $row[$key] = $value;
                        }
                    }

                    if ($row !== []) {
                        $snap['items'][] = $row;
                    }
                }
            }

            $sections[] = $snap;
        }

        return [
            'site_name' => (string) ($stored['site_name'] ?? ''),
            'tagline' => (string) ($stored['tagline'] ?? ''),
            'nav_cta_text' => (string) ($stored['nav_cta_text'] ?? ''),
            'nav_links' => is_array($stored['nav_links'] ?? null) ? $stored['nav_links'] : [],
            'sections' => $sections,
        ];
    }

    /**
     * Apply AI text revision; keeps layout, theme, and image URLs from $stored.
     *
     * @param  array<string, mixed>  $stored
     * @param  array<string, mixed>  $revision
     * @return array<string, mixed>
     */
    public static function mergeAiRevision(array $stored, array $revision): array
    {
        foreach (['site_name', 'tagline', 'nav_cta_text'] as $key) {
            if (! array_key_exists($key, $revision)) {
                continue;
            }

            $value = trim((string) $revision[$key]);

            if ($value === '') {
                continue;
            }

            if ($key === 'site_name') {
                $stored[$key] = WebsiteLandingHeaderCopy::shortSiteName($value);
            } else {
                $stored[$key] = $value;
            }
        }

        if (isset($revision['nav_links']) && is_array($revision['nav_links'])) {
            $links = [];

            foreach ($revision['nav_links'] as $link) {
                if (! is_array($link)) {
                    continue;
                }

                $label = trim((string) ($link['label'] ?? ''));

                if ($label === '') {
                    continue;
                }

                $href = trim((string) ($link['href'] ?? '#'));

                $links[] = [
                    'href' => $href !== '' ? $href : '#',
                    'label' => $label,
                ];
            }

            if ($links !== []) {
                $stored['nav_links'] = $links;
            }
        }

        $patchesByType = [];

        foreach ((array) ($revision['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = strtolower((string) ($section['type'] ?? ''));

            if ($type !== '') {
                $patchesByType[$type] = $section;
            }
        }

        if ($patchesByType === []) {
            return $stored;
        }

        $sections = is_array($stored['sections'] ?? null) ? $stored['sections'] : [];

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = strtolower((string) ($section['type'] ?? ''));
            $patch = $patchesByType[$type] ?? null;

            if (! is_array($patch)) {
                continue;
            }

            $sections[$index] = self::mergeSectionAiPatch($section, $patch);
        }

        $stored['sections'] = $sections;

        return $stored;
    }

    /**
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $patch
     * @return array<string, mixed>
     */
    protected static function mergeSectionAiPatch(array $existing, array $patch): array
    {
        foreach (['headline', 'subheadline', 'body', 'cta_text'] as $key) {
            if (array_key_exists($key, $patch)) {
                $existing[$key] = $key === 'body' || $key === 'subheadline'
                    ? WebsiteSectionContentSchemas::coerceText($patch[$key])
                    : trim((string) $patch[$key]);
            }
        }

        $existingType = strtolower((string) ($existing['type'] ?? ''));

        if ($existingType === 'contact') {
            foreach (['email_placeholder', 'phone_placeholder'] as $key) {
                if (array_key_exists($key, $patch)) {
                    $existing[$key] = trim((string) $patch[$key]);
                }
            }
        }

        if ($existingType === 'footer') {
            foreach (['tagline', 'explore_heading', 'connect_heading', 'copyright_text'] as $key) {
                if (array_key_exists($key, $patch)) {
                    $existing[$key] = trim((string) $patch[$key]);
                }
            }
        }

        if (isset($patch['items']) && is_array($patch['items'])) {
            $existingType = strtolower((string) ($existing['type'] ?? ''));

            if ($existingType === 'faq') {
                $existing['items'] = self::mergeFaqItems(
                    (array) ($existing['items'] ?? []),
                    $patch['items'],
                );
            } else {
                $existing['items'] = self::mergeItemCopy(
                    (array) ($existing['items'] ?? []),
                    $patch['items'],
                );
            }
        }

        return $existing;
    }
}
