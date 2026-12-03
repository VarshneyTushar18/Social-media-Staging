<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AppWebsiteBuilder\Models\WebsiteSite;

final class WebsiteSectionPublishGuard
{
    public static function assertCanPublish(WebsiteSite $site): void
    {
        $content = is_array($site->generated_content) ? $site->generated_content : [];

        if (! WebsiteSectionSlots::usesSectionRecovery($content)) {
            return;
        }

        if (WebsiteSectionSlots::canPublishStructureDriven($content)) {
            WebsiteSectionDuplicateGuard::assertNoBlockingDuplicates($content);

            return;
        }

        $incomplete = WebsiteSectionSlots::incompleteRequiredSlots($content);
        $labels = array_map(
            static fn (string $slot): string => self::labelForSlot($content, $slot),
            array_slice($incomplete, 0, 6),
        );

        $suffix = count($incomplete) > 6
            ? __('and :count more', ['count' => count($incomplete) - 6])
            : '';

        throw \Illuminate\Validation\ValidationException::withMessages([
            'publish' => __('Complete all required sections before publishing. Incomplete: :sections :suffix Open preview and use Retry section.', [
                'sections' => implode(', ', $labels),
                'suffix' => $suffix,
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected static function labelForSlot(array $content, string $slot): string
    {
        foreach (WebsiteSectionSlots::manifest($content) as $row) {
            if ($row['slot'] === $slot) {
                $name = $row['name'] !== '' ? $row['name'] : $row['type'];

                return $row['page_name'].' — '.$name;
            }
        }

        return $slot;
    }
}