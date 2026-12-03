<?php

namespace Modules\AppWebsiteBuilder\Support;

final class WebsiteDesignV4Prompt
{
    public static function shellAddendum(): string
    {
        return implode("\n", [
            'PHASE 4 — language:',
            WebsiteContentLanguage::languagePromptRule(),
            'Also return top-level key content_language: a 2-letter ISO code for visible copy (one of: '.implode(', ', WebsiteContentLanguage::ALLOWED).').',
        ]);
    }

    public static function teamSchemaLine(): string
    {
        return 'team: headline, body, items[2-4]{name, role, blurb}. Field "name" is a role or team label (for example "Lead Cleaner", "Customer Care") — never a personal name. "role" is the job title; "blurb" is one short sentence about that role.';
    }
}