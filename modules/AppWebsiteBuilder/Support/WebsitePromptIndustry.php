<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Prompt-only industry detection and deterministic layout/theme defaults.
 */
final class WebsitePromptIndustry
{
    public const RESTAURANT = 'restaurant';

    public const HEALTHCARE = 'healthcare';

    public const EDUCATION = 'education';

    public const CONSTRUCTION = 'construction';

    public const PROFESSIONAL = 'professional_services';

    public const SAAS = 'saas';

    public const ECOMMERCE = 'ecommerce';

    public const AGENCY = 'agency_creative';

    public const LUXURY = 'luxury';

    public const SPA_WELLNESS = 'spa_wellness';

    /**
     * Resolve the primary industry vertical (first strong match wins).
     */
    public static function detect(string $text, string $siteType = ''): ?string
    {
        $blob = strtolower(trim($text.' '.$siteType));

        if ($blob === '') {
            return null;
        }

        if (self::isMedicalContext($blob)) {
            return self::HEALTHCARE;
        }

        if (self::matchesFood($blob)) {
            return self::RESTAURANT;
        }

        if (self::matchesEducation($blob)) {
            return self::EDUCATION;
        }

        if (self::matchesAgencyCreative($blob)) {
            return self::AGENCY;
        }

        if (self::matchesConstructionTrades($blob)) {
            return self::CONSTRUCTION;
        }

        if (self::matchesProfessionalServices($blob)) {
            return self::PROFESSIONAL;
        }

        if (self::matchesSaaS($blob)) {
            return self::SAAS;
        }

        if (self::matchesEcommerce($blob)) {
            return self::ECOMMERCE;
        }

        if (self::matchesSpaWellness($blob)) {
            return self::SPA_WELLNESS;
        }

        if (self::matchesLuxury($blob)) {
            return self::LUXURY;
        }

        return null;
    }

    /**
     * Layout variant hints for a detected vertical (PHP fallback tier).
     *
     * @return array<string, string>
     */
    public static function layoutHints(string $industry, string $varietyBlob): array
    {
        return match ($industry) {
            self::HEALTHCARE => [
                'hero' => self::pick(['split', 'center'], $varietyBlob.'|hero'),
                'services' => self::pick(['feature-list', 'icon-row'], $varietyBlob.'|services'),
                'highlights' => 'list-check',
                'nav' => 'light',
                'about' => 'split',
                'faq' => 'accordion',
                'contact' => 'light-split',
            ],
            self::EDUCATION => [
                'hero' => self::pick(['banner', 'center'], $varietyBlob.'|hero'),
                'services' => 'feature-list',
                'highlights' => 'icon-cards',
                'nav' => 'light',
                'about' => 'split',
                'faq' => 'accordion',
                'contact' => 'light-split',
            ],
            self::PROFESSIONAL => [
                'hero' => self::pick(['split', 'center'], $varietyBlob.'|hero'),
                'services' => 'feature-list',
                'highlights' => self::pick(['stat-row', 'icon-cards'], $varietyBlob.'|highlights'),
                'nav' => 'light',
                'about' => 'split',
                'faq' => 'accordion',
                'contact' => 'gradient',
            ],
            self::RESTAURANT => [
                'hero' => 'banner',
                'services' => 'menu-rows',
                'highlights' => 'list-check',
                'contact' => 'light-split',
            ],
            self::CONSTRUCTION => [
                'hero' => 'banner',
                'services' => 'feature-list',
                'highlights' => 'stat-row',
                'about' => 'split-reverse',
            ],
            self::SAAS => [
                'nav' => 'dark',
                'hero' => 'split',
                'services' => 'feature-list',
                'highlights' => 'icon-cards',
            ],
            self::ECOMMERCE => self::ecommerceHints($varietyBlob),
            self::AGENCY => [
                'nav' => 'minimal',
                'hero' => 'overlap',
                'about' => 'stack',
                'contact' => 'minimal-bar',
            ],
            self::LUXURY => [
                'nav' => 'dark',
                'hero' => 'center',
                'contact' => 'gradient',
            ],
            self::SPA_WELLNESS => [
                'hero' => 'split',
                'services' => 'image-cards',
                'highlights' => 'list-check',
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function themeHints(string $industry): array
    {
        return match ($industry) {
            self::HEALTHCARE => [
                'surface' => 'light',
                'heading_weight' => 'bold',
                'card_style' => 'bordered',
                'cta_style' => 'rounded',
                'section_rhythm' => 'airy',
            ],
            self::EDUCATION => [
                'surface' => 'light',
                'heading_weight' => 'bold',
                'card_style' => 'elevated',
                'cta_style' => 'rounded',
                'section_rhythm' => 'airy',
            ],
            self::PROFESSIONAL => [
                'surface' => 'light',
                'heading_weight' => 'bold',
                'card_style' => 'bordered',
                'cta_style' => 'rounded',
                'section_rhythm' => 'default',
            ],
            self::RESTAURANT => [
                'surface' => 'warm',
                'card_style' => 'bordered',
                'section_rhythm' => 'default',
            ],
            self::CONSTRUCTION => [
                'surface' => 'light',
                'heading_weight' => 'bold',
                'card_style' => 'bordered',
                'cta_style' => 'rounded',
                'section_rhythm' => 'compact',
            ],
            self::SAAS => [
                'surface' => 'cool',
                'heading_weight' => 'bold',
                'card_style' => 'flat',
                'cta_style' => 'rounded',
                'section_rhythm' => 'default',
            ],
            self::ECOMMERCE => [
                'surface' => 'light',
                'card_style' => 'elevated',
                'section_rhythm' => 'default',
            ],
            self::AGENCY => [
                'surface' => 'light',
                'card_style' => 'flat',
                'section_rhythm' => 'airy',
            ],
            self::LUXURY => [
                'surface' => 'dark',
                'heading_weight' => 'black',
                'card_style' => 'glass',
                'cta_style' => 'square',
            ],
            self::SPA_WELLNESS => [
                'surface' => 'cool',
                'card_style' => 'flat',
                'section_rhythm' => 'airy',
                'cta_style' => 'pill',
            ],
            default => [],
        };
    }

    public static function skinHint(string $industry, string $varietyBlob): ?string
    {
        $allowed = WebsiteAiLayout::allowedSkins();

        $skin = match ($industry) {
            self::HEALTHCARE => self::pick(['glass', 'corporate'], $varietyBlob.'|skin'),
            self::EDUCATION => self::pick(['corporate', 'glass'], $varietyBlob.'|skin'),
            self::PROFESSIONAL => 'corporate',
            self::RESTAURANT => 'marketplace',
            self::CONSTRUCTION => 'corporate',
            self::SAAS => 'saas',
            self::ECOMMERCE => self::pick(['marketplace', 'luxury'], $varietyBlob.'|skin'),
            self::AGENCY => 'studio',
            self::LUXURY => 'luxury',
            self::SPA_WELLNESS => 'luxury',
            default => null,
        };

        if ($skin === null || ! in_array($skin, $allowed, true)) {
            return null;
        }

        return $skin;
    }

    public static function label(?string $industry): string
    {
        return match ($industry) {
            self::HEALTHCARE => 'Healthcare / medical',
            self::EDUCATION => 'Education',
            self::PROFESSIONAL => 'Professional services',
            self::RESTAURANT => 'Restaurant / food',
            self::CONSTRUCTION => 'Construction / trades',
            self::SAAS => 'SaaS / technology',
            self::ECOMMERCE => 'E-commerce / retail',
            self::AGENCY => 'Creative / agency',
            self::LUXURY => 'Luxury',
            self::SPA_WELLNESS => 'Spa / wellness',
            default => 'General business',
        };
    }

    public static function promptIndustryGuidance(): string
    {
        return implode("\n", [
            'Infer the owner industry first, then pick a coherent layout+theme set (not random independent keys).',
            'Healthcare / clinic / dental: hero split|center, services feature-list|icon-row, highlights list-check, skin glass|corporate, section_background default|muted, airy theme — calm and trustworthy (not spa).',
            'School / university / academy: hero banner|center, services feature-list, highlights icon-cards, skin corporate|glass, section_background alternate, airy welcoming theme.',
            'Law / accounting / consulting firm (non-software): hero split|center, services feature-list, highlights stat-row|icon-cards, skin corporate, section_background alternate, credible professional theme.',
            'Restaurant: menu-rows services, list-check highlights, marketplace skin, warm theme, light-split contact.',
            'Trades / contractor: banner hero, stat-row highlights, corporate skin, compact theme, muted|alternate bands.',
            'SaaS / software product: split hero, feature-list services, saas skin, cool flat theme.',
            'Shop / ecommerce: product-grid or image-cards, alternate section_background.',
            'Creative agency / architecture studio: overlap hero, studio skin — not trades corporate.',
            'Do not treat medical clinics as spas; do not treat schools as SaaS apps; do not treat consulting firms as tech startups.',
        ]);
    }

    protected static function isMedicalContext(string $blob): bool
    {
        if (! preg_match('/\b(?:medical|clinic|hospital|dental|dentist|doctor|physician|healthcare|health care|pharmacy|patient|chiropractic|optometr|pediatric|primary care|urgent care|telehealth)\b/', $blob)) {
            return false;
        }

        if (preg_match('/\b(?:restaurant|cafe|pizza|bakery)\b/', $blob)) {
            return false;
        }

        return true;
    }

    protected static function matchesFood(string $blob): bool
    {
        return (bool) preg_match('/\b(?:restaurant|cafe|food|dining|bistro|bakery|menu|catering|pizza)\b/', $blob)
            || (bool) preg_match('/\b(?:wine bar|coffee shop|food truck)\b/', $blob);
    }

    protected static function matchesEducation(string $blob): bool
    {
        if (preg_match('/\b(?:saas|software platform|lms\b|e-learning platform|tech startup|mobile app startup)\b/', $blob)
            && ! preg_match('/\b(?:school|university|college|academy|campus|classroom)\b/', $blob)) {
            return false;
        }

        return (bool) preg_match('/\b(?:school|university|college|academy|campus|classroom|kindergarten|preschool|curriculum|students?|teachers?|tuition|k-12|high school|elementary|learning center)\b/', $blob);
    }

    protected static function matchesAgencyCreative(string $blob): bool
    {
        return (bool) preg_match('/\b(?:agency|creative agency|design studio|portfolio|photography|artist|architecture firm|architectural studio|interior design studio)\b/', $blob)
            && ! preg_match('/\b(?:general contractor|construction company|hvac|plumber|electrician)\b/', $blob);
    }

    protected static function matchesConstructionTrades(string $blob): bool
    {
        if (preg_match('/\b(?:architecture firm|architectural studio|interior design studio)\b/', $blob)) {
            return false;
        }

        return (bool) preg_match('/\b(?:cleaning|plumber|electrician|contractor|construction|landscap|trades|hvac|roofing)\b/', $blob);
    }

    protected static function matchesProfessionalServices(string $blob): bool
    {
        if (preg_match('/\b(?:saas|software|app\b|platform|tech startup|ai startup)\b/', $blob)) {
            return false;
        }

        return (bool) preg_match('/\b(?:law firm|legal practice|attorney|lawyer|accounting firm|accountant|\bcpa\b|bookkeeping|financial advisor|wealth management|insurance agency|management consulting|consulting firm|professional services|consulting)\b/', $blob);
    }

    protected static function matchesSaaS(string $blob): bool
    {
        if (self::matchesEducation($blob) && ! preg_match('/\b(?:saas|software|app\b|platform)\b/', $blob)) {
            return false;
        }

        return (bool) preg_match('/\b(?:saas|startup|software|app\b|tech|platform|api\b)\b/', $blob);
    }

    protected static function matchesEcommerce(string $blob): bool
    {
        return (bool) preg_match('/\b(?:ecommerce|e-commerce|online store|shop|retail|marketplace|boutique)\b/', $blob);
    }

    protected static function matchesLuxury(string $blob): bool
    {
        return (bool) preg_match('/\b(?:luxury|premium|upscale|elegant|vip|exclusive)\b/', $blob);
    }

    protected static function matchesSpaWellness(string $blob): bool
    {
        if (self::isMedicalContext($blob)) {
            return false;
        }

        return (bool) preg_match('/\b(?:salon|spa\b|beauty|wellness|grooming|pet grooming|massage|yoga)\b/', $blob);
    }

    /**
     * @return array<string, string>
     */
    protected static function ecommerceHints(string $varietyBlob): array
    {
        $blob = $varietyBlob;

        if (preg_match('/\b(?:luxury|premium|elegant|boutique|fashion)\b/', strtolower($blob))) {
            return [
                'nav' => 'minimal',
                'hero' => 'overlap',
                'services' => 'image-cards',
            ];
        }

        if (preg_match('/\b(?:b2b|wholesale|industrial)\b/', strtolower($blob))) {
            return [
                'hero' => 'banner',
                'services' => 'feature-list',
                'highlights' => 'stat-row',
            ];
        }

        return [
            'services' => 'product-grid',
        ];
    }

    /**
     * @param  list<string>  $options
     */
    protected static function pick(array $options, string $seed): string
    {
        if ($options === []) {
            return '';
        }

        return $options[self::hashIndex($seed, count($options))];
    }

    protected static function hashIndex(string $seed, int $count): int
    {
        if ($count <= 0) {
            return 0;
        }

        return abs(crc32($seed)) % $count;
    }
}