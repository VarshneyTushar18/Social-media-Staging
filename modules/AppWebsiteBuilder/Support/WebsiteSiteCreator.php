<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppWebsiteBuilder\Jobs\GenerateWebsiteAiImagesJob;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImageGenerationException;
use RuntimeException;
use Throwable;

class WebsiteSiteCreator
{
    public function __construct(
        protected WebsiteAiGenerator $aiGenerator,
        protected WebsiteStructureDrivenGenerator $structureDrivenGenerator,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function createWithAi(User $user, ?AgencyProject $project, string $siteType, array $context = []): WebsiteSite
    {
        $this->ensureTableExists();

        $userPrompt = trim((string) ($context['user_prompt'] ?? ''));
        if ($userPrompt === '') {
            throw new RuntimeException(__('A prompt is required to generate a website with AI.'));
        }

        $profile = WebsiteTemplates::inferPromptSiteProfile($userPrompt);
        $siteType = $profile['label'];

        $deferAiImages = WebsitePromptImagePipeline::isAdminAiImagesEnabled();
        $wizardSiteName = WebsiteLandingHeaderCopy::shortSiteName(trim((string) ($context['site_name'] ?? '')));
        $selectedPages = WebsiteWizardPagePlan::normalizeSelection(
            is_array($context['selected_pages'] ?? null) ? $context['selected_pages'] : WebsiteWizardPagePlan::defaultSelection(),
        );
        $structurePlan = is_array($context['structure_plan'] ?? null) ? $context['structure_plan'] : [];
        if ($structurePlan !== []) {
            $structurePlan = WebsiteStructurePlan::filterToPageKeys($structurePlan, $selectedPages);
            $selectedPages = WebsiteWizardPagePlan::pageKeysFromStructurePlan($structurePlan);
        }
        $presetLogoUrl = trim((string) ($context['site_logo_url'] ?? ''));
        $wizardLogoPrompt = trim((string) ($context['logo_prompt'] ?? ''));

        $site = null;

        if ($structurePlan !== []) {
            $displayName = $wizardSiteName !== '' ? $wizardSiteName : $siteType;

            $content = $this->structureDrivenGenerator->generate($siteType, [
                'user_prompt' => $userPrompt,
                'project_name' => $wizardSiteName !== '' ? $wizardSiteName : $siteType,
                'wizard_site_name' => $wizardSiteName,
                'prompt_only' => true,
                'user' => $user,
                'defer_ai_images' => $deferAiImages,
                'checkpoint' => static function (array $payload) use (
                    &$site,
                    $user,
                    $project,
                    $displayName,
                    $siteType,
                ): void {
                    if ($site === null) {
                        $site = WebsiteSite::query()->create([
                            'owner_user_id' => $user->id,
                            'agency_project_id' => $project?->id,
                            'name' => $displayName,
                            'site_type' => $siteType,
                            'build_method' => 'ai',
                            'status' => WebsiteSite::STATUS_DRAFT,
                            'generated_content' => $payload,
                        ]);

                        return;
                    }

                    $site->forceFill(['generated_content' => $payload])->save();
                },
            ], $structurePlan);
        } else {
            $content = $this->aiGenerator->generate($siteType, [
                'user_prompt' => $userPrompt,
                'project_name' => $wizardSiteName !== '' ? $wizardSiteName : $siteType,
                'wizard_site_name' => $wizardSiteName,
                'prompt_only' => true,
                'user' => $user,
                'defer_ai_images' => $deferAiImages,
            ]);
        }

        $content['user_prompt'] = $userPrompt;
        $content['generation_mode'] = 'prompt';
        $content['site_type'] = $siteType;

        if ($wizardSiteName !== '') {
            $content['site_name'] = $wizardSiteName;
        }

        if ($presetLogoUrl !== '') {
            $content['site_logo_url'] = $presetLogoUrl;
        } elseif ($wizardLogoPrompt !== '') {
            $content['site_logo_query'] = mb_substr($wizardLogoPrompt, 0, 200);
        } else {
            $content['site_logo_declined'] = true;
            unset($content['site_logo_query']);
        }

        if ($deferAiImages) {
            $content['use_ai_images'] = true;
            $content['landing_images_mode'] = 'ai';
            $content['ai_images_status'] = 'processing';
        } else {
            $content['landing_images_mode'] = 'none';
        }

        $displayName = $wizardSiteName !== '' ? $wizardSiteName : (string) ($content['site_name'] ?? $siteType);

        if ($site === null) {
            $site = WebsiteSite::query()->create([
                'owner_user_id' => $user->id,
                'agency_project_id' => $project?->id,
                'name' => $displayName,
                'site_type' => $siteType,
                'build_method' => 'ai',
                'status' => WebsiteSite::STATUS_DRAFT,
                'generated_content' => $content,
            ]);
        }

        if ($deferAiImages) {
            try {
                if (function_exists('set_time_limit')) {
                    @set_time_limit(600);
                }

                $content = WebsitePromptImagePipeline::generateForContent($user, $content, $site->id);

                if (! WebsitePromptImagePipeline::landingImageSlotsComplete($content)) {
                    $missing = WebsitePromptImagePipeline::missingLandingImageSlotLabels($content);
                    $message = $missing !== []
                        ? __('AI landing images did not finish. Missing slots: :slots.', ['slots' => implode(', ', $missing)])
                        : __('AI landing images did not finish.');

                    throw new RuntimeException($message);
                }

                $content['ai_images_status'] = 'completed';
                $content['ai_images_deferred'] = false;
                unset($content['ai_images_error'], $content['ai_images_slot_errors']);
            } catch (WebsitePromptImageGenerationException $exception) {
                $content = $exception->content;
                $content['ai_images_status'] = 'failed';
                $content['ai_images_deferred'] = true;
                $content['ai_images_error'] = $exception->getMessage();
                $content['ai_images_slot_errors'] = $exception->slotErrors;
                GenerateWebsiteAiImagesJob::dispatch($site->id, $user->id)->afterResponse();
            } catch (Throwable $exception) {
                $content['ai_images_status'] = 'failed';
                $content['ai_images_deferred'] = true;
                $content['ai_images_error'] = $exception->getMessage();
                GenerateWebsiteAiImagesJob::dispatch($site->id, $user->id)->afterResponse();
            }

            $site->forceFill(['generated_content' => $content])->save();
        }

        $content = is_array($site->generated_content) ? $site->generated_content : $content;
        if ($structurePlan !== []) {
            $structurePlan = is_array($content['structure_plan'] ?? null)
                ? $content['structure_plan']
                : $structurePlan;
            $content = WebsiteStructuredSiteAssembler::finalizeMultiPage($content, $structurePlan, $selectedPages);
        } else {
            $content = WebsiteWizardPagePlan::applyToContent($content, $selectedPages);
        }
        $site->forceFill(['generated_content' => $content])->save();

        return $site->fresh();
    }

    public function createFromTemplate(User $user, ?AgencyProject $project, string $siteType, string $templateId): WebsiteSite
    {
        $this->ensureTableExists();

        $content = WebsiteTemplates::buildContent($templateId, $siteType);

        return WebsiteSite::query()->create([
            'owner_user_id' => $user->id,
            'agency_project_id' => $project?->id,
            'name' => (string) ($content['site_name'] ?? $siteType),
            'site_type' => $siteType,
            'build_method' => 'template',
            'status' => WebsiteSite::STATUS_DRAFT,
            'generated_content' => $content,
        ]);
    }

    public function createManual(User $user, ?AgencyProject $project, string $siteType, string $buildMethod): WebsiteSite
    {
        $this->ensureTableExists();

        abort_unless(in_array($buildMethod, ['template', 'scratch'], true), 404);

        return WebsiteSite::query()->create([
            'owner_user_id' => $user->id,
            'agency_project_id' => $project?->id,
            'name' => $siteType,
            'site_type' => $siteType,
            'build_method' => $buildMethod,
            'status' => WebsiteSite::STATUS_DRAFT,
            'generated_content' => [
                'site_name' => $siteType,
                'tagline' => '',
                'sections' => [],
                'source' => $buildMethod,
            ],
        ]);
    }

    protected function ensureTableExists(): void
    {
        if (! Schema::hasTable('website_sites')) {
            throw new RuntimeException(__('Website storage is not ready. Run database migrations.'));
        }
    }
}