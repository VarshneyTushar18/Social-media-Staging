<?php

namespace Tests\Unit\WebsiteBuilder;

use Modules\AppWebsiteBuilder\Support\WebsiteSectionContentSchemas;
use PHPUnit\Framework\TestCase;

class WebsiteSectionContentSchemasTest extends TestCase
{
    public function test_coerce_text_joins_paragraph_arrays(): void
    {
        $body = ['First paragraph.', 'Second paragraph.'];

        $this->assertSame("First paragraph.\n\nSecond paragraph.", WebsiteSectionContentSchemas::coerceText($body));
    }

    public function test_coerce_text_passes_through_strings(): void
    {
        $this->assertSame('Plain body', WebsiteSectionContentSchemas::coerceText(' Plain body '));
    }

    public function test_coerce_stored_text_fields_normalizes_about_sections(): void
    {
        $content = [
            'sections' => [
                [
                    'type' => 'about',
                    'body' => ['One.', 'Two.'],
                ],
            ],
        ];

        $normalized = WebsiteSectionContentSchemas::coerceStoredTextFields($content);

        $this->assertSame("One.\n\nTwo.", $normalized['sections'][0]['body']);
    }
}