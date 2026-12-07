<?php

namespace Modules\AppWebsiteBuilder\Support;

final class WebsiteDesignDiversityPrompt
{
    public static function shellAddendum(): string
    {
        $layoutKeys = collect(WebsiteDesignIntent::compositionSectionKeys())
            ->map(function (string $key) {
                $allowed = WebsiteDesignIntent::allowedCompositionValues($key);

                return $key.': '.implode('|', $allowed);
            })
            ->implode('; ');

        $backgroundModes = implode('|', WebsiteSectionBackground::allowedModes());

        return implode("\n", [
            'DESIGN DIVERSITY — intentional visual direction from the owner brief (not random presets):',
            'Also return top-level keys design_intent (object) and compositions (object).',
            'design_intent.visual_direction: 2-4 sentences tied to this brief (mood, audience, density).',
            'design_intent.composition_profile: one of '.implode('|', WebsiteDesignIntent::allowedCompositionProfiles()).'.',
            'design_intent.typography_mood: one of '.implode('|', WebsiteDesignIntent::allowedTypographyMoods()).' — pairs with theme.font_pair (not random fonts).',
            'typography_mood neutral-sans: clean geometric hierarchy; prefer theme.font_pair inter.',
            'typography_mood condensed-bold: tight display headings, dense hero; prefer font_pair bold or tech.',
            'typography_mood editorial-serif: long-form serif display + sans body; prefer font_pair editorial or elegant.',
            'typography_mood friendly-rounded: soft approachable rhythm; prefer font_pair friendly.',
            'typography_mood tech-mono: technical eyebrows/stats with geometric sans body; prefer font_pair tech.',
            'typography_mood elegant-display: light display weight, airy measure; prefer font_pair elegant.',
            'Match typography_mood to composition_profile and brief (luxury editorial vs playful friendly vs dev studio tech).',
            'design_intent.color_story: 1-2 sentences on how colors support the brief (do not invent extra hex codes).',
            'design_intent.differentiation_notes: 1-2 sentences on what makes this site visually distinct.',
            'compositions: optional per-section layout emphasis; values MUST use the same allow-lists as layout — '.$layoutKeys.'.',
            'compositions.section_backgrounds: optional map of section slugs (about, services, highlights, faq, contact) to '.$backgroundModes.'.',
            'compositions MUST agree with layout when both are set (same hero, nav, etc.).',
            'Two different owner prompts in the same industry MUST differ in composition_profile and at least three layout/composition keys.',
            'Read the brief: esports neon vs casual puzzle game vs game dev studio should pick different profiles, heroes, and services layouts.',
            'Hero layout.fullscreen-overlay: immersive full-viewport band with background image and strong gradient scrim — choose when the brief calls for cinematic or immersive storytelling (distinct from split, center, banner, overlap).',
            'Hero layout.split-asymmetric: editorial two-column hero with narrower copy column and dominant offset feature image (distinct from symmetric layout.hero split). composition_profile asymmetric is separate from layout.hero split-asymmetric.',
            'Services layout.zigzag-rows: large alternating copy and image bands per service (distinct from feature-list icon rows and image-cards grids) — use when the brief emphasizes visual case-study storytelling.',
            'Services layout.editorial-rows: numbered typographic service listings with generous whitespace (distinct from menu-rows, numbered-steps cards, and icon-row lists).',
            'Pick layout.services from the brief and allow-list (including zigzag-rows or editorial-rows when appropriate). composition_profile is separate from layout.services.',
            'About layout.asymmetric-editorial: unequal copy/image columns with editorial headline spacing (distinct from symmetric split).',
            'About layout.full-bleed-image: image-led band with text panel overlay (distinct from stack\'s contained image above centered copy).',
            'Highlights layout.mosaic: varied tile sizes for visual hierarchy (distinct from uniform icon-cards).',
            'Highlights layout.quote-wall: large typographic item titles and descriptions only — do not invent customer names, testimonials, or statistics not in generated items.',
            'Pick layout.about and layout.highlights from brief and allow-list; composition_profile is separate from section layout keys.',
            'FAQ layout.side-by-side: intro column + Q&A column (distinct from centered accordion stack).',
            'FAQ layout.sticky-toc: question navigation from item questions only — do not invent categories.',
            'Contact layout.split-immersive: brand or image visual column + contact details (distinct from light-split card).',
            'Contact layout.editorial-contact: large heading with grouped email/phone placeholders only — never invent addresses or numbers.',
            'Pick layout.faq and layout.contact from brief and allow-list.',
            'Nav layout.light / dark / minimal: classic single-bar chrome (theme only).',
            'Nav layout.centered-logo: desktop links split left and right with centered brand (distinct from left-aligned classic bar).',
            'Nav layout.editorial-asymmetric: two-row header with brand masthead and link rail (distinct from single-row classic).',
            'Nav layout.cta-forward: prominent primary CTA with fewer inline links (distinct from evenly weighted classic links + pill).',
            'Nav layout.overlay-hero: transparent overlay bar on home hero; falls back to solid sticky bar on inner pages without hero.',
            'Pick layout.nav from brief, design_intent, and allow-list — not from industry alone; composition_profile is separate from layout.nav.',
            'composition_profile (editorial, immersive, cinematic, etc.) is independent of layout.hero — pick layout.hero from the brief and allow-list, not from industry alone.',
        ]);
    }

    /**
     * Extra keys appended to the shell Return JSON line.
     */
    public static function shellJsonKeysSnippet(): string
    {
        return 'design_intent (object with visual_direction, composition_profile, typography_mood, color_story, differentiation_notes), compositions (object)';
    }
}