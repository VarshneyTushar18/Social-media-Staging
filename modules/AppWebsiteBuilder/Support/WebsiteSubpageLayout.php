<?php

namespace Modules\AppWebsiteBuilder\Support;

final class WebsiteSubpageLayout
{
    /**
     * Secondary page body sections (intro + supporting blocks; contact uses channel cards instead of duplicating the home contact band).
     *
     * @return list<string>
     */
    public static function sectionOrder(string $pageKey): array
    {
        return WebsitePageSectionBlueprint::sectionsForPage($pageKey);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array{
     *   eyebrow: string,
     *   headline: string,
     *   subheadline: string,
     *   image_url: string,
     *   image_alt: string,
     * }
     */
    public static function pageIntro(string $pageKey, array $content, string $siteName): array
    {
        $tagline = trim((string) ($content['tagline'] ?? ''));
        $label = WebsiteMultiPage::pageLabel($pageKey);

        if (WebsiteStructuredSections::usesStructureDriven($content)) {
            return self::structureDrivenPageIntro($pageKey, $content, $siteName, $tagline, $label);
        }

        $primary = self::primarySectionForPage($pageKey, $content);

        $headline = trim((string) data_get($primary, 'headline', ''));
        $body = WebsiteSectionContentSchemas::coerceText(data_get($primary, 'body', data_get($primary, 'subheadline', '')));

        if ($headline === '') {
            $headline = match ($pageKey) {
                WebsiteWizardPagePlan::PAGE_ABOUT => __('About :name', ['name' => $siteName]),
                WebsiteWizardPagePlan::PAGE_SERVICES => __('Services at :name', ['name' => $siteName]),
                WebsiteWizardPagePlan::PAGE_CONTACT => __('Contact :name', ['name' => $siteName]),
                WebsiteWizardPagePlan::PAGE_BLOG => __('Blog — :name', ['name' => $siteName]),
                default => $label,
            };
        }

        $subheadline = $body !== '' ? $body : $tagline;

        if (strlen($subheadline) > 220) {
            $subheadline = mb_substr($subheadline, 0, 217).'…';
        }

        if ($subheadline === '') {
            $subheadline = match ($pageKey) {
                WebsiteWizardPagePlan::PAGE_ABOUT => __('Our story, values, and the team behind your experience.'),
                WebsiteWizardPagePlan::PAGE_SERVICES => __('What we offer and how we help customers every day.'),
                WebsiteWizardPagePlan::PAGE_CONTACT => __('Reach out — we are ready to answer your questions.'),
                WebsiteWizardPagePlan::PAGE_BLOG => __('News, tips, and updates from our team.'),
                default => '',
            };
        }

        $imageUrl = trim((string) data_get($primary, 'image_url', ''));
        if (in_array($pageKey, [WebsiteWizardPagePlan::PAGE_SERVICES, WebsiteWizardPagePlan::PAGE_CONTACT], true)) {
            $imageUrl = '';
        }
        $imageAlt = trim((string) data_get($primary, 'image_alt', $headline));

        $eyebrow = match ($pageKey) {
            WebsiteWizardPagePlan::PAGE_ABOUT => __('Story'),
            default => $label,
        };

        return [
            'eyebrow' => $eyebrow,
            'headline' => $headline,
            'subheadline' => $subheadline,
            'image_url' => $imageUrl,
            'image_alt' => $imageAlt !== '' ? $imageAlt : $siteName,
        ];
    }

    /**
     * Structure-driven subpage intros use plan metadata — not full body copy from the first section.
     *
     * @param  array<string, mixed>  $content
     * @return array{
     *   eyebrow: string,
     *   headline: string,
     *   subheadline: string,
     *   image_url: string,
     *   image_alt: string,
     * }
     */
    protected static function structureDrivenPageIntro(
        string $pageKey,
        array $content,
        string $siteName,
        string $tagline,
        string $label,
    ): array {
        $pageName = $label;
        $pageDescription = '';

        foreach ($content['structure_plan']['pages'] ?? [] as $planPage) {
            if (! is_array($planPage) || (string) ($planPage['slug'] ?? '') !== $pageKey) {
                continue;
            }

            $pageName = trim((string) ($planPage['name'] ?? '')) ?: $label;
            $pageDescription = trim((string) ($planPage['description'] ?? ''));
            break;
        }

        $slotOrders = is_array($content['page_section_slot_orders'][$pageKey] ?? null)
            ? $content['page_section_slot_orders'][$pageKey]
            : [];
        $firstSlot = is_string($slotOrders[0] ?? null) ? $slotOrders[0] : '';

        $firstSection = $firstSlot !== ''
            ? WebsiteStructuredSections::sectionBySlot($content, $pageKey, $firstSlot)
            : [];

        $headline = $pageName;
        $subheadline = $pageDescription !== '' ? $pageDescription : $tagline;

        if ($subheadline === '') {
            $subheadline = match ($pageKey) {
                WebsiteWizardPagePlan::PAGE_ABOUT => __('Our story, values, and the team behind your experience.'),
                WebsiteWizardPagePlan::PAGE_SERVICES => __('What we offer and how we help customers every day.'),
                WebsiteWizardPagePlan::PAGE_CONTACT => __('Reach out — we are ready to answer your questions.'),
                WebsiteWizardPagePlan::PAGE_BLOG => __('News, tips, and updates from our team.'),
                default => '',
            };
        }

        if (strlen($subheadline) > 220) {
            $subheadline = mb_substr($subheadline, 0, 217).'…';
        }

        $imageUrl = trim((string) data_get($firstSection, 'image_url', ''));
        if (in_array($pageKey, [WebsiteWizardPagePlan::PAGE_SERVICES, WebsiteWizardPagePlan::PAGE_CONTACT], true)) {
            $imageUrl = '';
        }

        $imageAlt = trim((string) data_get($firstSection, 'image_alt', $headline));

        $eyebrow = match ($pageKey) {
            WebsiteWizardPagePlan::PAGE_ABOUT => __('Story'),
            default => $label,
        };

        return [
            'eyebrow' => $eyebrow,
            'headline' => $headline,
            'subheadline' => $subheadline,
            'image_url' => $imageUrl,
            'image_alt' => $imageAlt !== '' ? $imageAlt : $siteName,
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function primarySectionForPage(string $pageKey, array $content): array
    {
        $vars = WebsiteMultiPage::hydrateSectionVariables($content, $pageKey);

        return match ($pageKey) {
            WebsiteWizardPagePlan::PAGE_ABOUT => is_array($vars['about'] ?? null) ? $vars['about'] : [],
            WebsiteWizardPagePlan::PAGE_SERVICES => is_array($vars['services'] ?? null) ? $vars['services'] : [],
            WebsiteWizardPagePlan::PAGE_CONTACT => is_array($vars['contact'] ?? null) ? $vars['contact'] : [],
            WebsiteWizardPagePlan::PAGE_BLOG => is_array($vars['blog'] ?? null) ? $vars['blog'] : [],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function shouldRenderSection(string $sectionKey, string $pageKey, array $content): bool
    {
        if (WebsiteStructuredSections::usesStructureDriven($content)) {
            $orders = is_array($content['page_section_orders'] ?? null) ? $content['page_section_orders'] : [];
            $pageOrder = is_array($orders[$pageKey] ?? null) ? $orders[$pageKey] : [];

            return in_array($sectionKey, $pageOrder, true);
        }

        $allowed = WebsitePageSectionBlueprint::sectionsForPage($pageKey);

        if (! in_array($sectionKey, $allowed, true)) {
            return false;
        }

        if ($pageKey === WebsiteWizardPagePlan::PAGE_HOME) {
            return self::homeSectionHasContent($sectionKey, $content);
        }

        if ($sectionKey === 'contact') {
            return false;
        }

        if ($sectionKey === 'single_post') {
            $posts = self::blogPosts($content);

            return count($posts) >= 2;
        }

        return true;
    }

    public static function shouldRenderSlot(string $slot, string $pageKey, array $content): bool
    {
        if (! WebsiteStructuredSections::usesStructureDriven($content)) {
            return true;
        }

        $slotOrders = is_array($content['page_section_slot_orders'] ?? null)
            ? $content['page_section_slot_orders']
            : [];
        $pageSlots = is_array($slotOrders[$pageKey] ?? null) ? $slotOrders[$pageKey] : [];

        return in_array($slot, $pageSlots, true);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected static function homeSectionHasContent(string $sectionKey, array $content): bool
    {
        if ($sectionKey === 'contact') {
            return true;
        }

        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) === $sectionKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{title: string, description: string}>
     */
    public static function valuesItems(array $content, string $siteName): array
    {
        $home = WebsiteMultiPage::hydrateSectionVariables($content, WebsiteWizardPagePlan::PAGE_HOME);
        $highlights = is_array($home['highlights'] ?? null) ? $home['highlights'] : [];
        $items = [];

        foreach ((array) data_get($highlights, 'items', []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = trim((string) ($item['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $items[] = [
                'title' => $title,
                'description' => trim((string) ($item['description'] ?? '')),
            ];

            if (count($items) >= WebsiteLandingAssets::HIGHLIGHT_ITEM_TARGET) {
                break;
            }
        }

        $fallbackPack = self::defaultValuesItems($siteName);

        if ($items !== []) {
            while (count($items) < WebsiteLandingAssets::HIGHLIGHT_ITEM_TARGET) {
                $items[] = $fallbackPack[count($items)] ?? $fallbackPack[0];
            }

            return array_slice($items, 0, WebsiteLandingAssets::HIGHLIGHT_ITEM_TARGET);
        }

        return $fallbackPack;
    }

    /**
     * @return list<array{title: string, description: string}>
     */
    public static function defaultValuesItems(string $siteName): array
    {
        return [
            ['title' => __('Trusted expertise'), 'description' => __('Reliable work tailored to :name customers.', ['name' => $siteName])],
            ['title' => __('Clear communication'), 'description' => __('We keep you informed from the first hello to delivery.')],
            ['title' => __('Lasting quality'), 'description' => __('Built around your goals, not one-size-fits-all shortcuts.')],
            ['title' => __('Quality you can trust'), 'description' => __('Standards and care that show in every interaction.')],
            ['title' => __('Built for convenience'), 'description' => __('Simple paths to buy, book, or get support when it suits you.')],
            ['title' => __('Customer first'), 'description' => __('Decisions guided by what helps our community most.')],
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{title: string, description: string}>
     */
    public static function processSteps(array $content): array
    {
        $vars = WebsiteMultiPage::hydrateSectionVariables($content, WebsiteWizardPagePlan::PAGE_SERVICES);
        $services = is_array($vars['services'] ?? null) ? $vars['services'] : [];
        $steps = [];

        foreach ((array) data_get($services, 'items', []) as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = trim((string) ($item['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $steps[] = [
                'title' => $title,
                'description' => trim((string) ($item['description'] ?? '')),
            ];

            if (count($steps) >= 4) {
                break;
            }
        }

        if ($steps !== []) {
            return $steps;
        }

        return [
            ['title' => __('Consult'), 'description' => __('Tell us what you need and we align on goals.')],
            ['title' => __('Plan'), 'description' => __('We outline scope, timing, and the right approach.')],
            ['title' => __('Deliver'), 'description' => __('You get polished results with ongoing support.')],
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array{email: string, phone: string, body: string}
     */
    public static function contactDetails(array $content): array
    {
        $vars = WebsiteMultiPage::hydrateSectionVariables($content, WebsiteWizardPagePlan::PAGE_CONTACT);
        $contact = is_array($vars['contact'] ?? null) ? $vars['contact'] : [];

        $email = trim((string) data_get($contact, 'email_placeholder', data_get($contact, 'email', '')));
        $phone = trim((string) data_get($contact, 'phone_placeholder', data_get($contact, 'phone', '')));

        return [
            'email' => $email,
            'phone' => $phone,
            'body' => WebsiteSectionContentSchemas::coerceText(data_get($contact, 'body', '')),
            'headline' => trim((string) data_get($contact, 'headline', '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{title: string, excerpt: string, body: string, date: string, category: string}>
     */
    public static function blogPosts(array $content): array
    {
        $vars = WebsiteMultiPage::hydrateSectionVariables($content, WebsiteWizardPagePlan::PAGE_BLOG);
        $blog = is_array($vars['blog'] ?? null) ? $vars['blog'] : [];
        $posts = WebsiteBlogPageContent::postsFromPage($blog);

        if ($posts !== []) {
            return $posts;
        }

        $siteName = WebsiteLandingHeaderCopy::shortSiteName(
            trim((string) ($content['site_name'] ?? __('Your business')))
        );

        return WebsiteBlogPageContent::postsForSite(
            $siteName,
            trim((string) ($content['site_type'] ?? $siteName)),
            trim((string) ($content['user_prompt'] ?? '')),
        );
    }
}