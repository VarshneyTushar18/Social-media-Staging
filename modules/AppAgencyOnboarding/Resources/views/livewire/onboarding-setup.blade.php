@php
    $allAgentKeys = array_keys($agents);
    $selectedList = old('selected_agents', $selectedAgents);
    if (! is_array($selectedList)) {
        $selectedList = $allAgentKeys;
    }
    $selectedList = array_values(array_unique(array_filter($selectedList)));
    if ($selectedList === []) {
        $selectedList = $allAgentKeys;
    }
    $selectedCount = count($selectedList);
    $setupPrefillStorageKey = 'onboarding-setup-prefill:'.($project?->getKey() ?? session('agency_onboarding_active_project_id', 'draft'));
    $shouldAutoPrefillRequirements = trim((string) old('goals', $goals)) === ''
        && trim((string) old('target_audience', $target_audience)) === '';
@endphp

<div
    class="space-y-6"
    x-data="{
        max: {{ (int) $maxAgents }},
        selected: @js($selectedList),
        limitMessage: @js(__('You can select up to :count agents.', ['count' => $maxAgents])),
        minMessage: @js(__('Keep at least one agent selected.')),
        isOn(key) {
            return this.selected.includes(key);
        },
        count() {
            return this.selected.length;
        },
        toggle(key) {
            const idx = this.selected.indexOf(key);
            if (idx >= 0) {
                if (this.selected.length <= 1) {
                    window.alert(this.minMessage);
                    return;
                }
                this.selected.splice(idx, 1);
            } else if (this.selected.length >= this.max) {
                window.alert(this.limitMessage);
            } else {
                this.selected.push(key);
            }
        },
        cardStyle(key) {
            return this.isOn(key)
                ? 'border-color: rgba(var(--theme-accent-rgb), 0.45); background-color: rgba(var(--theme-accent-rgb), 0.08); box-shadow: 0 0 0 1px rgba(var(--theme-accent-rgb), 0.35);'
                : 'border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.96);';
        },
    }"
>
    @include('appagencyonboarding::partials.stepper', [
        'steps' => $onboardingSteps ?? [],
        'current' => $currentStep,
        'variant' => $stepperVariant ?? 'full',
    ])

    <section
        class="overflow-hidden rounded-[1.75rem] border"
        style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background:
            radial-gradient(circle at 0% 0%, rgba(var(--theme-accent-rgb), 0.18), transparent 34%),
            radial-gradient(circle at 86% 18%, rgba(var(--theme-success-color-rgb), 0.10), transparent 32%),
            linear-gradient(135deg, rgba(var(--theme-surface-base-rgb,255,255,255),0.98), rgba(var(--theme-surface-base-rgb,255,255,255),0.94));
        "
    >
        <div class="grid gap-6 px-5 py-6 sm:px-8 lg:grid-cols-[minmax(0,1fr)_minmax(260px,0.38fr)] lg:items-center">
            <div class="flex min-w-0 gap-4">
                <div
                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-[1rem]"
                    style="background-color: rgba(var(--theme-accent-rgb), 0.14); color: var(--theme-accent);"
                >
                    <i class="fa-solid fa-sliders text-xl"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em]" style="color: var(--theme-accent);">{{ __('Onboarding') }}</p>
                    <h1 class="mt-2 text-[1.8rem] font-semibold tracking-[-0.05em] sm:text-[2rem]" style="color: var(--theme-header-text-color);">
                        {{ __('Set up :name', ['name' => $project?->name ?? __('your project')]) }}
                    </h1>
                    <p class="mt-3 max-w-2xl text-sm leading-7" style="color: var(--theme-muted-text-color);">
                        {{ __('Tell the agents what you need, then switch on the ones you want. Each agent gets its own dashboard.') }}
                    </p>
                </div>
            </div>

            <div
                class="rounded-[1.2rem] border p-4 shadow-sm"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.64); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.96);"
            >
                <p class="text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">{{ __('Agents') }}</p>
                <p class="mt-2 text-base font-semibold" style="color: var(--theme-header-text-color);">
                    <span x-text="count()"></span> / {{ $maxAgents }} {{ __('selected') }}
                </p>
                <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Enable every agent your project needs') }}</p>
            </div>
        </div>
    </section>

    @php
        $setupUnplacedErrorKey = collect($errors->keys())
            ->first(fn ($key) => ! in_array($key, ['goals', 'target_audience', 'monthly_budget', 'brand_tone'], true) && ! str_starts_with((string) $key, 'selected_agents'));
    @endphp

    @if ($setupUnplacedErrorKey)
        <x-ui.card class="border px-5 py-4" style="border-color: rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.35);">
            <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $errors->first($setupUnplacedErrorKey) }}</p>
        </x-ui.card>
    @endif

    <form
        action="{{ route('portal.onboarding.setup.store') }}"
        method="post"
        class="space-y-5"
        novalidate
        x-data="{
            prefillLoading: false,
            prefillStorageKey: @js($setupPrefillStorageKey),
            prefillUrl: @js(route('portal.onboarding.setup.prefill')),
            csrfToken: @js(csrf_token()),
            shouldAutoPrefill: @js($shouldAutoPrefillRequirements),
            goalsError: @js($errors->first('goals')),
            audienceError: @js($errors->first('target_audience')),
            budgetError: @js($errors->first('monthly_budget')),
            toneError: @js($errors->first('brand_tone')),
            requiredMessage: @js(__('This field is required.')),
            goalsAiSuggested: @js($goalsAiSuggested),
            audienceAiSuggested: @js($targetAudienceAiSuggested),
            goalsEditedByUser: @js($goalsAiSuggested && old('goals') !== null),
            audienceEditedByUser: @js($targetAudienceAiSuggested && old('target_audience') !== null),
            goalsFieldEmphasized: @js($goalsAiSuggested && old('goals') !== null),
            audienceFieldEmphasized: @js($targetAudienceAiSuggested && old('target_audience') !== null),
            aiSuggestedLabel: @js(__('AI suggested')),
            aiSuggestedEditedLabel: @js(__('Edited by you')),
            aiSuggestionBadgeLabel(edited) {
                return edited ? this.aiSuggestedEditedLabel : this.aiSuggestedLabel;
            },
            aiSuggestionBadgeStyle(edited) {
                if (edited) {
                    return {
                        backgroundColor: 'rgba(var(--theme-border-color-rgb, 148, 163, 184), 0.28)',
                        color: 'var(--theme-muted-text-color)',
                    };
                }

                return {
                    backgroundColor: 'rgba(var(--theme-accent-rgb), 0.14)',
                    color: 'var(--theme-accent)',
                };
            },
            goalsBorderColor: @js($errors->has('goals') ? 'rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.55)' : 'var(--theme-border-color)'),
            audienceBorderColor: @js($errors->has('target_audience') ? 'rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.55)' : 'var(--theme-border-color)'),
            aiFieldTextColor(isSuggested, emphasized) {
                return isSuggested && ! emphasized ? 'var(--theme-muted-text-color)' : 'var(--theme-input-text)';
            },
            applyPrefill(data) {
                if (data?.goals && this.$refs.setupGoals) {
                    this.$refs.setupGoals.value = data.goals;
                    this.goalsError = '';
                    this.goalsAiSuggested = true;
                    this.goalsEditedByUser = false;
                    this.goalsFieldEmphasized = false;
                }
                if (data?.target_audience && this.$refs.setupAudience) {
                    this.$refs.setupAudience.value = data.target_audience;
                    this.audienceError = '';
                    this.audienceAiSuggested = true;
                    this.audienceEditedByUser = false;
                    this.audienceFieldEmphasized = false;
                }
            },
            async prefillRequirements() {
                if (this.prefillLoading) {
                    return;
                }
                const goalsVal = (this.$refs.setupGoals?.value ?? '').trim();
                const audienceVal = (this.$refs.setupAudience?.value ?? '').trim();
                if (goalsVal !== '' || audienceVal !== '') {
                    return;
                }
                if (sessionStorage.getItem(this.prefillStorageKey) === '1') {
                    return;
                }
                this.prefillLoading = true;
                try {
                    const response = await fetch(this.prefillUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: '{}',
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();
                    if (response.ok && payload?.ok) {
                        this.applyPrefill(payload);
                        sessionStorage.setItem(this.prefillStorageKey, '1');
                    }
                } catch (error) {
                    return;
                } finally {
                    this.prefillLoading = false;
                }
            },
            validateRequired(refName, errorField) {
                const value = (this.$refs[refName]?.value ?? '').trim();
                if (value === '') {
                    this[errorField] = this.requiredMessage;
                    this.$refs[refName]?.focus();
                    return false;
                }
                this[errorField] = '';
                return true;
            },
            defaultSelectedAgents: @js($selectedList),
            resolveSelectedAgents() {
                let node = this.$el;

                while (node) {
                    const stack = node._x_dataStack;

                    if (Array.isArray(stack)) {
                        for (const data of stack) {
                            if (data && Array.isArray(data.selected) && data.selected.length > 0) {
                                return [...data.selected];
                            }
                        }
                    }

                    node = node.parentElement;
                }

                const fromInputs = Array.from(this.$el.querySelectorAll('input[name=\'selected_agents[]\']'))
                    .map((input) => input.value)
                    .filter((value) => value !== '');

                return fromInputs.length > 0 ? fromInputs : [...this.defaultSelectedAgents];
            },
            syncSelectedAgentInputs(form) {
                if (! form) {
                    return;
                }

                const selected = this.resolveSelectedAgents();

                form.querySelectorAll('input[name=\'selected_agents[]\']').forEach((node) => node.remove());

                selected.forEach((key) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_agents[]';
                    input.value = key;
                    form.appendChild(input);
                });
            },
            validateTextField(refName, errorField, { min = 3, max = 5000, lettersMessage }) {
                if (! this.validateRequired(refName, errorField)) {
                    return false;
                }
                const value = (this.$refs[refName]?.value ?? '').trim();
                let message = '';
                if (value.length < min) {
                    message = @js(__('This field must be at least :min characters.', ['min' => ':min'])).replace(':min', String(min));
                } else if (value.length > max) {
                    message = @js(__('This field must be :max characters or fewer.', ['max' => ':max'])).replace(':max', String(max));
                } else if (! /\p{L}/u.test(value)) {
                    message = lettersMessage;
                }
                this[errorField] = message;
                if (message !== '') {
                    this.$refs[refName]?.focus();
                }
                return message === '';
            },
            validateForm() {
                const goalsOk = this.validateTextField('setupGoals', 'goalsError', {
                    min: 3,
                    max: 5000,
                    lettersMessage: @js(__('Goals must include letters, not only numbers or symbols.')),
                });
                const audienceOk = this.validateTextField('setupAudience', 'audienceError', {
                    min: 3,
                    max: 500,
                    lettersMessage: @js(__('Target audience must include letters, not only numbers or symbols.')),
                });
                const budgetOk = this.validateRequired('setupBudget', 'budgetError');
                const toneOk = this.validateRequired('setupTone', 'toneError');

                return goalsOk && audienceOk && budgetOk && toneOk;
            },
        }"
        x-init="if (shouldAutoPrefill) { $nextTick(() => prefillRequirements()); }"
        x-on:submit="if (! validateForm()) { $event.preventDefault(); } else { syncSelectedAgentInputs($event.target); }"
    >
        @csrf

        <x-ui.card class="p-5 sm:p-7">
            <p class="text-base font-semibold" style="color: var(--theme-header-text-color);">1. {{ __('Requirements') }}</p>
            <div class="mt-5 space-y-5">
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.label for="setup-goals" class="mb-0">{{ __('Goals for this project') }}</x-ui.label>
                        <span
                            x-show="goalsAiSuggested"
                            x-cloak
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold tracking-wide transition-colors duration-200"
                            x-bind:style="aiSuggestionBadgeStyle(goalsEditedByUser)"
                        >
                            <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i>
                            <span x-text="aiSuggestionBadgeLabel(goalsEditedByUser)"></span>
                        </span>
                    </div>
                    <textarea
                        id="setup-goals"
                        name="goals"
                        rows="3"
                        maxlength="5000"
                        x-ref="setupGoals"
                        x-on:input="if (($event.target.value ?? '').trim() !== '') { goalsError = ''; } if (goalsAiSuggested) { goalsEditedByUser = true; goalsFieldEmphasized = true; }"
                        x-on:focus="if (goalsAiSuggested) { goalsFieldEmphasized = true; }"
                        @if ($errors->has('goals')) aria-invalid="true" @endif
                        class="w-full border px-4 py-3 text-sm font-normal shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                        x-bind:style="{
                            borderRadius: 'var(--theme-input-radius, 0.75rem)',
                            borderColor: goalsBorderColor,
                            backgroundColor: 'var(--theme-input-surface)',
                            color: aiFieldTextColor(goalsAiSuggested, goalsFieldEmphasized),
                        }"
                    >{{ old('goals', $goals) }}</textarea>
                    <p
                        x-show="goalsError"
                        x-cloak
                        x-text="goalsError"
                        class="text-sm font-medium"
                        style="color: var(--theme-danger-color);"
                    ></p>
                </div>

                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.label for="setup-audience" class="mb-0">{{ __('Target audience') }}</x-ui.label>
                        <span
                            x-show="audienceAiSuggested"
                            x-cloak
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold tracking-wide transition-colors duration-200"
                            x-bind:style="aiSuggestionBadgeStyle(audienceEditedByUser)"
                        >
                            <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i>
                            <span x-text="aiSuggestionBadgeLabel(audienceEditedByUser)"></span>
                        </span>
                    </div>
                    <input
                        id="setup-audience"
                        name="target_audience"
                        type="text"
                        maxlength="500"
                        x-ref="setupAudience"
                        value="{{ old('target_audience', $target_audience) }}"
                        x-on:input="if (($event.target.value ?? '').trim() !== '') { audienceError = ''; } if (audienceAiSuggested) { audienceEditedByUser = true; audienceFieldEmphasized = true; }"
                        x-on:focus="if (audienceAiSuggested) { audienceFieldEmphasized = true; }"
                        @if ($errors->has('target_audience')) aria-invalid="true" @endif
                        class="flex h-11 w-full border px-4 text-sm font-normal shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                        x-bind:style="{
                            borderRadius: 'var(--theme-input-radius, 0.75rem)',
                            borderColor: audienceBorderColor,
                            backgroundColor: 'var(--theme-input-surface)',
                            color: aiFieldTextColor(audienceAiSuggested, audienceFieldEmphasized),
                        }"
                    />
                    <p
                        x-show="audienceError"
                        x-cloak
                        x-text="audienceError"
                        class="text-sm font-medium"
                        style="color: var(--theme-danger-color);"
                    ></p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-2.5">
                        <x-ui.label for="setup-budget">{{ __('Monthly budget') }}</x-ui.label>
                        <div class="relative">
                            <select
                                id="setup-budget"
                                name="monthly_budget"
                                x-ref="setupBudget"
                                x-on:change="if (($event.target.value ?? '').trim() !== '') { budgetError = ''; }"
                                class="flex h-11 w-full appearance-none border px-4 pr-14 text-sm font-medium shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                                style="border-radius: var(--theme-input-radius, 0.75rem); border-color: @if ($errors->has('monthly_budget')) rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.55) @else var(--theme-border-color) @endif; background-color: var(--theme-input-surface); color: var(--theme-input-text);"
                            >
                                @foreach ($budgetOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('monthly_budget', $monthly_budget) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-4 inline-flex items-center" style="color: var(--theme-muted-text-color);">
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </span>
                        </div>
                        <p
                            x-show="budgetError"
                            x-cloak
                            x-text="budgetError"
                            class="text-sm font-medium"
                            style="color: var(--theme-danger-color);"
                        ></p>
                    </div>
                    <div class="space-y-2.5">
                        <x-ui.label for="setup-tone">{{ __('Brand tone') }}</x-ui.label>
                        <div class="relative">
                            <select
                                id="setup-tone"
                                name="brand_tone"
                                x-ref="setupTone"
                                x-on:change="if (($event.target.value ?? '').trim() !== '') { toneError = ''; }"
                                class="flex h-11 w-full appearance-none border px-4 pr-14 text-sm font-medium shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                                style="border-radius: var(--theme-input-radius, 0.75rem); border-color: @if ($errors->has('brand_tone')) rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.55) @else var(--theme-border-color) @endif; background-color: var(--theme-input-surface); color: var(--theme-input-text);"
                            >
                                @foreach ($toneOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('brand_tone', $brand_tone) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-4 inline-flex items-center" style="color: var(--theme-muted-text-color);">
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </span>
                        </div>
                        <p
                            x-show="toneError"
                            x-cloak
                            x-text="toneError"
                            class="text-sm font-medium"
                            style="color: var(--theme-danger-color);"
                        ></p>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card class="p-5 sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-base font-semibold" style="color: var(--theme-header-text-color);">2. {{ __('Choose agents') }}</p>
                <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">
                    <span x-text="count()"></span> {{ __('of') }} {{ $maxAgents }} {{ __('selected') }}
                </p>
            </div>

            @if ($errors->first('selected_agents') || $errors->first('selected_agents.*'))
                <p class="mt-3 text-sm font-medium" style="color: var(--theme-danger-color);">{{ $errors->first('selected_agents') ?: $errors->first('selected_agents.*') }}</p>
            @endif

            <p class="mt-2 text-xs" style="color: var(--theme-muted-text-color);">{{ __('All agents are selected by default. Deselect any you do not want on this project dashboard.') }}</p>

            <template x-for="key in selected" :key="key">
                <input type="hidden" name="selected_agents[]" :value="key">
            </template>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                @foreach ($agents as $key => $agent)
                    <button
                        type="button"
                        x-on:click="toggle(@js($key))"
                        class="relative w-full cursor-pointer rounded-[1.25rem] border p-5 text-left transition hover:shadow-sm"
                        x-bind:style="cardStyle(@js($key))"
                        x-bind:aria-pressed="isOn(@js($key))"
                    >
                        <span
                            class="absolute right-4 top-4 flex h-6 w-6 items-center justify-center rounded-md border transition"
                            x-bind:style="isOn(@js($key))
                                ? 'background-color: var(--theme-accent); border-color: var(--theme-accent); color: white;'
                                : 'border-color: var(--theme-border-color);'"
                        >
                            <i class="fa-solid fa-check text-[10px]" x-show="isOn(@js($key))" x-cloak></i>
                        </span>
                        <span
                            class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-bold text-white"
                            style="background: {{ $agent['color'] }};"
                        >
                            {{ $agent['short'] }}
                        </span>
                        <p class="mt-4 text-base font-semibold" style="color: var(--theme-header-text-color);">{{ $agent['label'] }}</p>
                        <p class="mt-1 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ $agent['description'] }}</p>
                    </button>
                @endforeach
            </div>
        </x-ui.card>

        <div class="flex flex-col-reverse gap-3 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <x-ui.button
                variant="outline"
                href="{{ route('portal.onboarding.project') }}"
            >
                <i class="fa-solid fa-arrow-left text-xs"></i>
                {{ __('Back') }}
            </x-ui.button>
            <x-ui.button type="submit">
                <i class="fa-solid fa-rocket text-xs"></i>
                {{ __('Launch dashboard') }}
            </x-ui.button>
        </div>
    </form>
</div>
