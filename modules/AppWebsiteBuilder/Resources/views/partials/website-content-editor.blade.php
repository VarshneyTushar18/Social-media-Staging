@php
    /** @var list<array{key: string, label: string}> $editorPanelTabs */
    $editorPanelTabs = $editorPanelTabs ?? [];
    $editorPanel = (string) ($editorPanel ?? 'nav');
    $isPromptSite = (bool) ($isPromptSite ?? false);
@endphp

<form wire:submit="saveContent" class="flex min-h-0 flex-col gap-4">
    <div
        class="-mx-1 flex gap-1 overflow-x-auto pb-1"
        role="tablist"
        aria-label="{{ __('Landing sections') }}"
    >
        @foreach ($editorPanelTabs as $tab)
            <button
                type="button"
                role="tab"
                wire:click="setEditorPanel(@js($tab['key']))"
                @class([
                    'shrink-0 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold transition sm:px-3 sm:text-xs',
                ])
                @style($editorPanel === $tab['key']
                    ? 'background-color: var(--theme-accent); color: #fff;'
                    : 'color: var(--theme-muted-text-color); background: rgba(var(--theme-border-color-rgb), 0.35);')
            >
                {{ $tab['label'] }}
            </button>
        @endforeach
    </div>

    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto pr-0.5">
        @if ($editorPanel === 'nav')
            <x-ui.input wire:model.live.debounce.400ms="siteName" :label="__('Site name')" maxlength="24" />
            <x-appwebsitebuilder::website-editor-image
                wire:model.live="siteLogoUrl"
                :label="__('Site logo')"
                :preview-url="$siteLogoUrl ?? ''"
                :help="__('Shown in the header and footer. Upload or choose from Files to replace the AI logo.')"
            />
            <x-ui.input wire:model.live.debounce.400ms="navCtaText" :label="__('Header button text')" maxlength="22" />
            <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Menu links') }}</p>
            @foreach ($navLinks as $index => $link)
                <div class="grid grid-cols-[1fr_5rem] gap-2">
                    <x-ui.input wire:model.live.debounce.400ms="navLinks.{{ $index }}.label" :label="__('Link :n label', ['n' => $index + 1])" />
                    <x-ui.input wire:model.live.debounce.400ms="navLinks.{{ $index }}.href" :label="__('Anchor')" placeholder="#about" />
                </div>
            @endforeach
        @endif

        @if ($editorPanel === 'hero')
            <x-ui.input wire:model.live.debounce.400ms="tagline" :label="__('Tagline')" />
            <x-ui.input wire:model.live.debounce.400ms="heroHeadline" :label="__('Headline')" />
            <x-ui.textarea wire:model.live.debounce.400ms="heroSubheadline" :label="__('Subheadline')" rows="3" />
            <x-ui.input wire:model.live.debounce.400ms="heroCtaText" :label="__('Button text')" maxlength="40" />
            <x-appwebsitebuilder::website-editor-image
                wire:model.live="heroImageUrl"
                :label="__('Hero background image')"
                :preview-url="$heroImageUrl"
                :help="__('Best: wide landscape 16:9 (e.g. 1600×900).')"
            />
        @endif

        @if ($editorPanel === 'about')
            <x-ui.input wire:model.live.debounce.400ms="aboutHeadline" :label="__('Headline')" />
            <x-ui.textarea wire:model.live.debounce.400ms="aboutBody" :label="__('Body')" rows="5" />
            <x-appwebsitebuilder::website-editor-image
                wire:model.live="aboutImageUrl"
                :label="__('About section image')"
                :preview-url="$aboutImageUrl"
                :help="__('Best: 4:3 or 16:9 landscape. Use Fit whole image if faces are cropped.')"
            />
        @endif

        @if ($editorPanel === 'services')
            <x-ui.input wire:model.live.debounce.400ms="servicesHeadline" :label="__('Section headline')" />
            @foreach ($serviceItems as $index => $item)
                <div class="space-y-3 rounded-xl border p-3" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
                    <p class="text-xs font-semibold" style="color: var(--theme-muted-text-color);">{{ __('Service :n', ['n' => $index + 1]) }}</p>
                    <x-ui.input wire:model.live.debounce.400ms="serviceItems.{{ $index }}.title" :label="__('Title')" />
                    <x-ui.textarea wire:model.live.debounce.400ms="serviceItems.{{ $index }}.description" :label="__('Description')" rows="3" />
                    <x-appwebsitebuilder::website-editor-icon
                        wire:model.live.debounce.300ms="serviceItems.{{ $index }}.icon"
                        :label="__('Icon')"
                        :value="data_get($serviceItems, $index.'.icon', '')"
                        :preview-color="$brandPrimary ?? '#5b4dff'"
                    />
                </div>
            @endforeach
        @endif

        @if ($editorPanel === 'highlights')
            <x-ui.input wire:model.live.debounce.400ms="highlightsHeadline" :label="__('Headline')" />
            <x-ui.input wire:model.live.debounce.400ms="highlightsSubheadline" :label="__('Subheadline')" />
            @foreach ($highlightItems as $index => $item)
                <div class="space-y-3 rounded-xl border p-3" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
                    <p class="text-xs font-semibold" style="color: var(--theme-muted-text-color);">{{ __('Highlight :n', ['n' => $index + 1]) }}</p>
                    <x-ui.input wire:model.live.debounce.400ms="highlightItems.{{ $index }}.title" :label="__('Title')" />
                    <x-ui.textarea wire:model.live.debounce.400ms="highlightItems.{{ $index }}.description" :label="__('Description')" rows="2" />
                    <x-appwebsitebuilder::website-editor-icon
                        wire:model.live.debounce.300ms="highlightItems.{{ $index }}.icon"
                        :label="__('Icon')"
                        :value="data_get($highlightItems, $index.'.icon', '')"
                        :preview-color="$brandPrimary ?? '#5b4dff'"
                    />
                </div>
            @endforeach
        @endif

        @if ($editorPanel === 'faq')
            <x-ui.input wire:model.live.debounce.400ms="faqHeadline" :label="__('Headline')" />
            <x-ui.input wire:model.live.debounce.400ms="faqSubheadline" :label="__('Subheadline')" />
            @foreach ($faqItems as $index => $item)
                <div class="space-y-3 rounded-xl border p-3" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
                    <p class="text-xs font-semibold" style="color: var(--theme-muted-text-color);">{{ __('Question :n', ['n' => $index + 1]) }}</p>
                    <x-ui.input wire:model.live.debounce.400ms="faqItems.{{ $index }}.question" :label="__('Question')" />
                    <x-ui.textarea wire:model.live.debounce.400ms="faqItems.{{ $index }}.answer" :label="__('Answer')" rows="3" />
                </div>
            @endforeach
        @endif

        @if ($editorPanel === 'contact')
            <x-ui.input wire:model.live.debounce.400ms="contactHeadline" :label="__('Headline')" />
            <x-ui.textarea wire:model.live.debounce.400ms="contactBody" :label="__('Body')" rows="4" />
            <x-ui.input wire:model.live.debounce.400ms="contactEmail" :label="__('Email placeholder')" />
            <x-ui.input wire:model.live.debounce.400ms="contactPhone" :label="__('Phone placeholder')" />
            <x-appwebsitebuilder::website-editor-image
                wire:model.live="contactImageUrl"
                :label="__('Contact background image')"
                :preview-url="$contactImageUrl"
                :help="__('Best: wide 16:9 landscape.')"
            />
        @endif

        @if ($editorPanel === 'footer')
            @php
                $editorSiteName = trim((string) ($siteName ?? ''));
                $copyrightPlaceholder = $editorSiteName !== ''
                    ? '© '.date('Y').' '.$editorSiteName
                    : '© '.date('Y').' '.__('Your company');
            @endphp
            <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Copyright bar') }}</p>
            <x-ui.input
                wire:model.live.debounce.300ms="footerCopyrightText"
                :label="__('Copyright text')"
                :placeholder="$copyrightPlaceholder"
                maxlength="300"
            />
            <p class="pt-2 text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Footer content') }}</p>
            <x-ui.input wire:model.live.debounce.400ms="footerTagline" :label="__('Tagline')" />
            <x-ui.input wire:model.live.debounce.400ms="footerExploreHeading" :label="__('Explore heading')" />
            <x-ui.input wire:model.live.debounce.400ms="footerConnectHeading" :label="__('Connect heading')" />
            <x-ui.input wire:model.live.debounce.400ms="footerFacebookUrl" :label="__('Facebook URL')" />
            <x-ui.input wire:model.live.debounce.400ms="footerInstagramUrl" :label="__('Instagram URL')" />
            <x-ui.input wire:model.live.debounce.400ms="footerLinkedinUrl" :label="__('LinkedIn URL')" />
        @endif
    </div>

    <div class="sticky bottom-0 flex flex-wrap justify-end gap-2 border-t pt-4 backdrop-blur-sm" style="border-color: rgba(var(--theme-border-color-rgb), 0.5); background: color-mix(in srgb, var(--theme-surface-base) 88%, transparent);">
        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveContent">
            <span wire:loading.remove wire:target="saveContent">{{ __('Save changes') }}</span>
            <span wire:loading wire:target="saveContent">{{ __('Saving…') }}</span>
        </x-ui.button>
    </div>
</form>