<?php

namespace Modules\AppWebsiteBuilder\Support;

use RuntimeException;

/**
 * Thrown when landing image generation finishes with one or more failed slots.
 * Carries the content snapshot (including any successfully applied image URLs).
 */
final class WebsitePromptImageGenerationException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $content
     * @param  list<array{slot: string, message: string, context: array<string, mixed>}>  $slotErrors
     */
    public function __construct(
        string $message,
        public readonly array $content,
        public readonly array $slotErrors,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}