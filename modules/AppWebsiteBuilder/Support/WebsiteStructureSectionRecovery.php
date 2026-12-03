<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Cache;
use Modules\AdminUser\Models\User;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use RuntimeException;
use Throwable;

final class WebsiteStructureSectionRecovery
{
    public function __construct(
        protected WebsiteStructureDrivenGenerator $generator,
    ) {}

    /**
     * @param  list<string>|null  $slotIds  null = all incomplete slots
     */
    public function retry(WebsiteSite $site, User $user, ?array $slotIds = null): WebsiteSite
    {
        if (! self::acquireRetryLock($site->id)) {
            throw new RuntimeException(__('A section recovery is already in progress for this website. Please wait and refresh.'));
        }

        try {
            $content = is_array($site->generated_content) ? $site->generated_content : [];

            if (! WebsiteSectionSlots::usesSectionRecovery($content)) {
                throw new RuntimeException(__('This website does not use structure-driven sections.'));
            }

            if (class_exists(\Modules\AdminSettings\Support\OptionStore::class)) {
                $options = app(\Modules\AdminSettings\Support\OptionStore::class);
                if ((string) $options->get('ai_content_status', '1') !== '1') {
                    throw new RuntimeException(__('AI content generation is disabled. Ask your administrator to enable Content under AI Settings.'));
                }
            }

            $targets = $this->resolveTargetSlots($content, $slotIds);

            if ($targets === []) {
                throw new RuntimeException(__('All sections are already complete. No retry is needed.'));
            }

            $siteType = (string) ($site->site_type ?? $site->name);
            $userPrompt = (string) ($content['user_prompt'] ?? '');

            $content = $this->generator->regenerateSectionSlots(
                $siteType,
                [
                    'user_prompt' => $userPrompt,
                    'wizard_site_name' => (string) ($content['site_name'] ?? $site->name),
                    'resume_existing' => true,
                    'target_slots' => $targets,
                    'checkpoint' => static function (array $payload) use ($site): void {
                        $site->forceFill(['generated_content' => $payload])->save();
                    },
                ],
                is_array($content['structure_plan'] ?? null) ? $content['structure_plan'] : [],
                $content,
            );

            $structurePlan = is_array($content['structure_plan'] ?? null) ? $content['structure_plan'] : [];
            $selectedPages = is_array($content['requested_pages'] ?? null)
                ? $content['requested_pages']
                : WebsiteStructurePlan::canonicalPageKeys($structurePlan);

            $content = WebsiteStructuredSiteAssembler::finalizeMultiPage($content, $structurePlan, $selectedPages);
            $content = WebsiteSectionSlots::syncSiteGenerationStatus($content);
            unset($content['section_retry_busy_slots']);

            $site->forceFill(['generated_content' => $content])->save();

            return $site->fresh() ?? $site;
        } catch (Throwable $exception) {
            $stored = is_array($site->generated_content) ? $site->generated_content : [];
            unset($stored['section_retry_busy_slots']);
            $site->forceFill(['generated_content' => $stored])->save();

            throw $exception;
        } finally {
            self::releaseRetryLock($site->id);
        }
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  list<string>|null  $slotIds
     * @return list<string>
     */
    protected function resolveTargetSlots(array $content, ?array $slotIds): array
    {
        $incomplete = WebsiteSectionSlots::incompleteRequiredSlots($content);

        if ($slotIds === null) {
            return $incomplete;
        }

        $requested = array_values(array_filter(array_map(
            static fn ($id): string => trim((string) $id),
            $slotIds,
        ), static fn (string $id): bool => $id !== ''));

        return array_values(array_intersect($requested, $incomplete));
    }

    protected static function acquireRetryLock(int $siteId): bool
    {
        return Cache::add(self::lockKey($siteId), true, 120);
    }

    protected static function releaseRetryLock(int $siteId): void
    {
        Cache::forget(self::lockKey($siteId));
    }

    protected static function lockKey(int $siteId): string
    {
        return 'website-section-retry:'.$siteId;
    }
}