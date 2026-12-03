<?php

namespace Modules\AppWebsiteBuilder\Support;

class WebsiteFontAwesomeIcons
{
    /**
     * Font Awesome 6 Free solid glyph names shipped in themes/shared (no Pro-only names).
     *
     * @return list<string>
     */
    public static function solidIconSlugs(): array
    {
        static $slugs = null;

        if (is_array($slugs)) {
            return $slugs;
        }

        $path = self::fontawesomeCssPath();
        if ($path === null) {
            $slugs = self::fallbackSlugs();

            return $slugs;
        }

        $css = file_get_contents($path);
        if ($css === false || $css === '') {
            $slugs = self::fallbackSlugs();

            return $slugs;
        }

        if (! preg_match_all('/\.fa-([a-z0-9-]+)::before/', $css, $matches)) {
            $slugs = self::fallbackSlugs();

            return $slugs;
        }

        $unique = array_values(array_unique($matches[1]));
        usort($unique, [self::class, 'sortSlugsWithPreferredFirst']);

        $slugs = $unique;

        return $slugs;
    }

    /**
     * @return list<string>
     */
    public static function solidPickerIcons(): array
    {
        return array_map(
            static fn (string $slug): string => 'fa-solid fa-'.$slug,
            self::solidIconSlugs(),
        );
    }

    public static function isSolidIconAvailable(string $slug): bool
    {
        $slug = WebsiteContentForm::normalizeIconSlug($slug);
        if ($slug === '') {
            return false;
        }

        return in_array($slug, self::solidIconSlugs(), true);
    }

    protected static function fontawesomeCssPath(): ?string
    {
        foreach ([
            public_path('themes/shared/plugins/fontawesome/css/fontawesome.css'),
            base_path('resources/themes/shared/plugins/fontawesome/css/fontawesome.css'),
        ] as $path) {
            if (is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    protected static function fallbackSlugs(): array
    {
        return [
            'headset', 'shield-halved', 'cloud', 'server', 'laptop-code', 'wrench',
            'chart-line', 'users-gear', 'circle-check', 'bolt', 'star', 'users',
            'clock', 'trophy', 'lock', 'phone', 'envelope', 'location-dot', 'globe',
            'briefcase', 'building', 'cart-shopping', 'heart', 'lightbulb', 'rocket',
        ];
    }

    /**
     * @param  list<string>  $preferred
     */
    public static function sortSlugsWithPreferredFirst(string $a, string $b): int
    {
        static $preferred = null;

        if (! is_array($preferred)) {
            $preferred = [
                'circle-check', 'star', 'bolt', 'headset', 'shield-halved', 'cloud', 'server',
                'laptop', 'laptop-code', 'desktop', 'mobile-screen', 'chart-line', 'chart-column',
                'chart-pie', 'users', 'user', 'user-gear', 'users-gear', 'briefcase', 'building',
                'store', 'cart-shopping', 'phone', 'envelope', 'location-dot', 'map-pin', 'globe',
                'clock', 'calendar', 'trophy', 'medal', 'award', 'lock', 'key', 'wrench', 'gear',
                'screwdriver-wrench', 'toolbox', 'heart', 'lightbulb', 'rocket', 'handshake',
                'thumbs-up', 'check', 'check-double', 'list-check', 'truck', 'plane', 'car',
                'house', 'leaf', 'seedling', 'mug-hot', 'utensils', 'camera', 'image', 'video',
                'microphone', 'music', 'wifi', 'database', 'code', 'terminal', 'robot', 'brain',
                'fingerprint', 'eye', 'magnifying-glass', 'bell', 'comment', 'comments', 'message',
            ];
        }

        $aRank = array_search($a, $preferred, true);
        $bRank = array_search($b, $preferred, true);
        $aRank = $aRank === false ? PHP_INT_MAX : $aRank;
        $bRank = $bRank === false ? PHP_INT_MAX : $bRank;

        if ($aRank !== $bRank) {
            return $aRank <=> $bRank;
        }

        return strcmp($a, $b);
    }
}