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
use Modules\AppWebsiteBuilder\Support\WebsiteMultiPage;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImagePipeline;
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

    public bool $editMode = false;

    public bool $aiEditPanelOpen = false;

    public bool $aiEditBusy = false;

    public string $aiEditPrompt = '';

    public string $editorPanel = 'nav';

    /** @var array<int, array{href: string, label: string}> */
    public array $navLinks = [];

    public string $siteName = '';

    public string $siteLogoUrl = '';

    public string $tagline = '';

    public string $brandPrimary = '#5b4dff';

    public string $navCtaText = '';

    public string $heroHeadline = '';

    public string $heroSubheadline = '';

    public string $heroCtaText = '';

    public string $heroImageUrl = '';

    public string $heroImageFit = 'cover';

    public string $heroImageFocal = 'center';

    public string $aboutHeadline = '';

    public string $aboutBody = '';

    public string $aboutImageUrl = '';

    public string $aboutImageFit = 'contain';

    public string $aboutImageFocal = 'center';

    public string $servicesHeadline = '';

    /** @var array<int, array{title: string, description: string, image_url: string, icon: string}> */
    public array $serviceItems = [];

    public string $highlightsHeadline = '';

    public string $highlightsSubheadline = '';

    /** @var array<int, array{title: string, description: string, image_url: string, icon: string}> */
    public array $highlightItems = [];

    public string $faqHeadline = '';

    public string $faqSubheadline = '';

    /** @var array<int, array{question: string, answer: string}> */
    public array $faqItems = [];

    public string $contactHeadline = '';

    public string $contactBody = '';

    public string $contactImageUrl = '';

    public string $contactEmail = '';

    public string $contactPhone = '';

    public string $footerTagline = '';

    public string $footerExploreHeading = '';

    public string $footerExploreSubheading = '';

    public string $footerConnectHeading = '';

    public string $footerFacebookUrl = '';

    public string $footerInstagramUrl = '';

    public string $footerLinkedinUrl = '';

    public string $footerCopyrightText = '';

    public function mount(WebsiteSite $websiteSite): void
    {
        $this->guardWebsiteAgent();
        $this->guardSiteAccess($websiteSite);
        $this->websiteSite = $websiteSite;
        $this->previewDevice = $this->normalizePreviewDevice($this->previewDevice);
        $this->hydrateFormFromSite();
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
            'preview', 'edit', 'code' => $mode,
            default => 'preview',
        };

        $this->codeMode = $mode === 'code';
        $this->editMode = $mode === 'edit';

        if ($mode !== 'preview') {
            $this->aiEditPanelOpen = false;
        }

        if ($mode === 'edit') {
            $this->editorPanel = 'nav';
            $this->hydrateFormFromSite();
        }
    }

    public function openAiEditPanel(): void
    {
        if ($this->codeMode) {
            return;
        }

        $this->aiEditPanelOpen = true;
        $this->editMode = false;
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
        try {
            $this->validate([
                'aiEditPrompt' => ['required', 'string', 'min:8', 'max:2000'],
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

            $this->websiteSite->forceFill([
                'name' => $siteName !== '' ? $siteName : $this->websiteSite->name,
                'generated_content' => $revised,
            ])->save();

            $this->websiteSite->refresh();
            $this->hydrateFormFromSite();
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

    public function setEditorPanel(string $panel): void
    {
        $allowed = ['nav', 'hero', 'about', 'services', 'highlights', 'faq', 'contact', 'footer'];
        $panel = strtolower(trim($panel));

        if (in_array($panel, $allowed, true)) {
            $this->editorPanel = $panel;
        }
    }

    public function setCodeMode(bool $codeMode = true): void
    {
        $this->setViewMode($codeMode ? 'code' : ($this->editMode ? 'edit' : 'preview'));
    }

    public function setEditMode(bool $editMode = true): void
    {
        $this->setViewMode($editMode ? 'edit' : ($this->codeMode ? 'code' : 'preview'));
    }

    public function saveContent(): void
    {
        $this->validate(WebsiteContentForm::validationRules());

        $stored = is_array($this->websiteSite->generated_content)
            ? $this->websiteSite->generated_content
            : [];

        $bodySections = WebsiteContentForm::editorBodySectionTypes($stored);

        $stored = WebsiteContentForm::toStoredContent(
            $stored,
            $this->formPayload(),
            $bodySections,
            WebsiteContentForm::editorShowsHero($stored),
        );

        $siteName = WebsiteLandingHeaderCopy::shortSiteName(trim($this->siteName));

        $this->websiteSite->forceFill([
            'name' => $siteName !== '' ? $siteName : $this->websiteSite->name,
            'generated_content' => $stored,
        ])->save();

        $this->websiteSite->refresh();
        $this->hydrateFormFromSite();

        session()->flash('status', __('Changes saved.'));
    }

    public function refreshAiImagesStatus(): void
    {
        $this->websiteSite->refresh();
    }

    public function retryAiImages(): void
    {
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
        unset(
            $stored['ai_images_error'],
            $stored['images_source'],
            $stored['hero_image_url'],
            $stored['site_logo_url'],
            $stored['ai_images_generated'],
            $stored['ai_images_warning'],
        );
        $stored = WebsitePromptImagePipeline::stripPromptStockPlaceholderImages($stored);
        $stored = $this->clearPromptAiImageUrls($stored);

        $this->websiteSite->forceFill(['generated_content' => $stored])->save();
        $this->websiteSite->refresh();

        $user = auth()->user();
        if ($user) {
            GenerateWebsiteAiImagesJob::dispatch($this->websiteSite->id, $user->id);
        }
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

        $isPromptSite = ($stored['generation_mode'] ?? '') === 'prompt'
            || (($stored['source'] ?? '') === 'ai' && filled($stored['user_prompt'] ?? null));

        $siteType = (string) ($this->websiteSite->site_type ?? $this->websiteSite->name);
        $userPrompt = (string) ($stored['user_prompt'] ?? '');
        $enrichedStored = WebsiteLandingAssets::enrich($stored, $siteType, $userPrompt);

        return view('appwebsitebuilder::livewire.website-site-preview', [
            'site' => $this->websiteSite,
            'content' => $content,
            'exportHtml' => $exportHtml,
            'exportPageFiles' => $exportPageFiles,
            'aiImagesStatus' => $aiImagesStatus,
            'pollAiImages' => $pollAiImages,
            'aiImagesError' => (string) ($stored['ai_images_error'] ?? ''),
            'enrichedStored' => $enrichedStored,
            'editorSectionOrder' => WebsiteContentForm::editorSectionOrder($enrichedStored),
            'editorPanel' => $this->editorPanel,
            'isPromptSite' => $isPromptSite,
            'previewPage' => $this->page,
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

        if ($this->editMode) {
            $stored = WebsiteContentForm::toStoredContent(
                $stored,
                $this->formPayload(),
                WebsiteContentForm::editorBodySectionTypes($stored),
                WebsiteContentForm::editorShowsHero($stored),
            );
        }

        $siteType = (string) ($this->websiteSite->site_type ?? $this->websiteSite->name);
        $userPrompt = (string) ($stored['user_prompt'] ?? '');

        return WebsiteLandingAssets::enrich($stored, $siteType, $userPrompt);
    }

    protected function hydrateFormFromSite(): void
    {
        $stored = is_array($this->websiteSite->generated_content)
            ? $this->websiteSite->generated_content
            : [];

        $siteType = (string) ($this->websiteSite->site_type ?? $this->websiteSite->name);
        $userPrompt = (string) ($stored['user_prompt'] ?? '');
        $enriched = WebsiteLandingAssets::enrich($stored, $siteType, $userPrompt);

        $form = WebsiteContentForm::fromStoredContent($enriched, (string) $this->websiteSite->name);

        $this->siteName = (string) ($form['siteName'] ?? '');
        $this->siteLogoUrl = (string) ($form['siteLogoUrl'] ?? '');
        $this->tagline = (string) ($form['tagline'] ?? '');
        $this->brandPrimary = (string) ($form['brandPrimary'] ?? '#5b4dff');
        $this->navCtaText = (string) ($form['navCtaText'] ?? '');
        $this->navLinks = is_array($form['navLinks'] ?? null) ? $form['navLinks'] : [];
        $this->heroHeadline = (string) ($form['heroHeadline'] ?? '');
        $this->heroSubheadline = (string) ($form['heroSubheadline'] ?? '');
        $this->heroCtaText = (string) ($form['heroCtaText'] ?? '');
        $this->heroImageUrl = (string) ($form['heroImageUrl'] ?? '');
        $this->heroImageFit = (string) ($form['heroImageFit'] ?? 'cover');
        $this->heroImageFocal = (string) ($form['heroImageFocal'] ?? 'center');
        $this->aboutHeadline = (string) ($form['aboutHeadline'] ?? '');
        $this->aboutBody = (string) ($form['aboutBody'] ?? '');
        $this->aboutImageUrl = (string) ($form['aboutImageUrl'] ?? '');
        $this->aboutImageFit = (string) ($form['aboutImageFit'] ?? 'contain');
        $this->aboutImageFocal = (string) ($form['aboutImageFocal'] ?? 'center');
        $this->servicesHeadline = (string) ($form['servicesHeadline'] ?? '');
        $this->serviceItems = is_array($form['serviceItems'] ?? null) ? $form['serviceItems'] : [];
        $this->highlightsHeadline = (string) ($form['highlightsHeadline'] ?? '');
        $this->highlightsSubheadline = (string) ($form['highlightsSubheadline'] ?? '');
        $this->highlightItems = is_array($form['highlightItems'] ?? null) ? $form['highlightItems'] : [];
        $this->faqHeadline = (string) ($form['faqHeadline'] ?? '');
        $this->faqSubheadline = (string) ($form['faqSubheadline'] ?? '');
        $this->faqItems = is_array($form['faqItems'] ?? null) ? $form['faqItems'] : [];
        $this->contactHeadline = (string) ($form['contactHeadline'] ?? '');
        $this->contactBody = (string) ($form['contactBody'] ?? '');
        $this->contactImageUrl = (string) ($form['contactImageUrl'] ?? '');
        $this->contactEmail = (string) ($form['contactEmail'] ?? '');
        $this->contactPhone = (string) ($form['contactPhone'] ?? '');
        $this->footerTagline = (string) ($form['footerTagline'] ?? '');
        $this->footerExploreHeading = (string) ($form['footerExploreHeading'] ?? '');
        $this->footerExploreSubheading = (string) ($form['footerExploreSubheading'] ?? '');
        $this->footerConnectHeading = (string) ($form['footerConnectHeading'] ?? '');
        $this->footerFacebookUrl = (string) ($form['footerFacebookUrl'] ?? '');
        $this->footerInstagramUrl = (string) ($form['footerInstagramUrl'] ?? '');
        $this->footerLinkedinUrl = (string) ($form['footerLinkedinUrl'] ?? '');
        $this->footerCopyrightText = (string) ($form['footerCopyrightText'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formPayload(): array
    {
        return [
            'siteName' => $this->siteName,
            'siteLogoUrl' => $this->siteLogoUrl,
            'tagline' => $this->tagline,
            'brandPrimary' => $this->brandPrimary,
            'navCtaText' => $this->navCtaText,
            'navLinks' => $this->navLinks,
            'heroHeadline' => $this->heroHeadline,
            'heroSubheadline' => $this->heroSubheadline,
            'heroCtaText' => $this->heroCtaText,
            'heroImageUrl' => $this->heroImageUrl,
            'heroImageFit' => $this->heroImageFit,
            'heroImageFocal' => $this->heroImageFocal,
            'aboutHeadline' => $this->aboutHeadline,
            'aboutBody' => $this->aboutBody,
            'aboutImageUrl' => $this->aboutImageUrl,
            'aboutImageFit' => $this->aboutImageFit,
            'aboutImageFocal' => $this->aboutImageFocal,
            'servicesHeadline' => $this->servicesHeadline,
            'serviceItems' => $this->serviceItems,
            'highlightsHeadline' => $this->highlightsHeadline,
            'highlightsSubheadline' => $this->highlightsSubheadline,
            'highlightItems' => $this->highlightItems,
            'faqHeadline' => $this->faqHeadline,
            'faqSubheadline' => $this->faqSubheadline,
            'faqItems' => $this->faqItems,
            'contactHeadline' => $this->contactHeadline,
            'contactBody' => $this->contactBody,
            'contactImageUrl' => $this->contactImageUrl,
            'contactEmail' => $this->contactEmail,
            'contactPhone' => $this->contactPhone,
            'footerTagline' => $this->footerTagline,
            'footerExploreHeading' => $this->footerExploreHeading,
            'footerExploreSubheading' => $this->footerExploreSubheading,
            'footerConnectHeading' => $this->footerConnectHeading,
            'footerFacebookUrl' => $this->footerFacebookUrl,
            'footerInstagramUrl' => $this->footerInstagramUrl,
            'footerLinkedinUrl' => $this->footerLinkedinUrl,
            'footerCopyrightText' => $this->footerCopyrightText,
        ];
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
    protected function clearPromptAiImageUrls(array $content): array
    {
        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = strtolower((string) ($section['type'] ?? ''));
            if ($type === 'hero') {
                unset($section['image_url']);
            }
            if ($type === 'about') {
                unset($section['image_url'], $section['image_url_secondary']);
            }
            if ($type === 'contact') {
                unset($section['image_url']);
            }
            $sections[$index] = $section;
        }

        unset($content['site_logo_url']);

        $content['sections'] = $sections;

        return $content;
    }

    protected function guardSiteAccess(WebsiteSite $site): void
    {
        $user = auth()->user();
        abort_unless($user && (int) $site->owner_user_id === (int) $user->id, 403);

        $onboarding = app(AgencyOnboarding::class);
        $project = $onboarding->activeProject($user);
        $projectId = $project?->id;

        if ($site->agency_project_id !== null && $projectId !== null && (int) $site->agency_project_id !== (int) $projectId) {
            abort(403);
        }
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