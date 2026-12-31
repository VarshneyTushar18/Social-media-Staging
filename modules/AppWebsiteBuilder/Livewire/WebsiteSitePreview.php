<?php

namespace Modules\AppWebsiteBuilder\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppWebsiteBuilder\Jobs\GenerateWebsiteAiImagesJob;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Illuminate\Validation\ValidationException;
use Modules\AppWebsiteBuilder\Support\WebsiteAiGenerator;
use Modules\AppWebsiteBuilder\Support\WebsiteBuilderUi;
use Modules\AppWebsiteBuilder\Support\WebsiteContentForm;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingAssets;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingHeaderCopy;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingHtmlExporter;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImageBudget;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImagePipeline;
use Modules\AppWebsiteBuilder\Support\WebsiteStructuredLandingImages;
use Modules\AppWebsiteBuilder\Support\WebsitePageSeo;
use Modules\AppWebsiteBuilder\Support\WebsitePlanAccess;
use Modules\AppWebsiteBuilder\Support\WebsiteSiteAccess;
use Modules\AppWebsiteBuilder\Support\WebsiteSiteRevisionService;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionSlots;
use Modules\AppWebsiteBuilder\Support\WebsiteStructureSectionRecovery;
use Modules\AppWebsiteBuilder\Support\WebsiteUrlInput;
use Throwable;

#[Title('Website preview')]
class WebsiteSitePreview extends Component
{
    public WebsiteSite $websiteSite;

    #[Url(as: 'page', history: true, keep: true)]
    public ?string $page = null;

    #[Url(as: 'device', history: true, keep: true)]
    public string $previewDevice = 'laptop';

    public bool $codeMode = false;

    public bool $aiEditPanelOpen = false;

    public bool $aiEditBusy = false;

    public string $aiEditPrompt = '';

    public function mount(WebsiteSite $websiteSite): void
    {
        $this->guardWebsiteAgent();
        $this->guardSiteAccess($websiteSite);
        $this->websiteSite = $websiteSite;
        $this->previewDevice = $this->normalizePreviewDevice($this->previewDevice);
    }

    public function updatedPreviewDevice(string $value): void
    {
        $this->previewDevice = $this->normalizePreviewDevice($value);
    }

    protected function normalizePreviewDevice(string $device): string
    {
        return in_array($device, ['laptop', 'tablet', 'mobile'], true) ? $device : 'laptop';
    }

    public function setViewMode(string $mode): void
    {
        $mode = match ($mode) {
            'preview', 'code' => $mode,
            default => 'preview',
        };

        $this->codeMode = $mode === 'code';

        if ($mode !== 'preview') {
            $this->aiEditPanelOpen = false;
        }
    }

    public function openAiEditPanel(): void
    {
        if ($this->codeMode) {
            return;
        }

        $this->aiEditPanelOpen = true;
        $this->codeMode = false;
        $this->resetErrorBag('aiEditPrompt');
    }

    public function closeAiEditPanel(): void
    {
        $this->aiEditPanelOpen = false;
        $this->resetErrorBag('aiEditPrompt');
    }

    public function applyAiEdit(WebsiteAiGenerator $generator): void
    {
        $this->guardWebsiteAgent();
        $this->guardSiteAccess($this->websiteSite);

        try {
            $this->aiEditPrompt = trim($this->aiEditPrompt);
            $this->validate([
                'aiEditPrompt' => ['required', 'string', 'min:8', 'max:2000'],
            ], [
                'aiEditPrompt.required' => __('Describe the change you want.'),
                'aiEditPrompt.min' => __('Edit prompt must be at least 8 characters.'),
                'aiEditPrompt.max' => __('Edit prompt must be 2000 characters or fewer.'),
            ]);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();
            WebsiteBuilderUi::toastError(
                $this,
                is_string($message) && $message !== '' ? $message : __('Check your edit prompt and try again.'),
                __('Edit with AI'),
            );

            return;
        }

        $user = auth()->user();
        abort_unless($user, 403);

        if (function_exists('credit_service')) {
            try {
                credit_service()->ensureCanConsume($user, 'website_builder_ai_edit');
            } catch (Throwable $exception) {
                WebsiteBuilderUi::toastError($this, $exception->getMessage(), __('Edit with AI'));

                return;
            }
        }

        $this->aiEditBusy = true;

        try {
            $stored = is_array($this->websiteSite->generated_content)
                ? $this->websiteSite->generated_content
                : [];

            $editPrompt = trim($this->aiEditPrompt);
            $beforeStored = $stored;

            $revision = $generator->reviseExistingContent($stored, $editPrompt);
            $revised = is_array($revision['stored'] ?? null) ? $revision['stored'] : [];
            $imageActions = is_array($revision['image_actions'] ?? null) ? $revision['image_actions'] : [];

            $revised = WebsiteContentForm::applyAiImageActions($revised, $imageActions);

            $siteType = (string) ($this->websiteSite->site_type ?? $this->websiteSite->name);
            $userPrompt = (string) ($revised['user_prompt'] ?? '');

            $needsAiPhotos = WebsitePromptImagePipeline::isAdminAiImagesEnabled()
                && trim($userPrompt) !== ''
                && (
                    ! empty($imageActions['regenerate_logo'])
                    || ! empty($imageActions['regenerate_hero'])
                    || ! empty($imageActions['regenerate_about'])
                    || ! empty($imageActions['regenerate_contact'])
                );

            if ($needsAiPhotos) {
                $imageSlotCount = WebsitePromptImagePipeline::plannedEditImageSlotCount($imageActions);

                if ($imageSlotCount > 0 && function_exists('credit_service')) {
                    credit_service()->ensureCanConsume(
                        $user,
                        'website_builder_ai_edit_image',
                        $imageSlotCount,
                    );
                }

                $revised = WebsitePromptImagePipeline::generateForContent(
                    $user,
                    $revised,
                    $this->websiteSite->id,
                    forAiEdit: true,
                );
            }

            $layout = is_array($revised['layout_config'] ?? null) ? $revised['layout_config'] : [];
            $servicesLayout = (string) ($layout['services'] ?? '');

            if (
                ! empty($imageActions['fill_service_images'])
                || ! empty($imageActions['regenerate_service_images'])
                || in_array($servicesLayout, ['image-cards', 'product-grid'], true)
            ) {
                $revised = WebsiteLandingAssets::enrich($revised, $siteType, $userPrompt);
            }

            $siteName = WebsiteLandingHeaderCopy::shortSiteName((string) ($revised['site_name'] ?? $this->websiteSite->name));

            WebsiteSiteRevisionService::snapshotBefore($this->websiteSite, 'ai_edit');

            $this->websiteSite->forceFill([
                'name' => $siteName !== '' ? $siteName : $this->websiteSite->name,
                'generated_content' => $revised,
            ])->save();

            $this->websiteSite->refresh();
            $this->aiEditPrompt = '';

            if (function_exists('consume_credits')) {
                consume_credits($user, 'website_builder_ai_edit', [
                    'feature' => 'website-builder.ai-edit',
                    'metadata' => [
                        'site_id' => $this->websiteSite->id,
                    ],
                ]);
            }

            $changeSummary = WebsiteContentForm::summarizeAiEditChanges($beforeStored, $revised);

            $status = match (true) {
                $needsAiPhotos && $changeSummary['ui_changed'] => __('AI updated your site layout, colors, and photos.'),
                $needsAiPhotos => __('AI updated your site, including new photos where requested.'),
                $changeSummary['ui_changed'] && $changeSummary['copy_changed'] => __('AI updated your site copy and UI (layout/colors).'),
                $changeSummary['ui_changed'] => __('AI updated your site UI (layout and colors).'),
                $changeSummary['copy_changed'] => __('AI updated your site copy.'),
                default => __('AI saved, but little changed in the preview. Try being specific: e.g. “theme surface dark, brandPrimary #2563eb, skin saas”.'),
            };

            session()->flash('status', $status);
        } catch (Throwable $exception) {
            WebsiteBuilderUi::toastError($this, $exception->getMessage(), __('Edit with AI'));
        } finally {
            $this->aiEditBusy = false;
        }
    }

    public function setCodeMode(bool $codeMode = true): void
    {
        $this->setViewMode($codeMode ? 'code' : 'preview');
    }

    public function refreshAiImagesStatus(): void
    {
        $this->websiteSite->refresh();
    }

    public bool $sectionRecoveryBusy = false;

    public function retrySection(string $slot, WebsiteStructureSectionRecovery $recovery): void
    {
        $this->guardWebsiteAgent();
        $this->guardSiteAccess($this->websiteSite);

        if (! WebsiteSectionSlots::usesSectionRecovery(is_array($this->websiteSite->generated_content) ? $this->websiteSite->generated_content : [])) {
            return;
        }

        $user = auth()->user();
        abort_unless($user, 403);

        $this->sectionRecoveryBusy = true;

        try {
            $this->websiteSite = $recovery->retry($this->websiteSite, $user, [$slot]);
            $this->websiteSite->refresh();
            session()->flash('status', __('Section regenerated successfully.'));
        } catch (Throwable $exception) {
            WebsiteBuilderUi::toastError($this, $exception->getMessage(), __('Section recovery'));
        } finally {
            $this->sectionRecoveryBusy = false;
        }
    }

    public function retryAllIncompleteSections(WebsiteStructureSectionRecovery $recovery): void
    {
        $this->guardWebsiteAgent();
        $this->guardSiteAccess($this->websiteSite);

        $stored = is_array($this->websiteSite->generated_content) ? $this->websiteSite->generated_content : [];

        if (! WebsiteSectionSlots::usesSectionRecovery($stored)) {
            return;
        }

        $user = auth()->user();
        abort_unless($user, 403);

        $this->sectionRecoveryBusy = true;

        try {
            $this->websiteSite = $recovery->retry($this->websiteSite, $user, null);
            $this->websiteSite->refresh();
            session()->flash('status', __('Incomplete sections were regenerated.'));
        } catch (Throwable $exception) {
            WebsiteBuilderUi::toastError($this, $exception->getMessage(), __('Section recovery'));
        } finally {
            $this->sectionRecoveryBusy = false;
        }
    }

    public function retryAiImages(): void
    {
        $this->guardWebsiteAgent();
        $this->guardSiteAccess($this->websiteSite);

        if (! WebsitePromptImagePipeline::isAdminAiImagesEnabled()) {
            return;
        }

        $stored = is_array($this->websiteSite->generated_content)
            ? $this->websiteSite->generated_content
            : [];

        if (($stored['ai_images_status'] ?? '') === 'completed'
            && WebsitePromptImagePipeline::landingImageSlotsComplete($stored)) {
            return;
        }

        $stored['ai_images_status'] = 'queued';
        $missingSlots = WebsitePromptImagePipeline::missingLandingImageSlotLabels($stored);
        if ($missingSlots === [] && is_array($stored['ai_images_slot_errors'] ?? null)) {
            $missingSlots = array_values(array_unique(array_filter(
                array_column($stored['ai_images_slot_errors'], 'slot'),
                static fn ($label): bool => is_string($label)
                    && WebsitePromptImageBudget::isTrackableSlotId($label),
            )));
        }

        unset(
            $stored['ai_images_error'],
            $stored['ai_images_slot_errors'],
            $stored['images_source'],
            $stored['ai_images_generated'],
            $stored['ai_images_warning'],
        );
        $stored = WebsiteStructuredLandingImages::clearLandingUrlsForSlots($stored, $missingSlots);
        $stored = WebsitePromptImagePipeline::stripPromptStockPlaceholderImages($stored);

        WebsiteSiteRevisionService::snapshotBefore($this->websiteSite, 'content_form');

        $this->websiteSite->forceFill(['generated_content' => $stored])->save();
        $this->websiteSite->refresh();

        $user = auth()->user();
        if ($user) {
            GenerateWebsiteAiImagesJob::dispatch($this->websiteSite->id, (int) $this->websiteSite->owner_user_id);
        }
    }

    public function restoreSiteRevision(int $revisionId): void
    {
        $this->guardWebsiteAgent();
        $this->guardSiteAccess($this->websiteSite);
        abort_if($revisionId < 1, 404);

        WebsiteSiteRevisionService::restore($this->websiteSite, $revisionId);
        $this->websiteSite->refresh();
        session()->flash('status', __('Site content restored from revision.'));
    }

    public function savePageSeo(string $pageKey, string $seoTitle, string $metaDescription, string $canonicalUrl): void
    {
        $this->guardWebsiteAgent();
        $this->guardSiteAccess($this->websiteSite);

        $stored = is_array($this->websiteSite->generated_content) ? $this->websiteSite->generated_content : [];
        $stored = WebsitePageSeo::ensureStructure($stored);
        abort_unless(in_array($pageKey, WebsitePageSeo::pageKeys($stored), true), 404);

        $canonicalUrl = trim($canonicalUrl);
        $errors = [];

        if (mb_strlen(trim($seoTitle)) > WebsitePageSeo::TITLE_MAX) {
            $errors[] = __('SEO title must be :max characters or fewer.', ['max' => WebsitePageSeo::TITLE_MAX]);
        }
        if (mb_strlen(trim($metaDescription)) > WebsitePageSeo::META_MAX) {
            $errors[] = __('Meta description must be :max characters or fewer.', ['max' => WebsitePageSeo::META_MAX]);
        }
        if ($canonicalUrl !== '' && (mb_strlen($canonicalUrl) > 2048 || preg_match('#^https?://#i', $canonicalUrl) !== 1 || ! WebsiteUrlInput::isValidHost((string) parse_url($canonicalUrl, PHP_URL_HOST)))) {
            $errors[] = __('Canonical URL must be a full address, for example https://yoursite.com/page.');
        }
        if ($errors !== []) {
            WebsiteBuilderUi::toastError($this, $errors[0], __('SEO'));

            return;
        }

        $patch = WebsitePageSeo::validatePatch([
            'seo_title' => $seoTitle,
            'meta_description' => $metaDescription,
            'canonical_url' => $canonicalUrl,
        ]);
        $stored['seo']['pages'][$pageKey] = array_merge(
            is_array($stored['seo']['pages'][$pageKey] ?? null) ? $stored['seo']['pages'][$pageKey] : [],
            $patch,
        );
        WebsiteSiteRevisionService::snapshotBefore($this->websiteSite, 'content_form', ['page' => $pageKey]);
        $this->websiteSite->forceFill(['generated_content' => $stored])->save();
        $this->websiteSite->refresh();
        session()->flash('status', __('SEO fields saved.'));
    }

    public function render(): View
    {
        $this->syncWebsiteAgentContext();

        $content = $this->previewContent();

        $exportHtml = WebsiteLandingHtmlExporter::forSite($this->websiteSite, $content);
        $exportPageFiles = WebsiteLandingHtmlExporter::allPagesForSite($this->websiteSite, $content);

        $stored = is_array($this->websiteSite->generated_content)
            ? $this->websiteSite->generated_content
            : [];
        $aiImagesStatus = (string) ($stored['ai_images_status'] ?? '');
        $pollAiImages = in_array($aiImagesStatus, ['queued', 'processing'], true)
            || (
                $aiImagesStatus === 'failed'
                && WebsitePromptImagePipeline::isAdminAiImagesEnabled()
                && ! WebsitePromptImagePipeline::landingImageSlotsComplete($stored)
            );

        $user = auth()->user();

        return view('appwebsitebuilder::livewire.website-site-preview', [
            'site' => $this->websiteSite,
            'content' => $content,
            'exportHtml' => $exportHtml,
            'exportPageFiles' => $exportPageFiles,
            'canExportHtml' => WebsitePlanAccess::canExportHtml($user),
            'aiImagesStatus' => $aiImagesStatus,
            'pollAiImages' => $pollAiImages,
            'aiImagesError' => (string) ($stored['ai_images_error'] ?? ''),
            'previewPage' => $this->page,
            'showSectionRecovery' => WebsiteSectionSlots::usesSectionRecovery($stored),
            'sectionManifest' => WebsiteSectionSlots::manifest($stored),
            'sectionRecoveryCounts' => WebsiteSectionSlots::summaryCounts($stored),
            'sectionGenerationStatus' => (string) ($stored['section_generation_status'] ?? ''),
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => true,
            'title' => $this->websiteSite->name,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function previewContent(): array
    {
        $stored = is_array($this->websiteSite->generated_content)
            ? $this->websiteSite->generated_content
            : [];

        $siteType = (string) ($this->websiteSite->site_type ?? $this->websiteSite->name);
        $userPrompt = (string) ($stored['user_prompt'] ?? '');

        return WebsiteLandingAssets::enrich($stored, $siteType, $userPrompt);
    }

    protected function guardWebsiteAgent(): void
    {
        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();

        abort_unless($user && $onboarding->isComplete($user), 403);
        abort_unless(in_array('website', $onboarding->enabledAgentsForProject($user), true), 403);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected function guardSiteAccess(WebsiteSite $site): void
    {
        WebsiteSiteAccess::assertCanAccessSite(auth()->user(), $site);
    }

    protected function syncWebsiteAgentContext(): void
    {
        $onboarding = app(AgencyOnboarding::class);
        $project = $onboarding->activeProject(auth()->user());

        if ($project && $project->active_agent !== 'website') {
            $project->forceFill(['active_agent' => 'website'])->save();
        }
    }
}