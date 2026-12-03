<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * One-time / save-path persistence for prompt layout_config.skin (never on ordinary render).
 */
final class WebsitePromptSkinStability
{
    /**
     * @param  array<string, mixed>  $content
     */
    public static function isPromptGeneratedWebsite(array $content): bool
    {
        return ($content['generation_mode'] ?? '') === 'prompt'
            || (($content['source'] ?? '') === 'ai' && filled($content['user_prompt'] ?? null));
    }

    /**
     * @param  array<string, mixed>  $layoutConfig
     * @return array<string, mixed>
     */
    public static function ensureLayoutConfigSkinOnSave(
        array $layoutConfig,
        string $userPrompt,
        string $siteType,
        bool $isPromptWebsite,
    ): array {
        if (! $isPromptWebsite) {
            return $layoutConfig;
        }

        return WebsiteAiLayout::backfillMissingSkinInLayoutConfig($layoutConfig, $userPrompt, $siteType);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array{content: array<string, mixed>, changed: bool, skin: ?string}
     */
    public static function backfillGeneratedContent(array $content, string $siteType): array
    {
        if (! self::isPromptGeneratedWebsite($content)) {
            return ['content' => $content, 'changed' => false, 'skin' => null];
        }

        if (! is_array($content['layout_config'] ?? null)) {
            return ['content' => $content, 'changed' => false, 'skin' => null];
        }

        $layout = $content['layout_config'];
        $before = WebsiteAiLayout::readStoredSkin($layout);

        if ($before !== null) {
            return ['content' => $content, 'changed' => false, 'skin' => $before];
        }

        $userPrompt = trim((string) ($content['user_prompt'] ?? ''));
        $layoutAfter = WebsiteAiLayout::backfillMissingSkinInLayoutConfig($layout, $userPrompt, $siteType);
        $after = WebsiteAiLayout::readStoredSkin($layoutAfter);

        $content['layout_config'] = $layoutAfter;

        return [
            'content' => $content,
            'changed' => $after !== null && $before !== $after,
            'skin' => $after,
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function needsSkinBackfill(array $content): bool
    {
        if (! self::isPromptGeneratedWebsite($content)) {
            return false;
        }

        if (! is_array($content['layout_config'] ?? null)) {
            return false;
        }

        return WebsiteAiLayout::readStoredSkin($content['layout_config']) === null;
    }
}