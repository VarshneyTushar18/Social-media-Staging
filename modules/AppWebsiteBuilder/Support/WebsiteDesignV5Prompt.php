<?php

namespace Modules\AppWebsiteBuilder\Support;

final class WebsiteDesignV5Prompt
{
    public static function shellAddendum(): string
    {
        $lines = [
            'PHASE 5 — language:',
        ];

        if (WebsiteContentLanguage::isConfiguredEnglishOnly()) {
            $lines[] = WebsiteContentLanguage::phase5EnglishOnlyPromptRule();
            $lines[] = 'Also return top-level key content_language set to "en".';
        } else {
            $lines[] = WebsiteContentLanguage::phase5MultilingualPromptRule();
            $allowed = WebsiteContentLanguage::configuredAllowed();
            $lines[] = 'Also return top-level key content_language: a 2-letter ISO code for visible copy (one of: '.implode(', ', $allowed).').';
        }

        return implode("\n", $lines);
    }
}