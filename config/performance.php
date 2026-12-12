<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Front-end performance defaults
    |--------------------------------------------------------------------------
    |
    | Tuning lives in ThemePerformance (fonts, conditional Vite entries).
    | Production deploy checklist:
    | - npm run build (THEME=app/default and guest/default)
    | - php artisan config:cache && php artisan route:cache && php artisan view:cache
    | - php artisan optimize
    | - Ensure OPcache enabled on PHP-FPM
    | - Nginx: gzip/brotli for static assets; long cache headers for /build/
    |
    */

    'async_plugin_stylesheets' => env('PERFORMANCE_ASYNC_PLUGIN_CSS', true),

];