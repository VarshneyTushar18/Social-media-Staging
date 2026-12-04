<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Design v2 for new AI-generated sites
    |--------------------------------------------------------------------------
    |
    | When true, new structure-driven shell payloads get design_version = 2.
    | Existing sites with design_version already stored are not affected.
    |
    */
    'design_v2' => filter_var(env('WEBSITE_BUILDER_DESIGN_V2', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Design v2 phase 3 (layout extras, motion, logo color)
    |--------------------------------------------------------------------------
    |
    | When true, new v2 sites get design_phase = 3 and phase-3 layout/motion/logo.
    | Sites that already store design_phase are unchanged if this is turned off.
    |
    */
    'design_v2_phase3' => filter_var(env('WEBSITE_BUILDER_PHASE_3', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Design v2 phase 4 (team safety, language, perf, SEO head)
    |--------------------------------------------------------------------------
    |
    | When true, new v2 sites get design_phase4 = true. Phase 3 marker is unchanged.
    | Sites that already store design_phase4 are unchanged if this is turned off.
    |
    */
    'design_v2_phase4' => filter_var(env('WEBSITE_BUILDER_PHASE_4', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Design v2 phase 5 (English-only mode, favicon, export prep)
    |--------------------------------------------------------------------------
    |
    | When true, new v2 sites get design_phase5 = true. Phase 3 and 4 markers
    | are unchanged. Sites that already store design_phase5 are unchanged if
    | this is turned off.
    |
    */
    'design_v2_phase5' => filter_var(env('WEBSITE_BUILDER_PHASE_5', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Design diversity (AI design_intent, compositions, AI-first layout)
    |--------------------------------------------------------------------------
    |
    | When true, new v2 sites get design_diversity = true, expanded shell JSON,
    | stored design_intent / compositions / design_fingerprint, and layout
    | resolution that prefers valid AI values over prompt-inferred hashes.
    |
    */
    'design_diversity' => filter_var(env('WEBSITE_BUILDER_DESIGN_DIVERSITY', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Generation observability (structured timing logs)
    |--------------------------------------------------------------------------
    */
    'generation_observability' => filter_var(env('WEBSITE_BUILDER_GENERATION_OBSERVABILITY', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Allowed content languages for new phase 5 sites
    |--------------------------------------------------------------------------
    |
    | Comma-separated ISO 639-1 codes (for example "en" or "en,es,fr"). Default
    | "en" means all visible copy is generated in English regardless of brief.
    |
    */
    'content_languages' => env('WEBSITE_BUILDER_CONTENT_LANGUAGES', 'en'),

    /*
    |--------------------------------------------------------------------------
    | Self-host v2 font pairs (optional)
    |--------------------------------------------------------------------------
    |
    | When true, v2-fonts loads CSS from public/fonts/website-builder/{pair}.css
    | instead of Google Fonts. You must add the files (not shipped by this module):
    |
    |   public/fonts/website-builder/inter.css
    |   public/fonts/website-builder/editorial.css
    |   public/fonts/website-builder/friendly.css
    |   public/fonts/website-builder/tech.css
    |   public/fonts/website-builder/elegant.css
    |   public/fonts/website-builder/bold.css
    |
    | Each CSS file should @font-face woff2 files in the same folder (Inter,
    | Playfair Display, Source Sans 3, Poppins, Nunito Sans, Space Grotesk,
    | DM Serif Display, DM Sans, Manrope per WebsiteFontPairs catalog).
    |
    */
    'fonts_self_host' => filter_var(env('WEBSITE_BUILDER_FONTS_SELF_HOST', false), FILTER_VALIDATE_BOOLEAN),

];