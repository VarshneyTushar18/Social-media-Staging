# DigiERP — Product facts (codebase audit)

**Document purpose:** Factual reference for marketing, sales, and support.  
**Source:** Repository audit (`Social-media-Staging`), December 2025.  
**Rule:** Only capabilities evidenced in code are listed as live. Gaps are labeled **Coming soon** or **Partial**.

---

## 1. Product

| Field | Fact |
|--------|------|
| **Product name** | **DigiERP** (`APP_NAME` / `SITE_TITLE` in `.env`; installer writes these). |
| **Codebase lineage** | Laravel Livewire app; plan seeder and some copy still reference **“StackPosts”** (e.g. `StackPostsPlanSeeder`, plan descriptions). |
| **One-line description** | Multi-agent workspace for agencies and operators to run **social publishing**, **SEO**, **websites**, and **email marketing** (preview) from one portal—with AI-assisted content, credits, teams, and plan limits. |
| **Who it is for** | **Agencies** (`signup_account_type = agency`) and **individual** accounts (`individual`) via registration (`SignupAccountType`). Agency workspace features (multi-project, `agency_workspace` plan flag) target agencies and high-volume operators. There is no separate “freelancer” or “brand” signup type in code—use **individual** for solo creators/brands. |

---

## 2. Modules (requested areas)

Status key: **Live** = routed UI + backend in repo; **Partial** = UI or flows exist but incomplete or plan-gated; **Coming soon** = preview/placeholder or not wired.

### Social Media — **Live** (plan-limited)

- **Agent:** `AgentCatalog` key `social`, availability **live** (`modules/AppAgencyOnboarding/Support/AgentCatalog.php`).
- **Social overview:** `portal.agents.social.overview` (`AppSocial`).
- **Channels:** Connect accounts per network (`portal.channels`, `AppChannels` + channel modules); permissions `channel.view` / `channel.manage` on teams.
- **Publishing:** Calendar, drafts, queue, approvals, campaigns, labels (`AppPublishing` routes under `portal/publishing/*`).
- **Composer / post types:** Facebook feed, reels, stories; Instagram/TikTok/X/LinkedIn publishers registered in channel modules (see §4).
- **Supporting (social stack):** Captions, files/media library, image editor, bulk posts (plan), RSS schedules (plan), groups (plan), AI publishing runs (plan), automation API/webhooks (plan), URL shorteners (plan), watermark (plan).
- **Not evidenced:** In-app **comment/reply** management (catalog copy mentions replies; no publishing module support found).

### SEO — **Live** (plan-limited)

- **Agent:** key `seo`, availability **live**.
- **Routes:** Overview, dashboard, PageSpeed insights, SEO sites list/detail (`modules/AppSEO/Routes/web.php`).
- **Dashboard:** URL audits via `WebsiteAuditRunner` / stored runs; ties to website audit infrastructure and credits (`SeoAiBilling`, `SeoPlanLimits`).
- **SEO sites:** CRUD-style site records, link audit runs (migrations present).
- **Partial:** `SeoKeywords` Livewire exists but **no route** registered—keyword/ranking UI **Coming soon**.
- **Plan limits (seed defaults):** e.g. `seo_ai_runs_per_month`, `seo_audits_per_month`, `seo_sites_max` per tier (`StackPostsPlanSeeder`).

### Website Builder — **Live** (plan-limited)

- **Agent:** key `website`, availability **live**.
- **Features (routed):** Agent overview/dashboard, create site wizard, site preview/open pages, publish wizard, template gallery, custom domains, technical/marketing audit + PDF download (`modules/AppWebsiteBuilder/Routes/web.php`).
- **AI:** Site generation and related actions registered as credit actions (e.g. `website_builder_ai_generate` in `AppWebsiteBuilderServiceProvider`); uses platform AI config + credits.
- **Published sites:** Public routes via `publish.php` / custom domain middleware.

### Email Marketing — **Partial / Coming soon**

- **Agent:** key `email`, availability **`preview`** in `AgentCatalog` (sidebar under “Coming soon”).
- **Routes exist:** Overview, dashboard, audiences (`modules/AppEmailMarketing/Routes/web.php`).
- **Dashboard:** Creating a campaign shows flash: *“Sending, templates, and automations will connect here in an upcoming release.”* Metrics hardcoded to `0`. Treat **send, templates, automations, and real analytics as Coming soon**.

### Analytics — **Coming soon** (as a product module)

- **No `analytics` agent** in `AgentCatalog` and no dedicated analytics routes module.
- **Live reporting fragments:** Publishing dashboard “insights” widget (`AppPublishing` user summary), admin payment/AI usage reports, user activity logs—not a unified **Analytics** agent as shown on the marketing mock nav.
- **Do not claim** a standalone Analytics agent or cross-channel analytics suite unless built.

### Dashboard — **Live**

- **Marketing home:** `GuestMarketingController` + guest theme (`route('home')` when `auth_landing_page_status` enabled).
- **Portal:** `portal/dashboard` (workspace HQ), per-agent dashboards (social overview, SEO/website/email dashboards), configurable dashboard widgets (`register_user_dashboard_item`).
- **Admin:** Admin dashboard module for operators with `canAccessAdmin()` (super admin or assigned admin role).

---

## 3. AI agents vs AI providers

### Product “agents” (workspace tools)

These are **product modules**, not separate LLM products. Availability from `AgentCatalog::all()`:

| Agent name | Key | Catalog status | Stated purpose (in-app catalog) |
|------------|-----|----------------|-----------------------------------|
| Social Media | `social` | Live | Plans, schedules posts (do **not** claim comment replies—see §2). |
| SEO | `seo` | Live | Audits, site tooling (do **not** claim rank tracking until `SeoKeywords` ships). |
| Website Builder | `website` | Live | Pages, publish, domains. |
| Email Marketing | `email` | Preview | Campaign UI only; sending **Coming soon**. |

### AI execution (platform-wide)

Configured in **Admin → AI** (`AdminAI`, `AiOptionCatalog`, `AiConfig` Livewire). The **operator** chooses providers per task; defaults in code include:

- **Text / content / chat / code:** OpenAI, Anthropic, Gemini, Groq, Ollama, xAI, OpenRouter (selectable).
- **Images:** OpenAI, Gemini, xAI.
- **Video:** OpenAI, Gemini.
- **Voice:** OpenAI, ElevenLabs, Gemini.

DigiERP does **not** ship a fixed single vendor: features call configured models (`laravel/ai` + app services). Usage is metered via credits (`AppCredits`, `AiUsageMetering`, plan `credits_usage` limits).

**Feature-specific AI (examples):** AI content/templates (`AppAIContent`, `AppAITemplate`), AI publishing (`AppAiPublishing`), AI studio tools (`AppAIStudio`, repurpose, campaign wizard, etc.)—enabled per **plan permissions**, not per agent brand name.

---

## 4. Integrations (social / publishing)

Admin must configure each network’s **app credentials** (integration settings). Users connect **accounts** (OAuth/manual per module). Publishing requires plan flags (e.g. starter seed enables **Facebook Pages** + **Instagram profiles** only; higher tiers enable more).

| Platform | Capability key | Publishing | Schedule / queue | Native in-app analytics |
|----------|----------------|------------|------------------|-------------------------|
| Facebook Pages | `facebook_page` | **Live** (feed, reels, stories) | **Live** (publishing calendar/queue) | **Not evidenced** (no dedicated FB insights UI) |
| Instagram (official API) | `instagram_profile` | **Live** | **Live** | **Not evidenced** |
| Instagram (unofficial) | `instagram_unofficial_profile` | Module registered | Same stack if enabled | **Not evidenced** |
| LinkedIn Page | `linkedin_page` | **Live** (publisher registered) | **Live** | **Not evidenced** |
| LinkedIn Profile | `linkedin_profile` | **Live** | **Live** | **Not evidenced** |
| TikTok | `tiktok_profile` | **Live** (media rules enforced) | **Live** | **Not evidenced** |
| X (Twitter) | `x_profile` | **Live** | **Live** | **Not evidenced** |

**Auth-only (login):** Google, Facebook, X OAuth for **user login** (`routes/web.php` `auth/login/{provider}`)—not channel posting.

**Other integrations (non-social):** Payment gateways (Stripe, PayPal, Razorpay, etc.), S3/Wasabi/Contabo storage, Google Drive (plan), domain registrars, mail server settings, reCAPTCHA, affiliate—see respective `Payment*` and admin modules.

---

## 5. Agency and team features

| Area | Status | Facts |
|------|--------|--------|
| **Agency projects** | **Live** | `agency_projects`, switch/create/update/delete (`AppAgencyOnboarding` routes), active project on user; agents scoped per project. |
| **Agencies directory** | **Live** | `agencies` table; admin agency management (`AdminUser`). |
| **Onboarding** | **Live** | Plan pick, project setup, agent selection (`portal/onboarding/*`). |
| **Teams** | **Live** | Teams, members, permissions (`AppTeams`); plan limits `max_owned_teams`, `max_team_members`. |
| **Roles & permissions** | **Live** | **Super admin:** `is_super_admin`, username `admin`, or role slug `super-admin` → full admin (`User::isSuperAdmin()`). **Admin roles:** `AdminRole` + `AdminPermissionCatalog` route permissions. **Team roles:** module permissions (e.g. `post.approve`, `channel.manage`) via `TeamPermissionRegistry`. |
| **Approvals** | **Live** | Post approval queue: `portal.publishing.approvals`, calendar status `waiting_approve`, team **Approvals** tab (`post.approve`). |
| **Super admin** | **Live** | Full admin routes; agency destroy and other actions gated with `isSuperAdmin()` in multiple modules. |

**Plan gate:** `agency_workspace` permission on **Agency** tier (seed); not on Starter/Growth defaults.

---

## 6. Pricing

**Source of truth in code:** `database/seeders/StackPostsPlanSeeder.php` (also run from main DB migration). **Production DB may differ** if edited in Admin → Plans.

| Plan slug | Price (seed) | Billing type | Trial days (seed) | Notes |
|-----------|--------------|--------------|-------------------|--------|
| `free` | $0 | Monthly type | 0 | `default_signup_plan`, `free_plan` |
| `starter-monthly` | $19 | Monthly | 7 | |
| `growth-monthly` | $39 | Monthly | 10 | Featured in seed |
| `agency-monthly` | $79 | Monthly | 14 | `agency_workspace` |
| `starter-yearly` | $190 | Yearly | 14 | |
| `growth-yearly` | $390 | Yearly | 21 | |
| `agency-yearly` | $790 | Yearly | 30 | |
| `starter-lifetime` | $149 | Lifetime | 30 | |
| `growth-lifetime` | $299 | Lifetime | 45 | |
| `agency-lifetime` | $599 | Lifetime | 60 | Installer default admin plan slug: `agency-lifetime` (`installer.php`) |

**Limits (examples from seed, vary by plan):** `max_channels`, `max_posts_per_month`, `credits_usage_limit`, `max_storage_size_mb`, `max_owned_teams`, `max_team_members`, agent flags `agent_social|seo|website|email`, SEO caps—see seeder methods `starterPermissions()`, `growthPermissions()`, `agencyPermissions()`, `freePermissions()`.

**Free trial:** Implemented as `trial_day` on plans (not a separate code path audited here). **Free plan** has no trial days in seed.

**Checkout:** `AppPayments` + enabled payment modules; manual transfer gateway included.

---

## 7. Real numbers for marketing

| Claim on guest home | Source | Verdict |
|---------------------|--------|---------|
| “50K+ Active users” | Static text in `home.blade.php` | **Placeholder** — not computed from DB |
| “99.9% Uptime” | Static text in `home.blade.php` | **Placeholder** |
| “4.9★ User rating” | Static text in `home.blade.php` | **Placeholder** |

**Do not use** these publicly without real metrics. User/blog/FAQ counts on marketing pages come from live DB queries where implemented (`GuestMarketingController`).

---

## 8. Brand

| Item | Location / fact |
|------|------------------|
| **Default logos** | `public/img/logo-brand-dark.png`, `public/img/logo-brand-light.png`; theme copies under `resources/themes/guest/default/assets/img/` and `resources/themes/app/default/assets/img/`. |
| **Configurable logos** | Admin options `website_logo_brand_dark`, `website_logo_brand_light` (see `marketing.blade.php`). |
| **Colors (marketing)** | Dark shell `#070814`; gradients purple/indigo/cyan on home (Tailwind + CSS variables `--theme-*`). |
| **Fonts** | Guest marketing uses `var(--theme-font-sans)`; guest `theme.json` lists **Inter**, **Plus Jakarta Sans**; Google Fonts Inter loaded in guest `app` layout. |
| **Tagline** | `.env` `SITE_DESCRIPTION` may be empty; hero copy: “One platform. Multiple AI agents. Automate everything.” (guest `home.blade.php`). |

---

## 9. Pages and links

| Page | Route name | Path |
|------|------------|------|
| Home | `home` | `/` (marketing if `auth_landing_page_status`; else redirect to login/dashboard) |
| Login | Fortify `login` | `/login` |
| Register | Fortify `register` | `/register` |
| Pricing | `guest.pricing` | `/pricing` |
| FAQs | `guest.faqs` | `/faqs` |
| Blog index | `guest.blogs` | `/blogs` |
| Blog post | `guest.blog-show` | `/blogs/{slug}` |
| Contact | `guest.contact` | `/contact` |
| Privacy | `guest.privacy-policy` | `/privacy-policy` |
| Terms | `guest.terms-of-use` | `/terms-of-use` |
| Delete data | `guest.delete-data` | `/delete-data` |
| Social pages | `guest.social-pages` | `/social-pages` |
| Portal dashboard | `portal.dashboard` | `/portal/dashboard` |

**FAQ list:** Managed in **Admin → FAQs** (`AdminFaqs`, `faqs` table). Fresh installs have **no seed FAQs** in migrations; public page shows only **published** FAQ records created in admin.

---

## 10. FAQ answers & claims to avoid

### Safe themes (aligned with code)

- Multi-agent workspace: Social, SEO, Website Builder live; Email preview.
- Schedule and approve social posts across connected networks (where plan + integration configured).
- AI-assisted drafting when admin AI keys and plan credits allow.
- Agency projects, teams, role-based admin, post approvals on teams.
- Plans with trials on paid tiers; free tier exists.

### Do **not** claim (unless implemented and verified)

| Claim | Why |
|--------|-----|
| Dedicated **Analytics** agent or product-wide analytics dashboard | Not in `AgentCatalog`; only fragments/widgets. |
| **Email** sending, automations, real subscriber counts | Preview agent; UI states upcoming release. |
| **SEO rank tracking** as shipped product | `SeoKeywords` not routed. |
| **Social comment/reply** management | Not found in publishing code; catalog wording is aspirational. |
| **50K users / 99.9% uptime / 4.9★** on homepage | Hard-coded marketing placeholders. |
| Fixed AI vendor (“Powered by OpenAI only”) | Multi-provider, admin-configured. |
| All social networks on lowest plan | Seed starter enables FB + IG channel flags; others plan-gated. |
| “Freelancer” or “brand” as official account types | Only `individual` and `agency`. |

### Operational disclaimers

- Channel posting requires **valid third-party API credentials** and user connection; failures are environment-dependent.
- **Demo mode** (`APP_DEMO`) restricts writes (`PreventDemoModeWriteOperations`).
- Legal pages and blog content may be seeded/updated by migration `2026_10_19_164000_seed_public_legal_page_content`—wording is CMS/admin-editable.

---

## Appendix: Related modules (not in the six headlines)

Live in codebase but not separate “agents”: **AppCredits**, **AppAffiliate**, **AppSupport** (tickets), **AppBilling**, **AppAutomation**, **AppIntegrations**, **AdminBlogs**, **AdminMarketplace**, **AppAI*** tooling suite, payment modules, etc. Enablement is **plan- and permission-driven**.

---

*Regenerate this document after major releases by re-auditing `AgentCatalog`, `StackPostsPlanSeeder`, channel `register_channel_module` calls, and route files.*