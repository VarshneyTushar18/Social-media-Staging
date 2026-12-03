<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * V2-only shell prompt addendum (gated by config, not design_version on content).
 */
final class WebsiteDesignV2Prompt
{
    public static function shellStyleAddendum(): string
    {
        return implode("\n", [
            'STYLE CHOICES (design v2): Choose values that fit the owner brief and industry. Do not copy a fixed template.',
            '',
            'theme.font_pair — pick one mood:',
            '  inter: clean neutral default;',
            '  editorial: classic magazine / story;',
            '  friendly: warm approachable;',
            '  tech: modern product / startup;',
            '  elegant: premium boutique;',
            '  bold: loud marketing energy.',
            '',
            'layout.skin — pick one mood:',
            '  corporate: formal business;',
            '  marketplace: warm retail / food;',
            '  saas: dark product landing;',
            '  glass: frosted modern UI;',
            '  luxury: quiet high-end;',
            '  studio: creative agency;',
            '  pulse: bold dark marketing;',
            '  modern: light restrained default.',
            '',
            'theme.card_style: bordered | flat | elevated | glass — how cards should feel.',
            'theme.cta_style: pill | rounded | square — button shape.',
            'theme.section_rhythm: airy | default | compact — vertical spacing.',
            'theme.heading_weight: normal | bold | black — headline strength.',
            '',
            'Examples (full set):',
            '  Law firm: skin luxury, font_pair elegant, card_style glass, cta_style square, section_rhythm default, heading_weight normal.',
            '  Kids tutoring: skin marketplace, font_pair friendly, card_style elevated, cta_style pill, section_rhythm airy, heading_weight bold.',
            '  Tech startup: skin saas, font_pair tech, card_style flat, cta_style rounded, section_rhythm default, heading_weight bold.',
            '  Restaurant: skin marketplace, font_pair friendly, card_style bordered, cta_style rounded, section_rhythm default, heading_weight bold.',
        ]);
    }

    public static function phase3LayoutAddendum(): string
    {
        return implode("\n", [
            'LAYOUT EXTRAS (phase 3): Pick variants that fit the brief — optional on layout.pages.',
            'layout.services may also use numbered-steps or bento.',
            'layout.highlights may also use big-numbers.',
            'layout.pages.about.team: grid | grid-with-hover | large-cards.',
            'layout.pages.services.process: steps | timeline.',
            'layout.pages.services.services_cta may use split-image when a photo-led close fits.',
        ]);
    }
}