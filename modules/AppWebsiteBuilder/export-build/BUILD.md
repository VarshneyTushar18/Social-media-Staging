# Landing export CSS (prepare only)

This folder is **not** used by export or published pages yet.

## How `landing-preview.css` is built in this project

- **Source entry:** `resources/themes/app/default/assets/css/landing-preview.css`  
  (imports `theme-base.css`, `@source` → `landing-site.blade.php` and `partials/landing/**/*.blade.php`).
- **Served via:** `theme_vite('app', ['assets/css/landing-preview.css'])` (for example template embed preview).
- **Build command (intended):** from repo root, with theme tooling present:
  - `php artisan theme:build app/default`  
    which runs `npm run build` with env `THEME=app/default`.
  - Output goes under `public/build/themes/app/default/` (see `config/themes.php` → `vite.build_root`).
- **If Vite build is missing:** `theme_vite` falls back to the theme browser shim  
  (`@tailwindcss/browser@4` CDN + inlined `theme-browser.css` / `browser.css`) — see `modules/AdminThemes/Support/helpers.php` (`theme_browser_assets`).

**This checkout:** there is **no root `package.json`**, **no `vite.config`**, **no `node_modules`**, and **no `public/build`**.  
`php artisan theme:build app/default` fails with `ENOENT package.json`.  
Tailwind is only referenced in CSS as `@import "tailwindcss"`; the npm package is not installed anywhere in the repo.

### `package.json` files found

| Path | Has `tailwindcss`? |
|------|-------------------|
| *(repo root)* | **Missing** (expected by `composer.json` / `theme:build`) |
| `resources/themes/shared/plugins/codemirror5/package.json` | No (CodeMirror only) |
| `vendor/.../renderer/package.json` | No (dev dependency) |
| `vendor/prism-php/prism/docs/package.json` | No |

**No `node_modules` directory** exists under the repo root or `resources/themes/`.

## Compiling `landing-export.entry.css` → `landing.css`

**Could not compile here** — nothing installed can resolve `@import "tailwindcss"`.

### Options (pick one; ask before adding deps)

| Option | What you do | Pros | Cons |
|--------|-------------|------|------|
| **A. Restore theme Vite stack** | Add/commit root `package.json` + `vite.config` (as your full project uses), `npm install`, then `php artisan theme:build app/default`. Add `landing-export.entry.css` as a **second Vite input** next to `landing-preview.css`. | Same pipeline as app; one `public/build/...` artifact; no extra CDN. | Needs the missing npm files; larger install. |
| **B. Theme folder only** | `package.json` under `resources/themes/app/default` with `tailwindcss` + `@tailwindcss/vite` or CLI. | Scoped to themes. | Duplicates tooling; Laravel Vite still expects root config today. |
| **C. Export-build only** | `npm install` in `modules/AppWebsiteBuilder/export-build` with `tailwindcss@4` + CLI; run CLI against `landing-export.entry.css`. | Small, isolated. | Third copy of Tailwind; not wired to `theme:build`. |
| **D. Browser CDN (current export)** | Keep `cdn.tailwindcss.com` on export HTML. | No build. | Runtime script; not ideal for offline ZIP. |

### Build command to use **after** option A (recommended)

When root `package.json` and Vite config exist and `npm install` has been run once:

```bash
# Windows PowerShell — build app theme (includes landing-preview.css when configured in Vite)
$env:THEME="app/default"; npm run build
```

or:

```bash
php artisan theme:build app/default
```

To emit **export** CSS, add `modules/AppWebsiteBuilder/export-build/landing-export.entry.css` as a Vite entry (same as `landing-preview.css`), then take the built file from `public/build/themes/app/default/assets/` (exact hashed name from `manifest.json`).

Until that entry exists, there is **no** working one-liner that only compiles `landing.css` in this checkout.

### Size check (after you have `landing.css`)

```powershell
(Get-Item modules\AppWebsiteBuilder\export-build\landing.css).Length
# Optional: [System.IO.Compression.GZipStream] or 7-Zip for gzip bytes
```

## Safelist

Dynamic classes: `landing-export.safelist.css` (`@source inline(...)`). Update when new `lp-*-{variant}` classes are added in PHP.

## Mobile nav

`landing-mobile-nav.js` — not wired in blades until export switch is approved.