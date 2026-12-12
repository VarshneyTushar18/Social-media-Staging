<?php

namespace Modules\AppWebsiteBuilder\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AdminSettings\Support\OptionStore;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingHeaderCopy;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImageBudget;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImagePipeline;
use Modules\AppWebsiteBuilder\Support\WebsitePromptSuggester;
use Modules\AppWebsiteBuilder\Support\WebsiteSiteCreator;
use Modules\AppWebsiteBuilder\Support\WebsiteStructureDetector;
use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlan;
use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlanMutator;
use Modules\AppWebsiteBuilder\Support\WebsiteTemplates;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;
use Throwable;

#[Title('Add new website')]
class CreateWebsiteWizard extends Component
{
    public const AI_STEP_SITE_NAME = 2;

    public const AI_STEP_LOGO = 3;

    public const AI_STEP_DESCRIBE = 4;

    public const AI_STEP_PAGES = 5;

    protected const SITE_NAME_RULES = ['required', 'string', 'min:2', 'max:24', 'regex:/[\p{L}\p{N}]/u'];

    protected const USER_PROMPT_MAX = 4000;

    protected const LOGO_PROMPT_MAX = 500;

    protected const SITE_LOGO_URL_RULES = ['nullable', 'string', 'max:4096', 'not_regex:/^\s*(?:javascript|vbscript):/i'];

    #[Locked]
    public int $step = 1;

    /**
     * @var ''|'ai'|'template'
     */
    #[Locked]
    public string $buildPath = '';

    /**
     * Method step highlight before continuing (UI only until Next).
     *
     * @var ''|'ai'|'template'
     */
    public string $pendingBuildPath = 'ai';

    public string $siteType = '';

    public string $wizardSiteName = '';

    public string $siteLogoUrl = '';

    public string $logoPrompt = '';

    public bool $isGeneratingLogo = false;

    /**
     * @var list<string>
     */
    public array $selectedPages = [];

    /**
     * When set, the pages step lists only these keys (from describe prompt). Empty = full catalog.
     *
     * @var list<string>
     */
    #[Locked]
    public array $wizardVisiblePageKeys = [];

    /**
     * AI-detected pages and sections (prompt path only).
     *
     * @var array<string, mixed>
     */
    #[Locked]
    public array $wizardStructurePlan = [];

    #[Locked]
    public string $structureDetectInputHash = '';

    public bool $isDetectingStructure = false;

    public bool $structureDetectUsedFallback = false;

    public bool $structureConfirmed = false;

  public string $structureAddPageSlug = '';

  public string $structureAddSectionPageSlug = '';

  public string $structureAddSectionType = 'generic';

    public bool $isGenerating = false;

    public bool $isSuggestingPrompt = false;

    public bool $isSuggestingLogoPrompt = false;

    public bool $isCreatingFromTemplate = false;

    public ?string $creatingTemplateId = null;

    #[Locked]
    public ?string $previewTemplateId = null;

    /** @var array<string, mixed> */
    #[Locked]
    public array $previewTemplateContent = [];

    public string $previewTemplateName = '';

    public bool $previewContentReady = false;

    public string $userPrompt = '';

    public function mount(): void
    {
        $this->selectedPages = WebsiteWizardPagePlan::defaultSelection();
        $this->guardWebsiteAgent();
    }

    /**
     * @return list<string>
     */
    public function exampleSiteTypes(): array
    {
        return [
            __('Cleaning Service'),
            __('Beauty Salon'),
            __('E-commerce Store'),
            __('Pet Grooming'),
            __('Local Restaurant'),
        ];
    }

    public function selectBuildPath(string $path): void
    {
        abort_unless(in_array($path, ['ai', 'template'], true), 404);

        $this->pendingBuildPath = $path;
        $this->resetErrorBag('method');
    }

    public function updatedPendingBuildPath(): void
    {
        if (in_array($this->pendingBuildPath, ['ai', 'template'], true)) {
            $this->resetErrorBag('method');
        }
    }

    public function continueFromMethod(): void
    {
        if ($this->step !== 1) {
            return;
        }

        if (! in_array($this->pendingBuildPath, ['ai', 'template'], true)) {
            $this->addError('method', __('Choose how you want to create your website.'));

            return;
        }

        $this->choosePath($this->pendingBuildPath);
    }

    public function chooseAiPath(): void
    {
        $this->selectBuildPath('ai');
        $this->continueFromMethod();
    }

    public function chooseTemplatePath(): void
    {
        $this->selectBuildPath('template');
        $this->continueFromMethod();
    }

    public function choosePath(string $path): void
    {
        abort_unless(in_array($path, ['ai', 'template'], true), 404);

        $this->buildPath = $path;
        $this->step = 2;
        if ($path === 'ai') {
            $this->selectedPages = WebsiteWizardPagePlan::defaultSelection();
            $this->wizardVisiblePageKeys = [];
            $this->wizardStructurePlan = [];
            $this->structureDetectInputHash = '';
            $this->structureDetectUsedFallback = false;
            $this->structureConfirmed = false;
        }
        $this->resetErrorBag(['generate', 'userPrompt', 'siteType', 'wizardSiteName', 'logoPrompt', 'siteLogoUrl', 'suggestPrompt', 'suggestLogoPrompt', 'generateLogo']);
    }

    public function backToMethodStep(): void
    {
        $this->step = 1;
        $this->pendingBuildPath = $this->buildPath !== '' ? $this->buildPath : 'ai';
        $this->buildPath = '';
        $this->resetErrorBag(['generate', 'userPrompt', 'siteType', 'wizardSiteName', 'logoPrompt', 'siteLogoUrl', 'suggestPrompt', 'suggestLogoPrompt', 'generateLogo', 'method']);
    }

    public function continueFromSiteName(): void
    {
        abort_unless($this->buildPath === 'ai', 403);

        if ($this->step >= self::AI_STEP_LOGO) {
            return;
        }

        abort_unless($this->step === self::AI_STEP_SITE_NAME, 403);

        $this->wizardSiteName = preg_replace('/\s+/', ' ', trim($this->wizardSiteName)) ?? '';
        $this->validate([
            'wizardSiteName' => self::SITE_NAME_RULES,
        ], $this->siteNameMessages());

        $this->wizardSiteName = WebsiteLandingHeaderCopy::shortSiteName(trim($this->wizardSiteName));
        $this->step = self::AI_STEP_LOGO;
        $this->resetErrorBag();
    }

    public function backToSiteNameStep(): void
    {
        abort_unless($this->buildPath === 'ai', 403);

        $this->step = self::AI_STEP_SITE_NAME;
        $this->resetErrorBag(['generateLogo']);
    }

    public function suggestLogoPromptWithAi(WebsitePromptSuggester $suggester): void
    {
        abort_unless($this->buildPath === 'ai' && $this->step >= self::AI_STEP_LOGO, 403);

        $this->resetErrorBag('suggestLogoPrompt');

        $seed = trim($this->logoPrompt);
        $siteName = trim($this->wizardSiteName);

        if ($seed === '' && $siteName === '') {
            $this->addError('suggestLogoPrompt', __('Enter a short logo idea, or go back and set your site name.'));

            return;
        }

        if (mb_strlen($seed) > self::LOGO_PROMPT_MAX) {
            $this->addError('suggestLogoPrompt', __('Logo prompt must be :max characters or fewer.', ['max' => self::LOGO_PROMPT_MAX]));

            return;
        }

        $user = auth()->user();
        abort_unless($user, 403);

        if (function_exists('credit_service')) {
            try {
                credit_service()->ensureCanConsume($user, 'website_builder_ai_prompt_suggest');
            } catch (Throwable $exception) {
                $this->addError('suggestLogoPrompt', $exception->getMessage());

                return;
            }
        }

        $this->isSuggestingLogoPrompt = true;

        try {
            $this->logoPrompt = $suggester->suggestLogo($seed, $siteName);

            if (function_exists('consume_credits')) {
                consume_credits($user, 'website_builder_ai_prompt_suggest', [
                    'feature' => 'website-builder.logo-prompt-suggest',
                    'metadata' => [
                        'site_name' => $siteName,
                        'seed_chars' => strlen($seed),
                    ],
                ]);
            }
        } catch (Throwable $exception) {
            $this->addError('suggestLogoPrompt', $exception->getMessage());
        } finally {
            $this->isSuggestingLogoPrompt = false;
        }
    }

    public function generateWizardLogo(): void
    {
        abort_unless($this->buildPath === 'ai' && $this->step >= self::AI_STEP_LOGO, 403);

        $this->logoPrompt = trim($this->logoPrompt);
        $this->validate([
            'logoPrompt' => ['required', 'string', 'min:4', 'max:'.self::LOGO_PROMPT_MAX],
        ], [
            'logoPrompt.required' => __('Describe the logo you want to generate.'),
            'logoPrompt.min' => __('Logo prompt must be at least 4 characters.'),
            'logoPrompt.max' => __('Logo prompt must be :max characters or fewer.', ['max' => self::LOGO_PROMPT_MAX]),
        ]);

        if (! WebsitePromptImagePipeline::isAdminAiImagesEnabled()) {
            $this->addError('generateLogo', __('AI image generation is disabled. Upload a logo instead.'));

            return;
        }

        $user = auth()->user();
        abort_unless($user, 403);

        if (function_exists('credit_service')) {
            try {
                credit_service()->ensureCanConsume($user, 'website_builder_ai_image');
            } catch (Throwable $exception) {
                $this->addError('generateLogo', $exception->getMessage());

                return;
            }
        }

        $this->isGeneratingLogo = true;
        $this->resetErrorBag('generateLogo');

        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }

        try {
            $url = WebsitePromptImagePipeline::generateWizardLogo(
                $user,
                $this->wizardSiteName,
                $this->logoPrompt,
            );

            $this->siteLogoUrl = $url;
        } catch (Throwable $exception) {
            $this->addError('generateLogo', $exception->getMessage());
        } finally {
            $this->isGeneratingLogo = false;
        }
    }

    public function continueFromLogo(): void
    {
        abort_unless($this->buildPath === 'ai', 403);

        if ($this->step >= self::AI_STEP_DESCRIBE) {
            return;
        }

        abort_unless($this->step === self::AI_STEP_LOGO, 403);

        $this->step = self::AI_STEP_DESCRIBE;
        $this->resetErrorBag();
    }

    public function backToLogoStep(): void
    {
        abort_unless($this->buildPath === 'ai', 403);

        $this->step = self::AI_STEP_LOGO;
        $this->resetErrorBag();
    }

    public function continueFromDescribe(WebsiteStructureDetector $detector): void
    {
        abort_unless($this->buildPath === 'ai', 403);

        if ($this->step >= self::AI_STEP_PAGES) {
            return;
        }

        abort_unless($this->step === self::AI_STEP_DESCRIBE, 403);

        $this->userPrompt = trim($this->userPrompt);
        $this->validate([
            'userPrompt' => ['required', 'string', 'min:20', 'max:'.self::USER_PROMPT_MAX],
        ], $this->userPromptMessages());

        $prompt = trim($this->userPrompt);
        $siteName = trim($this->wizardSiteName);
        $inputHash = hash('sha256', $siteName.'|'.$prompt);

        if ($inputHash === $this->structureDetectInputHash && $this->wizardStructurePlan !== []) {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::ensureSectionIds($this->wizardStructurePlan);
            $pageKeys = WebsiteWizardPagePlan::pageKeysFromStructurePlan($this->wizardStructurePlan);
            $this->wizardVisiblePageKeys = $pageKeys;
            $this->selectedPages = $pageKeys;
            $this->step = self::AI_STEP_PAGES;
            $this->structureConfirmed = ($this->wizardStructurePlan['confirmed'] ?? false) === true;
            $this->resetErrorBag();

            return;
        }

        $user = auth()->user();
        abort_unless($user, 403);

        $this->resetErrorBag('structureDetect');
        $this->isDetectingStructure = true;
        $this->structureDetectUsedFallback = false;

        try {
            if (function_exists('credit_service')) {
                credit_service()->ensureCanConsume($user, 'website_builder_ai_structure_detect');
            }

            $plan = $detector->detect($siteName, $prompt);
            $this->wizardStructurePlan = $plan;
            $this->structureDetectInputHash = $inputHash;

            if (function_exists('consume_credits')) {
                consume_credits($user, 'website_builder_ai_structure_detect', [
                    'feature' => 'website-builder.structure-detect',
                    'metadata' => [
                        'site_name' => $siteName,
                        'prompt_chars' => strlen($prompt),
                        'page_count' => count($plan['pages'] ?? []),
                    ],
                ]);
            }
        } catch (Throwable $exception) {
            $regexPages = WebsiteWizardPagePlan::pagesStepFromPrompt($prompt);
            $fallback = WebsiteStructurePlan::fallbackFromRegexPages($siteName, $prompt, $regexPages);
            $this->wizardStructurePlan = $fallback;
            $this->structureDetectInputHash = $inputHash;
            $this->structureDetectUsedFallback = true;
            $this->addError(
                'structureDetect',
                $exception->getMessage().' '.__('Using a basic page list from your text instead.'),
            );
        } finally {
            $this->isDetectingStructure = false;
        }

        $this->wizardStructurePlan = WebsiteStructurePlanMutator::ensureSectionIds($this->wizardStructurePlan);
        $this->structureConfirmed = false;

        $pageKeys = WebsiteWizardPagePlan::pageKeysFromStructurePlan($this->wizardStructurePlan);
        $this->wizardVisiblePageKeys = $pageKeys;
        $this->selectedPages = $pageKeys;

        $this->step = self::AI_STEP_PAGES;
    }

    public function backToDescribeStep(): void
    {
        abort_unless($this->buildPath === 'ai', 403);

        $this->step = self::AI_STEP_DESCRIBE;
        $this->wizardVisiblePageKeys = [];
        $this->wizardStructurePlan = [];
        $this->structureDetectInputHash = '';
        $this->structureDetectUsedFallback = false;
        $this->structureConfirmed = false;
        $this->resetErrorBag();
    }

    public function confirmStructure(): void
    {
        abort_unless($this->buildPath === 'ai' && $this->step === self::AI_STEP_PAGES, 403);

        $this->resetErrorBag('structureConfirm');

        try {
            $confirmed = WebsiteStructurePlan::normalizeUserConfirmedPlan($this->wizardStructurePlan);
            $this->wizardStructurePlan = $confirmed;
            $this->structureConfirmed = true;
            $this->selectedPages = WebsiteStructurePlan::canonicalPageKeys($confirmed);
            $this->wizardVisiblePageKeys = $this->selectedPages;
            session()->flash('status', __('Structure confirmed. You can generate your website when ready.'));
        } catch (Throwable $exception) {
            $this->structureConfirmed = false;
            $this->addError('structureConfirm', $exception->getMessage());
        }
    }

    public function addStructurePage(): void
    {
        $this->guardStructureEditing();
        $slug = trim($this->structureAddPageSlug);
        if ($slug === '') {
            $this->addError('structureEdit', __('Choose a page to add.'));

            return;
        }

        try {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::addPage($this->wizardStructurePlan, $slug);
            $this->invalidateStructureConfirmation();
            $this->structureAddPageSlug = '';
            $this->syncSelectedPagesFromPlan();
        } catch (Throwable $exception) {
            $this->addError('structureEdit', $exception->getMessage());
        }
    }

    public function removeStructurePage(string $slug): void
    {
        $this->guardStructureEditing();

        try {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::removePage($this->wizardStructurePlan, $slug);
            $this->invalidateStructureConfirmation();
            $this->syncSelectedPagesFromPlan();
        } catch (Throwable $exception) {
            $this->addError('structureEdit', $exception->getMessage());
        }
    }

    public function updateStructurePageName(string $slug, string $name): void
    {
        $this->guardStructureEditing();

        if (! $this->structureTextIsValid($name, 80, true)) {
            return;
        }

        try {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::updatePageField($this->wizardStructurePlan, $slug, 'name', $name);
            $this->invalidateStructureConfirmation();
        } catch (Throwable $exception) {
            $this->addError('structureEdit', $exception->getMessage());
        }
    }

    public function updateStructurePageDescription(string $slug, string $description): void
    {
        $this->guardStructureEditing();

        if (! $this->structureTextIsValid($description, 500)) {
            return;
        }

        try {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::updatePageField($this->wizardStructurePlan, $slug, 'description', $description);
            $this->invalidateStructureConfirmation();
        } catch (Throwable $exception) {
            $this->addError('structureEdit', $exception->getMessage());
        }
    }

    public function addStructureSection(): void
    {
        $this->guardStructureEditing();
        $pageSlug = trim($this->structureAddSectionPageSlug);
        $type = trim($this->structureAddSectionType) !== '' ? trim($this->structureAddSectionType) : 'generic';

        if ($pageSlug === '') {
            $this->addError('structureEdit', __('Choose a page for the new section.'));

            return;
        }

        $this->addStructureSectionOnPage($pageSlug, $type);
    }

    public function addStructureSectionOnPage(string $pageSlug, string $sectionType): void
    {
        $this->guardStructureEditing();
        $pageSlug = trim($pageSlug);
        $sectionType = strtolower(trim($sectionType));

        if ($pageSlug === '' || $sectionType === '') {
            $this->addError('structureEdit', __('Choose a valid section to add.'));

            return;
        }

        try {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::addSection(
                $this->wizardStructurePlan,
                $pageSlug,
                $sectionType,
            );
            $this->invalidateStructureConfirmation();
            $this->resetErrorBag('structureEdit');
        } catch (Throwable $exception) {
            $this->addError('structureEdit', $exception->getMessage());
        }
    }

    public function addStructurePageBySlug(string $slug): void
    {
        $this->guardStructureEditing();
        $slug = trim($slug);

        if ($slug === '') {
            return;
        }

        $this->structureAddPageSlug = $slug;
        $this->addStructurePage();
    }

    public function removeStructureSection(string $pageSlug, string $sectionId): void
    {
        $this->guardStructureEditing();

        try {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::removeSection($this->wizardStructurePlan, $pageSlug, $sectionId);
            $this->invalidateStructureConfirmation();
        } catch (Throwable $exception) {
            $this->addError('structureEdit', $exception->getMessage());
        }
    }

    public function updateStructureSectionName(string $pageSlug, string $sectionId, string $name): void
    {
        $this->guardStructureEditing();

        if (! $this->structureTextIsValid($name, 120, true)) {
            return;
        }

        try {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::updateSectionField(
                $this->wizardStructurePlan,
                $pageSlug,
                $sectionId,
                'name',
                $name,
            );
            $this->invalidateStructureConfirmation();
        } catch (Throwable $exception) {
            $this->addError('structureEdit', $exception->getMessage());
        }
    }

    public function updateStructureSectionDescription(string $pageSlug, string $sectionId, string $description): void
    {
        $this->guardStructureEditing();

        if (! $this->structureTextIsValid($description, 500)) {
            return;
        }

        try {
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::updateSectionField(
                $this->wizardStructurePlan,
                $pageSlug,
                $sectionId,
                'description',
                $description,
            );
            $this->invalidateStructureConfirmation();
        } catch (Throwable $exception) {
            $this->addError('structureEdit', $exception->getMessage());
        }
    }

    /**
     * @return array<string, string>
     */
    protected function siteNameMessages(): array
    {
        return [
            'wizardSiteName.required' => __('Enter a site name.'),
            'wizardSiteName.min' => __('Site name must be at least 2 characters.'),
            'wizardSiteName.max' => __('Site name must be 24 characters or fewer.'),
            'wizardSiteName.regex' => __('Site name must include letters or numbers.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function userPromptMessages(): array
    {
        return [
            'userPrompt.required' => __('Describe your website.'),
            'userPrompt.min' => __('Your prompt must be at least 20 characters.'),
            'userPrompt.max' => __('Your prompt must be :max characters or fewer.', ['max' => self::USER_PROMPT_MAX]),
        ];
    }

    protected function structureTextIsValid(string $value, int $max, bool $required = false): bool
    {
        $value = trim($value);

        if ($required && $value === '') {
            $this->addError('structureEdit', __('Name cannot be empty.'));

            return false;
        }

        if (mb_strlen($value) > $max) {
            $this->addError('structureEdit', __('Keep this under :max characters.', ['max' => $max]));

            return false;
        }

        return true;
    }

    protected function guardStructureEditing(): void
    {
        abort_unless($this->buildPath === 'ai' && $this->step === self::AI_STEP_PAGES, 403);
    }

    protected function invalidateStructureConfirmation(): void
    {
        $this->structureConfirmed = false;
        if (is_array($this->wizardStructurePlan)) {
            unset($this->wizardStructurePlan['confirmed'], $this->wizardStructurePlan['confirmed_at']);
            $this->wizardStructurePlan = WebsiteStructurePlanMutator::adoptStructureAsUserChoices($this->wizardStructurePlan);
        }
    }

    protected function syncSelectedPagesFromPlan(): void
    {
        $this->selectedPages = WebsiteStructurePlan::canonicalPageKeys($this->wizardStructurePlan);
        $this->wizardVisiblePageKeys = $this->selectedPages;
    }

    public function continueFromType(): void
    {
        abort_unless($this->buildPath === 'template', 403);

        $this->siteType = preg_replace('/\s+/', ' ', trim($this->siteType)) ?? '';
        $this->validate([
            'siteType' => ['required', 'string', 'min:2', 'max:120'],
        ], [
            'siteType.required' => __('Enter a website type.'),
            'siteType.min' => __('Website type must be at least 2 characters.'),
            'siteType.max' => __('Website type must be 120 characters or fewer.'),
        ]);

        if (! WebsiteTemplates::supportsTemplateCatalog(trim($this->siteType))) {
            $this->addError('siteType', __('Templates not available. Pick an example below.'));

            return;
        }

        $this->step = 3;
        $this->resetErrorBag('generate');
        $this->bootTemplateCardPreviews();
    }

    public function selectSiteTypeExample(string $example): void
    {
        abort_unless($this->buildPath === 'template', 403);
        abort_if(mb_strlen(trim($example)) > 120, 422);

        $this->siteType = trim($example);
        $this->resetErrorBag('siteType');
        $this->syncTemplateWizardStep();
    }

    public function backToTypeStep(): void
    {
        $this->step = 2;
        $this->resetErrorBag(['generate', 'userPrompt']);
    }

    public function updatedSiteType(): void
    {
        $this->resetErrorBag('siteType');

        if (mb_strlen(trim($this->siteType)) > 120) {
            $this->addError('siteType', __('Website type must be 120 characters or fewer.'));

            return;
        }

        $this->syncTemplateWizardStep();
    }

    protected function syncTemplateWizardStep(): void
    {
        if ($this->buildPath !== 'template') {
            return;
        }

        $type = trim($this->siteType);

        if ($type !== ''
            && WebsiteTemplates::supportsTemplateCatalog($type)
            && WebsiteTemplates::catalogFor($type) !== []) {
            $this->step = 3;
            $this->bootTemplateCardPreviews();

            return;
        }

        if ($this->step === 3 && ($type === '' || ! WebsiteTemplates::supportsTemplateCatalog($type))) {
            $this->step = 2;
        }
    }

    protected function bootTemplateCardPreviews(): void
    {
        $this->js(<<<'JS'
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    window.TemplateCardPreview?.scheduleBoot?.(true);
                });
            });
        JS);
    }

    public function updatedUserPrompt(): void
    {
        $this->resetErrorBag('suggestPrompt');
    }

    public function updatedSelectedPages(): void
    {
        $this->selectedPages = WebsiteWizardPagePlan::normalizeSelection(
            is_array($this->selectedPages) ? $this->selectedPages : [],
        );
    }

    public function suggestPromptWithAi(WebsitePromptSuggester $suggester): void
    {
        abort_unless($this->buildPath === 'ai' && $this->step >= self::AI_STEP_DESCRIBE, 403);

        $this->resetErrorBag('suggestPrompt');

        $seed = trim($this->userPrompt);
        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();
        $project = $onboarding->activeProject($user);
        $projectName = $this->wizardSiteName !== '' ? $this->wizardSiteName : ($project?->name ?? '');

        if ($seed === '') {
            $this->addError('suggestPrompt', __('Enter a short idea about your business in the box below.'));

            return;
        }

        if (strlen($seed) < 3) {
            $this->addError('suggestPrompt', __('Enter at least a few characters about your business.'));

            return;
        }

        if (mb_strlen($seed) > self::USER_PROMPT_MAX) {
            $this->addError('suggestPrompt', __('Your prompt must be :max characters or fewer.', ['max' => self::USER_PROMPT_MAX]));

            return;
        }

        abort_unless($user, 403);

        if (function_exists('credit_service')) {
            try {
                credit_service()->ensureCanConsume($user, 'website_builder_ai_prompt_suggest');
            } catch (Throwable $exception) {
                $this->addError('suggestPrompt', $exception->getMessage());

                return;
            }
        }

        $this->isSuggestingPrompt = true;

        try {
            $this->userPrompt = $suggester->suggest($seed, (string) $projectName);

            if (function_exists('consume_credits')) {
                consume_credits($user, 'website_builder_ai_prompt_suggest', [
                    'feature' => 'website-builder.prompt-suggest',
                    'metadata' => [
                        'project_id' => $project?->id,
                        'seed_chars' => strlen($seed),
                    ],
                ]);
            }
        } catch (Throwable $exception) {
            $this->addError('suggestPrompt', $exception->getMessage());
        } finally {
            $this->isSuggestingPrompt = false;
        }
    }

    public function generateFromUserPrompt(WebsiteSiteCreator $creator): void
    {
        abort_unless($this->buildPath === 'ai' && $this->step === self::AI_STEP_PAGES, 403);

        $this->wizardSiteName = preg_replace('/\s+/', ' ', trim($this->wizardSiteName)) ?? '';
        $this->userPrompt = trim($this->userPrompt);
        $this->siteLogoUrl = trim($this->siteLogoUrl);
        $this->logoPrompt = trim($this->logoPrompt);
        $this->resetErrorBag('generate');

        try {
            $this->validate([
                'wizardSiteName' => self::SITE_NAME_RULES,
                'userPrompt' => ['required', 'string', 'min:20', 'max:'.self::USER_PROMPT_MAX],
                'siteLogoUrl' => self::SITE_LOGO_URL_RULES,
                'logoPrompt' => ['nullable', 'string', 'max:'.self::LOGO_PROMPT_MAX],
                'selectedPages' => ['array', 'max:50'],
                'selectedPages.*' => ['string', 'max:80'],
            ], array_merge($this->siteNameMessages(), $this->userPromptMessages(), [
                'siteLogoUrl.max' => __('Logo address is too long. Upload the logo again.'),
                'siteLogoUrl.not_regex' => __('Choose a valid logo image.'),
                'logoPrompt.max' => __('Logo prompt must be :max characters or fewer.', ['max' => self::LOGO_PROMPT_MAX]),
            ]));
        } catch (ValidationException $exception) {
            $this->resetErrorBag();
            $this->addError('generate', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $prompt = trim($this->userPrompt);
        $type = WebsiteTemplates::inferPromptSiteProfile($prompt)['label'];

        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();
        $project = $onboarding->activeProject($user);

        if ($this->wizardStructurePlan === []) {
            $this->addError('generate', __('No page structure detected. Go back and try again.'));

            return;
        }

        $this->resetErrorBag('structureConfirm');

        try {
            $confirmed = WebsiteStructurePlan::normalizeUserConfirmedPlan($this->wizardStructurePlan);
            $this->wizardStructurePlan = $confirmed;
            $this->structureConfirmed = true;
            $this->selectedPages = WebsiteStructurePlan::canonicalPageKeys($confirmed);
            $this->wizardVisiblePageKeys = $this->selectedPages;
        } catch (Throwable $exception) {
            $this->structureConfirmed = false;
            $this->addError('structureConfirm', $exception->getMessage());
            $this->addError('generate', __('Could not confirm your structure. Check page names and try again.'));

            return;
        }

        $structurePlan = $this->wizardStructurePlan;
        $selectedPages = WebsiteStructurePlan::canonicalPageKeys($structurePlan);

        $this->generateWithAi($creator, $user, $project, $type, $prompt, [
            'site_name' => $this->wizardSiteName,
            'site_logo_url' => trim($this->siteLogoUrl),
            'logo_prompt' => trim($this->logoPrompt),
            'selected_pages' => $selectedPages,
            'structure_plan' => $structurePlan,
        ]);
    }

    public function openTemplatePreview(string $templateId): void
    {
        abort_unless($this->buildPath === 'template', 403);

        $template = WebsiteTemplates::find($templateId);

        if ($template === null) {
            return;
        }

        if ($this->previewTemplateId === $templateId && $this->previewContentReady) {
            return;
        }

        $this->previewTemplateId = $templateId;
        $this->previewTemplateName = (string) ($template['name'] ?? '');
        $this->previewTemplateContent = [];
        $this->previewContentReady = false;
    }

    public function loadPreviewTemplateContent(): void
    {
        $templateId = (string) ($this->previewTemplateId ?? '');

        if ($templateId === '' || $this->previewContentReady) {
            return;
        }

        if (WebsiteTemplates::find($templateId) === null) {
            $this->closeTemplatePreview();

            return;
        }

        $type = trim($this->siteType);

        if ($type === '') {
            $this->closeTemplatePreview();

            return;
        }

        $this->previewTemplateContent = WebsiteTemplates::buildContent($templateId, $type);
        $this->previewContentReady = true;
    }

    public function closeTemplatePreview(): void
    {
        $this->previewTemplateId = null;
        $this->previewTemplateContent = [];
        $this->previewTemplateName = '';
        $this->previewContentReady = false;
    }

    public function usePreviewedTemplate(WebsiteSiteCreator $creator): void
    {
        $templateId = (string) ($this->previewTemplateId ?? '');

        if ($templateId === '') {
            return;
        }

        $this->selectTemplate($templateId, $creator);
    }

    public function selectTemplate(string $templateId, WebsiteSiteCreator $creator): void
    {
        abort_unless($this->buildPath === 'template', 403);

        $type = trim($this->siteType);
        abort_if($type === '', 403);

        abort_unless(WebsiteTemplates::find($templateId) !== null, 404);
        abort_unless(WebsiteTemplates::isAllowedForSiteType($templateId, $type), 403);

        if (! Schema::hasTable('website_sites')) {
            $this->addError('generate', __('Website storage is not ready. Run database migrations.'));

            return;
        }

        $this->resetErrorBag('generate');
        $this->isCreatingFromTemplate = true;
        $this->creatingTemplateId = $templateId;

        try {
            $onboarding = app(AgencyOnboarding::class);
            $user = auth()->user();
            $project = $onboarding->activeProject($user);

            $site = $creator->createFromTemplate($user, $project, $type, $templateId);

            $this->redirectRoute('portal.agents.website.sites.preview', ['websiteSite' => $site->id], navigate: true);
        } catch (Throwable $exception) {
            $this->addError('generate', $exception->getMessage());
        } finally {
            $this->isCreatingFromTemplate = false;
            $this->creatingTemplateId = null;
        }
    }

    public function render(): View
    {
        $this->syncWebsiteAgentContext();

        $project = app(AgencyOnboarding::class)->activeProject(auth()->user());

        return view('appwebsitebuilder::livewire.create-website-wizard', [
            'examples' => $this->exampleSiteTypes(),
            'projectName' => $project?->name ?? __('Project'),
            'templates' => WebsiteTemplates::catalogFor($this->siteType),
            'templateCategory' => WebsiteTemplates::resolveCategory($this->siteType),
            'aiImagesEnabled' => WebsitePromptImagePipeline::isAdminAiImagesEnabled(),
            'wizardPageOptions' => WebsiteWizardPagePlan::visiblePageOptions($this->wizardVisiblePageKeys),
            'wizardPagesFromPrompt' => true,
            'wizardStructurePlan' => $this->wizardStructurePlan,
            'structureConfirmed' => $this->structureConfirmed,
            'structureAddablePages' => WebsiteStructurePlanMutator::addablePages($this->wizardStructurePlan),
            'structureDetectUsedFallback' => $this->structureDetectUsedFallback,
            'isDetectingStructure' => $this->isDetectingStructure,
            'aiStepSiteName' => self::AI_STEP_SITE_NAME,
            'aiStepLogo' => self::AI_STEP_LOGO,
            'aiStepDescribe' => self::AI_STEP_DESCRIBE,
            'aiStepPages' => self::AI_STEP_PAGES,
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => $this->buildPath === 'template' && $this->step === 3,
            'title' => __('Add new website'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $wizardContext
     */
    protected function generateWithAi(
        WebsiteSiteCreator $creator,
        $user,
        $project,
        string $type,
        string $userPrompt,
        array $wizardContext = [],
    ): void {
        $this->resetErrorBag('generate');

        if (! Schema::hasTable('website_sites')) {
            $this->addError('generate', __('Website storage is not ready. Run database migrations.'));

            return;
        }

        $options = app(OptionStore::class);
        if ((string) $options->get('ai_content_status', '1') !== '1') {
            $this->addError('generate', __('AI content generation is disabled. Ask your administrator to enable Content under AI Settings.'));

            return;
        }

        try {
            if (function_exists('credit_service')) {
                credit_service()->ensureCanConsume($user, 'website_builder_ai_generate');
            }
        } catch (Throwable $exception) {
            $this->addError('generate', $exception->getMessage());

            return;
        }

        $this->isGenerating = true;

        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(600);
            }

            if (WebsitePromptImagePipeline::isAdminAiImagesEnabled() && function_exists('credit_service')) {
                $structurePlan = is_array($wizardContext['structure_plan'] ?? null)
                    ? $wizardContext['structure_plan']
                    : null;
                $preflight = array_merge($wizardContext, [
                    'user_prompt' => $userPrompt,
                ]);
                $remainingImages = WebsitePromptImageBudget::preflightCreditCount($preflight, $structurePlan);
                if ($remainingImages > 0) {
                    credit_service()->ensureCanConsume(
                        $user,
                        'website_builder_ai_image',
                        $remainingImages,
                    );
                }
            }

            $site = $creator->createWithAi($user, $project, $type, array_merge([
                'user_prompt' => $userPrompt,
            ], $wizardContext));

            $site->refresh();

            if (function_exists('consume_credits')) {
                consume_credits($user, 'website_builder_ai_generate', [
                    'feature' => 'website-builder.generate',
                    'metadata' => [
                        'site_id' => $site->id,
                        'site_type' => $type,
                        'user_prompt_chars' => strlen($userPrompt),
                    ],
                ]);
            }

            if (WebsitePromptImagePipeline::isAdminAiImagesEnabled()) {
                $stored = is_array($site->generated_content) ? $site->generated_content : [];
                $imageStatus = (string) ($stored['ai_images_status'] ?? '');
                $imagesDone = $imageStatus === 'completed'
                    && WebsitePromptImagePipeline::landingImageSlotsComplete($stored);

                $flashMessage = match (true) {
                    $imagesDone => __('Your website is ready with AI-generated images.'),
                    in_array($imageStatus, ['queued', 'processing'], true) => __('Your website draft is saved. AI photos are still generating — the preview will update automatically.'),
                    $imageStatus === 'failed' => __('Your website text and layout are ready. AI photos did not finish — open preview and use Retry AI images, or wait a moment for the background job.'),
                    default => __('Your website draft is ready. Some AI photos may still be processing — check the preview.'),
                };

                session()->flash('status', $flashMessage);
            }

            $this->redirectRoute('portal.agents.website.sites.preview', ['websiteSite' => $site->id], navigate: false);
        } catch (Throwable $exception) {
            $this->addError('generate', $exception->getMessage());
        } finally {
            $this->isGenerating = false;
        }
    }

    protected function guardWebsiteAgent(): void
    {
        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();

        abort_unless($user && $onboarding->isComplete($user), 403);
        abort_unless(in_array('website', $onboarding->enabledAgentsForProject($user), true), 403);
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