<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Http;
use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;
use RuntimeException;
use Throwable;

class WebsiteAiGenerator
{
    /** @var array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float} */
    protected array $chatUsageAccumulator = [];

    public function __construct(
        protected OptionStore $options,
    ) {}

    protected function resetChatUsageTracking(): void
    {
        $this->chatUsageAccumulator = function_exists('ai_usage_empty')
            ? ai_usage_empty()
            : ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0, 'estimated_cost' => 0.0];
    }

    /**
     * @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float}
     */
    protected function pullChatUsageMetrics(): array
    {
        $metrics = $this->chatUsageAccumulator;
        $this->resetChatUsageTracking();

        return $metrics;
    }

    /**
     * @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float}
     */
    public function pullAccumulatedChatUsage(): array
    {
        return $this->pullChatUsageMetrics();
    }

    protected function recordOpenAiChatUsage(array $body, string $model): void
    {
        if (! function_exists('ai_usage_from_openai_chat') || ! function_exists('ai_usage_merge')) {
            return;
        }

        $this->chatUsageAccumulator = ai_usage_merge(
            $this->chatUsageAccumulator,
            ai_usage_from_openai_chat($body, $model),
        );
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function generate(string $siteType, array $context = []): array
    {
        if ((string) $this->options->get('ai_content_status', '1') !== '1') {
            throw new RuntimeException(__('AI content generation is disabled. Enable Content under Admin → AI Settings to generate websites from a prompt.'));
        }

        $provider = (string) $this->options->get('ai_content_provider', 'openai');
        $model = (string) $this->options->get('ai_content_model', 'gpt-4o-mini');
        $startedAt = microtime(true);
        $hasUserPrompt = trim((string) ($context['user_prompt'] ?? '')) !== '';
        $this->resetChatUsageTracking();

        try {
            $result = match ($provider) {
                'openai' => $this->generateWithOpenAi($siteType, $model, $context),
                default => throw new RuntimeException(__('Website AI generation currently supports OpenAI as the content provider. Set AI Settings → content provider to OpenAI.')),
            };

            if (function_exists('log_ai_usage')) {
                log_ai_usage(array_merge([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.generate',
                    'status' => 'success',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'metadata' => [
                        'site_type' => $siteType,
                        'has_user_prompt' => $hasUserPrompt,
                    ],
                ], $this->pullChatUsageMetrics()));
            }

            return $result;
        } catch (Throwable $exception) {
            if (function_exists('log_ai_usage')) {
                log_ai_usage([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.generate',
                    'status' => 'error',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'error_message' => $exception->getMessage(),
                    'metadata' => [
                        'site_type' => $siteType,
                    ],
                ]);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    protected function generateWithOpenAi(string $siteType, string $model, array $context): array
    {
        $apiKey = trim((string) $this->options->get('ai_openai_api_key', ''));
        $baseUrl = rtrim((string) $this->options->get('ai_openai_url', 'https://api.openai.com/v1'), '/');

        if ($apiKey === '') {
            throw new RuntimeException(__('OpenAI API key is missing. Add it under Settings → AI Settings in the admin panel.'));
        }

        $projectName = (string) ($context['project_name'] ?? '');
        $brandTone = (string) ($context['brand_tone'] ?? 'professional');
        $ownerPrompt = trim((string) ($context['user_prompt'] ?? ''));
        $promptMode = $ownerPrompt !== '';

        $userPrompt = $this->buildUserPrompt($siteType, $projectName, $brandTone, $ownerPrompt);

        $decoded = $this->requestJson($apiKey, $baseUrl, $model, $userPrompt, 0.75);

        if ($promptMode && ! WebsiteAiLayout::isComplete(is_array($decoded['layout'] ?? null) ? $decoded['layout'] : [])) {
            $retryPrompt = $userPrompt."\n\n"
                .'Your previous JSON was missing a complete "layout" object (every layout key and layout.sections) or "theme" object. '
                .'Return the full JSON again with complete layout and theme matching the owner brief.';

            $decoded = $this->requestJson($apiKey, $baseUrl, $model, $retryPrompt, 0.55);
        }

        if (! is_array($decoded)) {
            throw new RuntimeException(__('AI returned an invalid website structure. Try again.'));
        }

        $layoutInput = is_array($decoded['layout'] ?? null) ? $decoded['layout'] : [];
        $wizardSiteName = WebsiteLandingHeaderCopy::shortSiteName(trim((string) ($context['wizard_site_name'] ?? '')));
        $varietySeed = bin2hex(random_bytes(8));

        $themeFromAi = is_array($decoded['theme'] ?? null) ? $decoded['theme'] : [];
        $brandColors = WebsiteBrandPalette::resolve(
            $ownerPrompt,
            $siteType,
            $wizardSiteName,
            (string) ($decoded['brand_primary'] ?? ''),
            (string) ($themeFromAi['brand_secondary'] ?? ''),
            $varietySeed,
        );

        $payload = [
            'site_name' => $wizardSiteName !== '' ? $wizardSiteName : (string) ($decoded['site_name'] ?? $siteType),
            'tagline' => (string) ($decoded['tagline'] ?? ''),
            'nav_cta_text' => WebsiteLandingHeaderCopy::shortNavCta(trim((string) ($decoded['nav_cta_text'] ?? ''))),
            'brand_primary' => $brandColors['primary'],
            'brand_palette_category' => $brandColors['category'],
            'hero_image_query' => (string) ($decoded['hero_image_query'] ?? $siteType),
            'hero_image_alt' => (string) ($decoded['hero_image_alt'] ?? ''),
            'site_logo_query' => trim((string) ($decoded['site_logo_query'] ?? '')),
            'sections' => is_array($decoded['sections'] ?? null) ? $decoded['sections'] : [],
            'source' => 'ai',
            'generation_mode' => $promptMode ? 'prompt' : 'ai',
        ];

        if ($promptMode) {
            $payload['user_prompt'] = $ownerPrompt;
        }

        $promptOnly = ($context['prompt_only'] ?? false) === true;
        $owner = $context['user'] ?? null;
        $deferAiImages = ($context['defer_ai_images'] ?? false) === true;
        $runAiImages = $promptMode
            && $promptOnly
            && $owner instanceof User
            && WebsitePromptImagePipeline::isAdminAiImagesEnabled()
            && ! $deferAiImages;

        if ($promptMode && $promptOnly && WebsitePromptImagePipeline::isAdminAiImagesEnabled()) {
            $payload['use_ai_images'] = true;
            $payload['landing_images_mode'] = 'ai';

            if ($deferAiImages) {
                $payload['ai_images_deferred'] = true;
            }
        }

        if ($promptMode && $promptOnly && ! WebsitePromptImagePipeline::isAdminAiImagesEnabled()) {
            $payload['landing_images_mode'] = 'none';
        }

        if ($runAiImages) {
            $payload['use_ai_images'] = true;
            $payload['generation_mode'] = 'prompt';
        }

        $payload['layout_variety_seed'] = $varietySeed;
        $payload['layout_config'] = WebsiteAiLayout::resolve($layoutInput, $siteType, $ownerPrompt, $varietySeed);
        $themeInput = is_array($decoded['theme'] ?? null) ? $decoded['theme'] : [];
        $themeInput['brand_secondary'] = $brandColors['secondary'];
        $payload['theme'] = WebsiteAiTheme::resolve(
            $themeInput,
            $ownerPrompt,
            (string) $payload['brand_primary'],
            '',
            $varietySeed,
        );
        $payload['generation_mode'] = $promptMode ? 'prompt' : 'ai';

        if ($promptMode) {
            $payload['user_prompt'] = $ownerPrompt;
            $payload = WebsiteThemeTokens::freezeOnContent($payload);
        }

        $enriched = WebsiteLandingAssets::enrich($payload, $siteType, $ownerPrompt);

        if ($runAiImages) {
            $enriched = WebsitePromptImagePipeline::generateForContent($owner, $enriched);
        }

        return $enriched;
    }

    protected function buildUserPrompt(string $siteType, string $projectName, string $brandTone, string $ownerPrompt): string
    {
        return implode("\n", array_filter([
            'Create a single-page business landing page driven entirely by the owner brief below — not by any template gallery.',
            'Site label (short taxonomy hint only — do not use as site_name unless it matches the brief): '.$siteType.'.',
            'site_name must match the owner brief (brand/business name). Never output unrelated gallery labels (e.g. Pet Grooming) when the brief is another industry.',
            'site_name must be a short brand label only: 1–3 words, max 24 characters (e.g. "TechShield IT" or "Nova IT" — never a full sentence like "IT Services Company for Businesses").',
            'nav_cta_text: optional 1–3 words for the header button only (e.g. "Contact us", "Get quote") — never a long sentence.',
            $projectName !== '' ? 'Business / project name: '.$projectName.'.' : null,
            'Brand tone: '.$brandTone.'.',
            $ownerPrompt !== '' ? "OWNER BRIEF (copy, layout, theme, and images must follow this):\n".$ownerPrompt : null,
            'Return JSON with keys: site_name, tagline, nav_cta_text, brand_primary (hex), brand_secondary (hex in theme object), site_logo_query (4-8 english words: abstract brand emblem for header — industry symbol, no words), hero_image_query (4-8 english words matching owner industry — never unrelated food/restaurant unless brief is food), hero_image_alt, layout, theme, sections.',
            WebsiteBrandPalette::promptInstructions(),
            'Sections array must include exactly one of each type in any order: hero, about, services, highlights, faq, contact.',
            'Each section needs a "type" field matching its role.',
            'hero: headline, subheadline, cta_text (short button label, max 4 words / 40 characters — not a marketing sentence).',
            'about: headline, body, image_query (3-6 english words — must match owner industry, e.g. furniture showroom not food).',
            'contact: headline, body, email_placeholder, phone_placeholder, image_query (3-6 english words for contact background — same industry as brief).',
            'services: headline, items array of 3 objects with title, description, icon (fontawesome 6 solid without fa- prefix) — icons only, no service photos.',
            'highlights: headline, subheadline, items array of 6 objects with title, description, icon — icons only.',
            'faq: headline, subheadline, items array of 3–4 objects with question, answer.',
            $ownerPrompt !== '' ? 'Every image_query must reflect the owner brief — not generic stock labels.' : null,
            WebsiteAiLayout::promptInstructions(),
            'Write compelling marketing copy for a public landing page.',
        ]));
    }

    /**
     * Shared OpenAI JSON chat call (structure + section generation, tests).
     *
     * @return array<string, mixed>
     */
    public function requestOpenAiJson(string $systemPrompt, string $userPrompt, float $temperature = 0.6): array
    {
        if ((string) $this->options->get('ai_content_status', '1') !== '1') {
            throw new RuntimeException(__('AI content generation is disabled.'));
        }

        $provider = (string) $this->options->get('ai_content_provider', 'openai');
        if ($provider !== 'openai') {
            throw new RuntimeException(__('Website AI generation currently supports OpenAI as the content provider.'));
        }

        $model = (string) $this->options->get('ai_content_model', 'gpt-4o-mini');
        $apiKey = trim((string) $this->options->get('ai_openai_api_key', ''));
        $baseUrl = rtrim((string) $this->options->get('ai_openai_url', 'https://api.openai.com/v1'), '/');

        if ($apiKey === '') {
            throw new RuntimeException(__('OpenAI API key is missing.'));
        }

        $observability = WebsiteGenerationObservability::current();
        if ($observability !== null) {
            $observability->incrementShellAiRequest();
            $observability->incrementSectionAiRequest();
        }

        $verify = is_file(storage_path('ssl/cacert.pem'))
            ? (realpath(storage_path('ssl/cacert.pem')) ?: storage_path('ssl/cacert.pem'))
            : true;

        $response = Http::timeout(120)
            ->withOptions(['verify' => $verify])
            ->withToken($apiKey)
            ->acceptJson()
            ->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'temperature' => $temperature,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if (! $response->successful()) {
            $message = (string) data_get($response->json(), 'error.message', $response->body());

            throw new RuntimeException($message !== '' ? $message : __('OpenAI request failed.'));
        }

        $body = (array) $response->json();
        $this->recordOpenAiChatUsage($body, $model);

        $content = (string) data_get($body, 'choices.0.message.content', '');
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new RuntimeException(__('AI returned invalid JSON.'));
        }

        return $decoded;
    }

    /**
     * @return array<string, mixed>
     */
    protected function requestJson(string $apiKey, string $baseUrl, string $model, string $userPrompt, float $temperature): array
    {
        $verify = is_file(storage_path('ssl/cacert.pem'))
            ? (realpath(storage_path('ssl/cacert.pem')) ?: storage_path('ssl/cacert.pem'))
            : true;

        $response = Http::timeout(120)
            ->withOptions(['verify' => $verify])
            ->withToken($apiKey)
            ->acceptJson()
            ->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'temperature' => $temperature,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a landing-page designer. Return valid JSON only. No markdown. Never reference template gallery names or ids.',
                    ],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if (! $response->successful()) {
            $message = (string) data_get($response->json(), 'error.message', $response->body());

            throw new RuntimeException($message !== '' ? $message : __('OpenAI request failed.'));
        }

        $body = (array) $response->json();
        $this->recordOpenAiChatUsage($body, $model);

        $content = (string) data_get($body, 'choices.0.message.content', '');
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new RuntimeException(__('AI returned an invalid website structure. Try again.'));
        }

        return $decoded;
    }

    /**
     * Revise landing content from natural-language instructions (same surface as manual editor + layout/theme/images).
     *
     * @param  array<string, mixed>  $stored
     * @return array{stored: array<string, mixed>, image_actions: array<string, mixed>}
     */
    public function reviseExistingContent(array $stored, string $editInstruction): array
    {
        if ((string) $this->options->get('ai_content_status', '1') !== '1') {
            throw new RuntimeException(__('AI content generation is disabled. Enable Content under Admin → AI Settings.'));
        }

        $instruction = trim($editInstruction);

        if ($instruction === '') {
            throw new RuntimeException(__('Describe what you want to change on the website.'));
        }

        $provider = (string) $this->options->get('ai_content_provider', 'openai');
        $model = (string) $this->options->get('ai_content_model', 'gpt-4o-mini');
        $startedAt = microtime(true);
        $this->resetChatUsageTracking();

        if ($provider !== 'openai') {
            throw new RuntimeException(__('Website AI editing currently supports OpenAI as the content provider.'));
        }

        $apiKey = trim((string) $this->options->get('ai_openai_api_key', ''));
        $baseUrl = rtrim((string) $this->options->get('ai_openai_url', 'https://api.openai.com/v1'), '/');

        if ($apiKey === '') {
            throw new RuntimeException(__('OpenAI API key is missing. Add it under Settings → AI Settings in the admin panel.'));
        }

        $siteName = (string) ($stored['site_name'] ?? '');
        $baseline = WebsiteContentForm::aiEditBaselineForPrompt($stored, $siteName);
        $baselineJson = json_encode($baseline, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $layoutDoc = collect(WebsiteAiLayout::allowedVariants())
            ->map(fn (array $options, string $key) => $key.': '.implode('|', $options))
            ->implode('; ');

        $themeDoc = collect(WebsiteAiTheme::allowedOptions())
            ->map(fn (array $options, string $key) => $key.': '.implode('|', $options))
            ->implode('; ');

        $userPrompt = implode("\n", [
            'You edit an existing single-page business landing site. Apply the owner request across copy, layout, colors, icons, and images when relevant.',
            'Current site state (JSON) — form matches the manual editor fields:',
            $baselineJson !== false ? $baselineJson : '{}',
            '',
            'Owner edit request:',
            $instruction,
            '',
            'Return a single JSON object with:',
            '- "form": full editor form (camelCase keys: siteName, siteLogoUrl, tagline, navCtaText, navLinks, heroHeadline, heroSubheadline, heroCtaText, heroImageUrl, aboutHeadline, aboutBody, aboutImageUrl, servicesHeadline, serviceItems[{title,description,icon,image_url}], highlightsHeadline, highlightsSubheadline, highlightItems, faqHeadline, faqSubheadline, faqItems[{question,answer}], contactHeadline, contactBody, contactImageUrl, contactEmail, contactPhone, footerTagline, footerExploreHeading, footerConnectHeading, footerFacebookUrl, footerInstagramUrl, footerLinkedinUrl, footerCopyrightText, brandPrimary hex).',
            '- "layout" (required when owner mentions UI, layout, look, design, or structure): only keys to change — '.$layoutDoc.'; skin: '.implode('|', WebsiteAiLayout::allowedSkins()).'.',
            '  Use layout.services product-grid or image-cards when owner wants photos instead of icons; use feature-list or icon-row for icon-only services.',
            '- "theme" (required when owner mentions colors, color scheme/pattern, theme, style, or rebrand): '.$themeDoc.'; brand_secondary hex.',
            '  Always update form.brandPrimary hex when colors change.',
            '- "image_actions" (optional booleans): regenerate_logo, regenerate_hero, regenerate_about, regenerate_contact, fill_service_images, regenerate_service_images.',
            '  Set regenerate_* ONLY when owner explicitly asks for new or regenerated photos. For UI/color-only requests, omit image_actions or set all false.',
            'Rules: siteName max 24 chars; navCtaText max 22; heroCtaText max 40. Icons: Font Awesome 6 solid slug without fa- prefix.',
            'Return the complete "form" object with every field filled (merge unchanged values from the baseline). No markdown.',
        ]);

        try {
            $decoded = $this->requestJson($apiKey, $baseUrl, $model, $userPrompt, 0.55);
            $applied = WebsiteContentForm::applyAiEditResponse(
                $stored,
                $decoded,
                $siteName,
                $instruction,
            );

            if (function_exists('log_ai_usage')) {
                log_ai_usage(array_merge([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.ai-edit',
                    'status' => 'success',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'metadata' => [
                        'instruction_chars' => strlen($instruction),
                    ],
                ], $this->pullChatUsageMetrics()));
            }

            return $applied;
        } catch (Throwable $exception) {
            if (function_exists('log_ai_usage')) {
                log_ai_usage([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.ai-edit',
                    'status' => 'error',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'error_message' => $exception->getMessage(),
                ]);
            }

            throw $exception;
        }
    }
}
