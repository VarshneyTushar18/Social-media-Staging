<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AppWebsiteBuilder\Models\WebsiteSite;

final class WebsiteMultiPage
{
  public const NAV_MODE_RELATIVE = 'relative';

  public const NAV_MODE_PREVIEW = 'preview';

  public const NAV_MODE_PREVIEW_EMBED = 'preview_embed';

  public const NAV_MODE_PUBLISHED = 'published';

  /**
   * @return list<string>
   */
  public static function optionalPageSlugs(): array
  {
    return [
      WebsiteWizardPagePlan::PAGE_ABOUT,
      WebsiteWizardPagePlan::PAGE_SERVICES,
      WebsiteWizardPagePlan::PAGE_BLOG,
      WebsiteWizardPagePlan::PAGE_CONTACT,
    ];
  }

  public static function usesMultiPage(array $content): bool
  {
    return ($content['multi_page'] ?? false) === true;
  }

  /**
   * @return list<string>
   */
  public static function requestedPages(array $content): array
  {
    $raw = $content['requested_pages'] ?? null;

    return is_array($raw)
      ? WebsiteWizardPagePlan::normalizeSelection($raw)
      : [WebsiteWizardPagePlan::PAGE_HOME];
  }

  /**
   * @return list<string>
   */
  public static function activeSubpageSlugs(array $content): array
  {
    $requested = array_fill_keys(self::requestedPages($content), true);

    return array_values(array_filter(
      self::optionalPageSlugs(),
      fn (string $slug): bool => isset($requested[$slug]),
    ));
  }

  public static function isValidSubpageSlug(?string $slug): bool
  {
    $slug = strtolower(trim((string) $slug));

    return $slug !== ''
      && in_array($slug, self::optionalPageSlugs(), true);
  }

  public static function normalizeCurrentPage(?string $page, array $content): string
  {
    $page = strtolower(trim((string) $page));

    if ($page === '' || $page === 'home' || $page === 'index') {
      return WebsiteWizardPagePlan::PAGE_HOME;
    }

    if (! self::usesMultiPage($content)) {
      return WebsiteWizardPagePlan::PAGE_HOME;
    }

    if (! self::isValidSubpageSlug($page)) {
      return WebsiteWizardPagePlan::PAGE_HOME;
    }

    if (! in_array($page, self::activeSubpageSlugs($content), true)) {
      return WebsiteWizardPagePlan::PAGE_HOME;
    }

    return $page;
  }

  /**
   * @return list<string>
   */
  public static function homeBodySectionOrder(array $content): array
  {
    $canonical = WebsitePageSectionBlueprint::homeBodySections();

    $present = [];
    $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];

    foreach ($sections as $section) {
      if (! is_array($section)) {
        continue;
      }

      $type = strtolower(trim((string) ($section['type'] ?? '')));

      if (in_array($type, $canonical, true)) {
        $present[$type] = true;
      }
    }

    return array_values(array_filter(
      $canonical,
      fn (string $type): bool => isset($present[$type]),
    ));
  }

  /**
   * @return list<string>
   */
  public static function bodySectionOrderForPage(array $content, string $page): array
  {
    if (WebsiteStructuredSections::usesStructureDriven($content)) {
      $orders = is_array($content['page_section_orders'] ?? null) ? $content['page_section_orders'] : [];
      $pageOrder = is_array($orders[$page] ?? null) ? $orders[$page] : [];

      if ($pageOrder !== []) {
        if ($page === WebsiteWizardPagePlan::PAGE_HOME) {
          return array_values(array_filter(
            $pageOrder,
            fn (string $key): bool => $key !== 'hero' && $key !== 'footer',
          ));
        }

        return array_values(array_filter($pageOrder, fn ($key): bool => is_string($key) && $key !== ''));
      }
    }

    if (! self::usesMultiPage($content) || $page === WebsiteWizardPagePlan::PAGE_HOME) {
      if (self::usesMultiPage($content)) {
        return self::homeBodySectionOrder($content);
      }

      if (array_key_exists('body_section_order', $content) && is_array($content['body_section_order'])) {
        return array_values(array_filter(
          $content['body_section_order'],
          fn ($key): bool => is_string($key) && $key !== '',
        ));
      }

      return WebsiteAiLayout::canonicalBodySectionOrder();
    }

    return WebsiteSubpageLayout::sectionOrder($page);
  }

  /**
   * Renderable section slot order for structure-driven sites (supports duplicate generic sections).
   *
   * @return list<string>
   */
  public static function bodySectionSlotOrderForPage(array $content, string $page): array
  {
    if (! WebsiteStructuredSections::usesStructureDriven($content)) {
      return [];
    }

    $slotOrders = is_array($content['page_section_slot_orders'] ?? null)
      ? $content['page_section_slot_orders']
      : [];
    $pageSlots = is_array($slotOrders[$page] ?? null) ? $slotOrders[$page] : [];

    if ($pageSlots === []) {
      return [];
    }

    if ($page === WebsiteWizardPagePlan::PAGE_HOME) {
      return array_values(array_filter(
        $pageSlots,
        fn (string $slot): bool => ! str_contains($slot, ':hero:') && ! str_contains($slot, ':footer:'),
      ));
    }

    return array_values(array_filter($pageSlots, fn ($slot): bool => is_string($slot) && $slot !== ''));
  }

  public static function pageLabel(string $slug): string
  {
    return match ($slug) {
      WebsiteWizardPagePlan::PAGE_HOME => __('Home'),
      WebsiteWizardPagePlan::PAGE_ABOUT => __('About'),
      WebsiteWizardPagePlan::PAGE_SERVICES => __('Services'),
      WebsiteWizardPagePlan::PAGE_BLOG => __('Blog'),
      WebsiteWizardPagePlan::PAGE_CONTACT => __('Contact'),
      default => ucfirst($slug),
    };
  }

  public static function pageHref(
    string $slug,
    string $navMode,
    ?object $site = null,
    ?string $publishBasePath = null,
  ): string {
    if ($slug === WebsiteWizardPagePlan::PAGE_HOME) {
      return match ($navMode) {
        self::NAV_MODE_PREVIEW => self::siteId($site) !== null
          ? route('portal.agents.website.sites.open', ['websiteSite' => self::siteId($site)])
          : 'index.html',
        self::NAV_MODE_PREVIEW_EMBED => self::previewEmbedHref($site, null),
        self::NAV_MODE_PUBLISHED => self::publishedHomeHref($site, $publishBasePath),
        default => 'index.html',
      };
    }

    return match ($navMode) {
      self::NAV_MODE_PREVIEW => self::siteId($site) !== null
        ? route('portal.agents.website.sites.open', ['websiteSite' => self::siteId($site), 'page' => $slug])
        : $slug.'.html',
      self::NAV_MODE_PREVIEW_EMBED => self::previewEmbedHref($site, $slug),
      self::NAV_MODE_PUBLISHED => self::publishedSubpageHref($site, $slug, $publishBasePath),
      default => $slug.'.html',
    };
  }

  protected static function previewEmbedHref(?object $site, ?string $pageSlug): string
  {
    $siteId = self::siteId($site);
    if ($siteId === null) {
      return $pageSlug !== null && $pageSlug !== '' ? $pageSlug.'.html' : 'index.html';
    }

    $url = route('portal.agents.website.sites.preview', ['websiteSite' => $siteId]);
    $pageSlug = strtolower(trim((string) $pageSlug));

    $query = [];
    if ($pageSlug !== '' && $pageSlug !== 'home') {
      $query['page'] = $pageSlug;
    }

    $device = strtolower(trim((string) request()->query('device', '')));
    if (in_array($device, ['laptop', 'tablet', 'mobile'], true)) {
      $query['device'] = $device;
    }

    if ($query === []) {
      return $url;
    }

    return $url.'?'.http_build_query($query);
  }

  protected static function publishedHomeHref(?object $site, ?string $publishBasePath): string
  {
    $subdomain = self::siteSubdomainSlug($site);
    if ($subdomain !== null && $subdomain !== '') {
      return WebsitePublishConfig::publicUrl($subdomain) ?? '/';
    }

    return $publishBasePath !== null && $publishBasePath !== ''
      ? rtrim($publishBasePath, '/').'/'
      : '/';
  }

  protected static function publishedSubpageHref(?object $site, string $slug, ?string $publishBasePath): string
  {
    $subdomain = self::siteSubdomainSlug($site);
    if ($subdomain !== null && $subdomain !== '') {
      $route = WebsitePublishConfig::routeName();

      return route($route, [
        'subdomainSlug' => $subdomain,
        'page' => $slug,
      ]);
    }

    $home = self::publishedHomeHref($site, $publishBasePath);

    return rtrim($home, '/').'/'.$slug;
  }

  /**
   * @return list<array{href: string, label: string}>
   */
  public static function navLinksForContent(
    array $content,
    string $navMode = self::NAV_MODE_RELATIVE,
    ?object $site = null,
    ?string $publishBasePath = null,
  ): array {
    if (! self::usesMultiPage($content)) {
      return WebsiteContentForm::navLinksFromStored($content);
    }

    $links = [[
      'href' => self::pageHref(WebsiteWizardPagePlan::PAGE_HOME, $navMode, $site, $publishBasePath),
      'label' => self::pageLabel(WebsiteWizardPagePlan::PAGE_HOME),
    ]];

    foreach (self::activeSubpageSlugs($content) as $slug) {
      $links[] = [
        'href' => self::pageHref($slug, $navMode, $site, $publishBasePath),
        'label' => self::pageLabel($slug),
      ];
    }

    return $links;
  }

  /**
   * Ensures selected about/services/contact blocks appear on the home scroll (and fixes legacy splits).
   *
   * @param  array<string, mixed>  $content
   * @return array<string, mixed>
   */
  public static function mergeSubpageSectionsOntoHome(array $content): array
  {
    if (! self::usesMultiPage($content)) {
      return $content;
    }

    $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];
    $pages = is_array($content['pages'] ?? null) ? $content['pages'] : [];
    $typesOnHome = [];

    foreach ($sections as $section) {
      if (! is_array($section)) {
        continue;
      }

      $typesOnHome[] = strtolower(trim((string) ($section['type'] ?? '')));
    }

    $map = [
      WebsiteWizardPagePlan::PAGE_ABOUT => 'about',
      WebsiteWizardPagePlan::PAGE_SERVICES => 'services',
      WebsiteWizardPagePlan::PAGE_CONTACT => 'contact',
    ];

    foreach ($map as $pageKey => $sectionType) {
      if (! in_array($pageKey, self::activeSubpageSlugs($content), true)) {
        continue;
      }

      if (in_array($sectionType, $typesOnHome, true)) {
        continue;
      }

      if (isset($pages[$pageKey]) && is_array($pages[$pageKey])) {
        $sections[] = $pages[$pageKey];
      }
    }

    $content['sections'] = array_values($sections);
    $content['body_section_order'] = self::homeBodySectionOrder($content);

    return $content;
  }

  /**
   * @param  array<string, mixed>  $content
   * @return array<string, mixed>
   */
  public static function hydrateSectionVariables(array $content, string $currentPage): array
  {
    $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];
    $pages = is_array($content['pages'] ?? null) ? $content['pages'] : [];

    $pick = static function (string $type) use ($sections, $pages, $currentPage, $content): array {
      if (self::usesMultiPage($content) && $type === $currentPage && isset($pages[$type]) && is_array($pages[$type])) {
        return $pages[$type];
      }

      foreach ($sections as $section) {
        if (! is_array($section)) {
          continue;
        }

        if (strtolower((string) ($section['type'] ?? '')) === $type) {
          return $section;
        }
      }

      if (isset($pages[$type]) && is_array($pages[$type])) {
        return $pages[$type];
      }

      return [];
    };

    return [
      'about' => $pick('about'),
      'services' => $pick('services'),
      'highlights' => $pick('highlights'),
      'faq' => $pick('faq'),
      'contact' => $pick('contact'),
      'blog' => $pick('blog'),
    ];
  }

  /**
   * @param  list<string>  $selected
   * @return array<string, mixed>
   */
  public static function splitContentIntoPages(array $content, array $selected): array
  {
    $selected = WebsiteWizardPagePlan::normalizeSelection($selected);
    $content['requested_pages'] = $selected;
    $content['multi_page'] = true;

    $optionalSelected = array_values(array_filter(
      $selected,
      fn (string $key): bool => $key !== WebsiteWizardPagePlan::PAGE_HOME,
    ));

    $sectionMap = [
      WebsiteWizardPagePlan::PAGE_ABOUT => 'about',
      WebsiteWizardPagePlan::PAGE_SERVICES => 'services',
      WebsiteWizardPagePlan::PAGE_CONTACT => 'contact',
    ];

    $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];
    $pages = [];
    $homeSections = [];

    foreach ($sections as $section) {
      if (! is_array($section)) {
        continue;
      }

      $type = strtolower(trim((string) ($section['type'] ?? '')));

      if ($type === '') {
        continue;
      }

      $movedToPage = null;

      foreach ($sectionMap as $pageKey => $sectionType) {
        if ($type === $sectionType && in_array($pageKey, $optionalSelected, true)) {
          $movedToPage = $pageKey;
          break;
        }
      }

      if ($movedToPage !== null) {
        $pages[$movedToPage] = $section;
        $homeSections[] = $section;

        continue;
      }

      if (in_array($type, ['hero', 'highlights', 'faq', 'footer'], true)) {
        $homeSections[] = $section;
      }
    }

    if (in_array(WebsiteWizardPagePlan::PAGE_BLOG, $optionalSelected, true)) {
      $content['blog_page_requested'] = true;
      $pages[WebsiteWizardPagePlan::PAGE_BLOG] = WebsiteBlogPageContent::buildPage($content);
    } else {
      unset($content['blog_page_requested']);
    }

    $content['pages'] = $pages;
    $content['sections'] = array_values($homeSections);
    $content['body_section_order'] = self::homeBodySectionOrder($content);

    $layoutSections = self::homeBodySectionOrder($content);
    $layoutSections = array_merge(['hero'], $layoutSections);

    if (is_array($content['layout_config'] ?? null)) {
      $content['layout_config']['sections'] = $layoutSections;
    }

    $content['nav_links'] = self::navLinksForContent($content, self::NAV_MODE_RELATIVE);

    return $content;
  }

  /**
   * @return array<string, string>
   */
  public static function exportFilenamesForContent(array $content): array
  {
    if (! self::usesMultiPage($content)) {
      return ['index.html' => WebsiteWizardPagePlan::PAGE_HOME];
    }

    $files = ['index.html' => WebsiteWizardPagePlan::PAGE_HOME];

    foreach (self::activeSubpageSlugs($content) as $slug) {
      $files[$slug.'.html'] = $slug;
    }

    return $files;
  }

  protected static function siteId(?object $site): ?int
  {
    if ($site === null) {
      return null;
    }

    if ($site instanceof WebsiteSite) {
      return (int) $site->id;
    }

    if (isset($site->id)) {
      return (int) $site->id;
    }

    return null;
  }

  protected static function siteSubdomainSlug(?object $site): ?string
  {
    if ($site === null) {
      return null;
    }

    if ($site instanceof WebsiteSite) {
      return filled($site->subdomain_slug) ? (string) $site->subdomain_slug : null;
    }

    if (isset($site->subdomain_slug) && (string) $site->subdomain_slug !== '') {
      return (string) $site->subdomain_slug;
    }

    return null;
  }
}