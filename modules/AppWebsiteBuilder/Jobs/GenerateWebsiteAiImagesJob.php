<?php

namespace Modules\AppWebsiteBuilder\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\AdminUser\Models\User;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImageGenerationException;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImagePipeline;
use Throwable;

class GenerateWebsiteAiImagesJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(
        public int $websiteSiteId,
        public int $ownerUserId,
    ) {}

    public function handle(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }

        $site = WebsiteSite::query()->find($this->websiteSiteId);
        $user = User::query()->find($this->ownerUserId);

        if (! $site || ! $user || (int) $site->owner_user_id !== (int) $user->id) {
            return;
        }

        if (! WebsitePromptImagePipeline::isAdminAiImagesEnabled()) {
            return;
        }

        $content = is_array($site->generated_content) ? $site->generated_content : [];

        if (($content['ai_images_status'] ?? '') === 'completed'
            && WebsitePromptImagePipeline::landingImageSlotsComplete($content)) {
            return;
        }

        $content['ai_images_status'] = 'processing';
        $site->forceFill(['generated_content' => $content])->save();

        try {
            $content['use_ai_images'] = true;
            $content = WebsitePromptImagePipeline::generateForContent($user, $content, $site->id);
            $content['ai_images_status'] = 'completed';
            $content['ai_images_deferred'] = false;
            unset($content['ai_images_error'], $content['ai_images_slot_errors']);
        } catch (WebsitePromptImageGenerationException $exception) {
            $content = $exception->content;
            $content['ai_images_status'] = 'failed';
            $content['ai_images_error'] = $exception->getMessage();
            $content['ai_images_slot_errors'] = $exception->slotErrors;
        } catch (Throwable $exception) {
            $content['ai_images_status'] = 'failed';
            $content['ai_images_error'] = $exception->getMessage();
        }

        $site->forceFill(['generated_content' => $content])->save();
    }
}