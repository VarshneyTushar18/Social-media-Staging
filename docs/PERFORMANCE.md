# Performance guide (Digierp / Stackposts)

## Application

- Theme fonts: only the **active** Bunny font family is loaded (`theme_bunny_font_href()`), not every admin preview family.
- Vite bundles: **Highcharts** and **image editor** load only on routes that need them (`theme_vite_entry_points()`). Chart pages still work elsewhere via the shared chart component’s lazy script loader.
- Plugin CSS (Font Awesome, flags) can load asynchronously (`PERFORMANCE_ASYNC_PLUGIN_CSS=true` in `.env`).
- `SetPerformanceHeaders` middleware enables DNS prefetch hints on HTML responses.

## Production deploy (digierp)

```bash
cd /home/digierp.tech2globe.tech/app
git fetch origin && git reset --hard origin/main
npm ci --no-fund --no-audit
THEME=app/default npm run build
THEME=guest/default npm run build
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache   # omit if guest auth pages error after theme head changes; use view:clear only
pm2 restart digierp-queue
```

## Server (recommended)

- PHP OPcache enabled for FPM.
- Nginx: `gzip` / `brotli` for text assets; long `expires` for `public/build/` and `public/themes/`.
- HTTP/2 or HTTP/3 in front of TLS.

## Measuring

- SEO agent → **PageSpeed Insights** (uses Google API key from Admin → AI Settings).
- Chrome DevTools → Lighthouse on `/portal/dashboard` while logged in.