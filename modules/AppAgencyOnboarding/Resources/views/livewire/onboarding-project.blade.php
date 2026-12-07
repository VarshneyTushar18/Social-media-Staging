@php
    $allAgentKeys = array_keys($agents ?? []);
    $agentSelectedList = old('selected_agents', $defaultSelectedAgents ?? []);
    if (! is_array($agentSelectedList)) {
        $agentSelectedList = $allAgentKeys;
    }
    $agentSelectedList = array_values(array_unique(array_filter($agentSelectedList)));
    if ($agentSelectedList === [] && $allAgentKeys !== []) {
        $agentSelectedList = $allAgentKeys;
    }
    $agentLabelMap = collect($agents ?? [])->mapWithKeys(fn (array $agent, string $key): array => [
        $key => (string) ($agent['label'] ?? $key),
    ])->all();
    $agentColorMap = collect($agents ?? [])->mapWithKeys(fn (array $agent, string $key): array => [
        $key => (string) ($agent['color'] ?? 'var(--theme-accent)'),
    ])->all();
    $isAdditionalProject = (bool) ($addingAdditionalProject ?? false);
@endphp

<div
    class="space-y-6"
    x-data="{
        previewName: @js(old('name', $name)),
        previewWebsite: @js(old('website', $website)),
        previewIndustry: @js(old('industry', $industry)),
        industryLabels: @js($industries),
        agentLabels: @js($agentLabelMap),
        agentColors: @js($agentColorMap),
        max: {{ (int) ($maxAgents ?? 0) }},
        selected: @js(($addingAdditionalProject ?? false) ? $agentSelectedList : []),
        limitMessage: @js(__('You can select up to :count agents.', ['count' => $maxAgents ?? 0])),
        minMessage: @js(__('Keep at least one agent selected.')),
        agentsError: @js($errors->first('selected_agents')),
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
            this.agentsError = '';
        },
        cardStyle(key) {
            return this.isOn(key)
                ? 'border-color: rgba(var(--theme-accent-rgb), 0.45); background-color: rgba(var(--theme-accent-rgb), 0.08); box-shadow: 0 0 0 1px rgba(var(--theme-accent-rgb), 0.35);'
                : 'border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.96);';
        },
        nameError: @js($errors->first('name')),
        websiteError: @js($errors->first('website')),
        industryError: @js($errors->first('industry')),
        requiredMessage: @js(__('This field is required.')),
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
        syncSelectedAgentInputs(form) {
            if (! form) {
                return;
            }
            form.querySelectorAll('[data-agent-selection-input]').forEach((node) => node.remove());
            this.selected.forEach((key) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_agents[]';
                input.value = key;
                input.setAttribute('data-agent-selection-input', '1');
                form.appendChild(input);
            });
        },
        validateForm() {
            const nameOk = this.validateRequired('projectName', 'nameError');
            const websiteOk = this.validateRequired('projectWebsite', 'websiteError');
            const industryOk = this.validateRequired('projectIndustry', 'industryError');
            @if ($addingAdditionalProject ?? false)
            if (this.selected.length === 0) {
                this.agentsError = @js(__('Choose at least one agent.'));
                return false;
            }
            this.syncSelectedAgentInputs(this.$refs.projectForm);
            @endif
            return nameOk && websiteOk && industryOk;
        },
    }"
>
    @if (! ($hideStepper ?? false))
        @include('appagencyonboarding::partials.stepper', ['current' => $currentStep, 'variant' => $stepperVariant ?? 'full'])
    @endif

    <section
        class="overflow-hidden rounded-[1.75rem] border"
        style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background:
            radial-gradient(circle at 0% 0%, rgba(var(--theme-accent-rgb), 0.18), transparent 34%),
            radial-gradient(circle at 86% 18%, rgba(var(--theme-success-color-rgb), 0.10), transparent 32%),
            linear-gradient(135deg, rgba(var(--theme-surface-base-rgb,255,255,255),0.98), rgba(var(--theme-surface-base-rgb,255,255,255),0.94));
        "
    >
        <div class="grid gap-6 px-5 py-6 sm:px-8 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.42fr)] lg:items-center">
            <div class="flex min-w-0 gap-4">
                <div
                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-[1rem]"
                    style="background-color: rgba(var(--theme-accent-rgb), 0.14); color: var(--theme-accent);"
                >
                    <i class="fa-solid fa-folder-plus text-xl"></i>
                </div>
                <div class="min-w-0">
                    @unless ($isAdditionalProject)
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em]" style="color: var(--theme-accent);">{{ __('Onboarding') }}</p>
                    @endunless
                    <h1 class="{{ $isAdditionalProject ? '' : 'mt-2' }} text-[1.8rem] font-semibold tracking-[-0.05em] sm:text-[2rem]" style="color: var(--theme-header-text-color);">{{ __('Add a project') }}</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-7" style="color: var(--theme-muted-text-color);">
                        {{ __('A project is one brand or client. Each project gets its own agents and dashboards.') }}
                    </p>
                </div>
            </div>

            <div
                class="rounded-[1.2rem] border p-4 shadow-sm"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.64); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.96);"
            >
                <p class="text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">{{ __('Current plan') }}</p>
                <p class="mt-2 text-base font-semibold" style="color: var(--theme-header-text-color);">{{ $planName }}</p>
                <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Agent limits follow this package.') }}</p>
            </div>
        </div>
    </section>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.38fr)] lg:items-start">
        <x-ui.card class="p-5 sm:p-7">
            <form
                x-ref="projectForm"
                action="{{ route($isAdditionalProject ? 'portal.projects.store' : 'portal.onboarding.project.store') }}"
                method="post"
                class="space-y-5"
                novalidate
                x-on:submit="if (! validateForm()) { $event.preventDefault(); }"
            >
                @csrf
                @if ($errors->any())
                    <div class="rounded-xl border px-4 py-3 text-sm" style="border-color: rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.35); color: var(--theme-danger-color);">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="space-y-2.5">
                    <x-ui.label for="project-name">{{ __('Project name') }}</x-ui.label>
                    <input
                        id="project-name"
                        name="name"
                        type="text"
                        x-ref="projectName"
                        value="{{ old('name', $name) }}"
                        placeholder="{{ $isAdditionalProject ? __('e.g. Client or brand name') : __('Add your project name') }}"
                        x-on:input="previewName = $event.target.value; if (($event.target.value ?? '').trim() !== '') { nameError = ''; }"
                        autocomplete="organization"
                        required
                        @if ($errors->has('name')) aria-invalid="true" @endif
                        class="flex h-11 w-full border px-4 text-sm font-medium shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                        style="border-radius: var(--theme-input-radius, 0.75rem); border-color: @if ($errors->has('name')) rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.55) @else var(--theme-border-color) @endif; background-color: var(--theme-input-surface); color: var(--theme-input-text);"
                    />
                    @if ($isAdditionalProject)
                        <p class="text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('The brand or client name.') }}</p>
                    @endif
                    <p
                        x-show="nameError"
                        x-cloak
                        x-text="nameError"
                        class="text-sm font-medium"
                        style="color: var(--theme-danger-color);"
                    ></p>
                </div>

                <div class="space-y-2.5">
                    <x-ui.label for="project-website">{{ __('Website') }}</x-ui.label>
                    <input
                        id="project-website"
                        name="website"
                        type="text"
                        x-ref="projectWebsite"
                        value="{{ old('website', $website) }}"
                        placeholder="{{ $isAdditionalProject ? __('e.g. yoursite.com') : __('Add your site URL') }}"
                        x-on:input="previewWebsite = $event.target.value; if (($event.target.value ?? '').trim() !== '') { websiteError = ''; }"
                        autocomplete="url"
                        required
                        @if ($errors->has('website')) aria-invalid="true" @endif
                        class="flex h-11 w-full border px-4 text-sm font-medium shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                        style="border-radius: var(--theme-input-radius, 0.75rem); border-color: @if ($errors->has('website')) rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.55) @else var(--theme-border-color) @endif; background-color: var(--theme-input-surface); color: var(--theme-input-text);"
                    />
                    @if ($isAdditionalProject)
                        <p class="text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('Used by SEO and Website Builder.') }}</p>
                    @endif
                    <p
                        x-show="websiteError"
                        x-cloak
                        x-text="websiteError"
                        class="text-sm font-medium"
                        style="color: var(--theme-danger-color);"
                    ></p>
                </div>

                <div class="space-y-2.5">
                    <x-ui.label for="project-industry">{{ __('Industry') }}</x-ui.label>
                    <div class="relative">
                        <select
                            id="project-industry"
                            name="industry"
                            x-ref="projectIndustry"
                            x-on:change="previewIndustry = $event.target.value; if (($event.target.value ?? '').trim() !== '') { industryError = ''; }"
                            class="flex h-11 w-full appearance-none border px-4 pr-14 text-sm font-medium shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                            style="border-radius: var(--theme-input-radius, 0.75rem); border-color: @if ($errors->has('industry')) rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.55) @else var(--theme-border-color) @endif; background-color: var(--theme-input-surface); color: var(--theme-input-text);"
                        >
                            @foreach ($industries as $value => $label)
                                <option value="{{ $value }}" @selected(old('industry', $industry) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-4 inline-flex items-center" style="color: var(--theme-muted-text-color);">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </span>
                    </div>
                    <p
                        x-show="industryError"
                        x-cloak
                        x-text="industryError"
                        class="text-sm font-medium"
                        style="color: var(--theme-danger-color);"
                    ></p>
                </div>

                @if ($isAdditionalProject)
                    <div class="space-y-3 pt-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-ui.label class="mb-0 text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Agents') }}</x-ui.label>
                            <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">
                                <span x-text="count()"></span> {{ __('of') }} {{ $maxAgents }} {{ __('selected') }}
                            </p>
                        </div>

                        <p class="text-xs leading-5" style="color: var(--theme-muted-text-color);">
                            {{ __('All agents are selected by default. Deselect any you do not want on this project dashboard.') }}
                        </p>

                        @error('selected_agents')
                            <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</p>
                        @enderror

                        <p
                            x-show="agentsError"
                            x-cloak
                            x-text="agentsError"
                            class="text-sm font-medium"
                            style="color: var(--theme-danger-color);"
                        ></p>

                        <template x-for="key in selected" :key="key">
                            <input type="hidden" name="selected_agents[]" :value="key">
                        </template>

                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($agents as $key => $agent)
                                <button
                                    type="button"
                                    x-on:click="toggle(@js($key))"
                                    class="relative w-full cursor-pointer rounded-[1.25rem] border p-5 text-left transition hover:shadow-sm"
                                    x-bind:style="cardStyle(@js($key))"
                                    x-bind:aria-pressed="isOn(@js($key))"
                                >
                                    <span
                                        class="absolute right-4 top-4 flex h-7 w-7 items-center justify-center rounded-full border transition"
                                        x-bind:style="isOn(@js($key))
                                            ? 'background-color: var(--theme-accent); border-color: var(--theme-accent); color: white;'
                                            : 'border-color: var(--theme-border-color); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.9);'"
                                    >
                                        <i class="fa-solid fa-check text-[11px]" x-show="isOn(@js($key))" x-cloak></i>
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
                    </div>
                @endif

                <div
                    class="flex flex-col-reverse gap-3 border-t pt-6 sm:flex-row sm:items-center sm:justify-between"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.45);"
                >
                    <x-ui.button
                        variant="outline"
                        href="{{ $projectStepBackUrl }}"
                    >
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                        {{ __('Back') }}
                    </x-ui.button>
                    <x-ui.button type="submit">
                        {{ ($addingAdditionalProject ?? false) ? __('Add project') : __('Create project') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card class="p-5 sm:p-6">
            <p class="text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">{{ __('Preview') }}</p>
            <div class="mt-4 flex items-center gap-3">
                <span
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[var(--theme-card-radius,0.85rem)] text-lg font-semibold text-white"
                    style="background: var(--theme-accent);"
                >
                    <span x-text="(previewName || '').trim() !== '' ? (previewName || '').trim().charAt(0).toUpperCase() : 'P'"></span>
                </span>
                <div class="min-w-0">
                    <p class="truncate font-semibold" style="color: var(--theme-header-text-color);" x-text="(previewName || '').trim() !== '' ? previewName : @js(__('Your project'))"></p>
                    <p class="truncate text-sm" style="color: var(--theme-muted-text-color);" x-text="(previewWebsite || '').trim() !== '' ? previewWebsite : @js(__('website.com'))"></p>
                </div>
            </div>
            <dl class="mt-6 space-y-3 text-sm">
                <div class="flex justify-between gap-4 border-b pb-2" style="border-color: rgba(var(--theme-border-color-rgb), 0.4);">
                    <dt style="color: var(--theme-muted-text-color);">{{ __('Industry') }}</dt>
                    <dd class="font-semibold" style="color: var(--theme-header-text-color);" x-text="industryLabels[previewIndustry] || previewIndustry"></dd>
                </div>
                <div class="flex justify-between gap-4 border-b pb-2" style="border-color: rgba(var(--theme-border-color-rgb), 0.4);">
                    <dt style="color: var(--theme-muted-text-color);">{{ __('Plan') }}</dt>
                    <dd class="font-semibold" style="color: var(--theme-header-text-color);">{{ $planName }}</dd>
                </div>
                <div class="{{ $isAdditionalProject ? 'space-y-2.5' : 'flex justify-between gap-4' }}">
                    <dt style="color: var(--theme-muted-text-color);">{{ __('Agents') }}</dt>
                    @if ($isAdditionalProject)
                        <dd class="flex flex-wrap justify-end gap-2">
                            <template x-for="key in selected" :key="'agent-preview-' + key">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold"
                                    style="border-color: rgba(var(--theme-border-color-rgb), 0.55); color: var(--theme-header-text-color); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.96);"
                                >
                                    <span
                                        class="h-2 w-2 shrink-0 rounded-full"
                                        x-bind:style="'background-color: ' + (agentColors[key] || 'var(--theme-accent)')"
                                    ></span>
                                    <span x-text="agentLabels[key] || key"></span>
                                </span>
                            </template>
                            <span
                                x-show="selected.length === 0"
                                x-cloak
                                class="text-sm font-semibold"
                                style="color: var(--theme-muted-text-color);"
                            >{{ __('Choose agents') }}</span>
                        </dd>
                    @else
                        <dd class="font-semibold" style="color: var(--theme-accent);">{{ __('Choose next') }}</dd>
                    @endif
                </div>
            </dl>
        </x-ui.card>
    </div>
</div>
