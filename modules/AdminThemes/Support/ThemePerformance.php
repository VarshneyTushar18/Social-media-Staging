<?php

namespace Modules\AdminThemes\Support;

use Illuminate\Http\Request;

/**
 * Central place for front-end performance decisions (fonts, bundles, caching).
 */
class ThemePerformance
{
    public function bunnyFontHref(Theme $theme): ?string
    {
        $slug = (string) app(ThemeSettings::class)->get($theme, 'font_family', 'inter');

        if ($slug === 'system') {
            return null;
        }

        return 'https://fonts.bunny.net/css?family='.rawurlencode($slug).':400,500,600,700,800&display=swap';
    }

    /**
     * @return list<string>
     */
    public function viteEntryPoints(?string $area = null): array
    {
        $entries = ['assets/js/app.js'];

        if ($this->shouldLoadHighcharts()) {
            $entries[] = 'resources/themes/shared/js/highcharts.js';
        }

        if ($this->shouldLoadImageEditor()) {
            $entries[] = 'resources/themes/shared/js/image-editor.js';
        }

        return $entries;
    }

    public function shouldLoadHighcharts(): bool
    {
        $request = $this->request();

        if ($request === null) {
            return false;
        }

        if (str_starts_with(trim($request->path(), '/'), 'admin')) {
            return true;
        }

        return $request->routeIs(
            'portal.publishing.*',
            'portal.activity',
        );
    }

    public function shouldLoadImageEditor(): bool
    {
        $request = $this->request();

        if ($request === null) {
            return false;
        }

        return $request->routeIs(
            'portal.files.*',
            'portal.files',
            'admin-files.*',
        );
    }

    protected function request(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = request();

        return $request instanceof Request ? $request : null;
    }
}