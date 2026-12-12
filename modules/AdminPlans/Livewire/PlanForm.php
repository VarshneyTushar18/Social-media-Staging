<?php

namespace Modules\AdminPlans\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Modules\AdminPlans\Models\AdminPlan;
use Modules\AdminPlans\Support\CurrencyCatalog;
use Modules\AdminPlans\Support\PlanPermissionSchema;
use Modules\AdminUser\Models\User;

class PlanForm extends Component
{
    public ?AdminPlan $plan = null;

    public bool $isEditing = false;

    public ?string $statusMessage = null;

    public array $form = [
        'name' => '',
        'slug' => '',
        'status' => '1',
        'featured' => '0',
        'currency' => 'USD',
        'price' => 0,
        'type' => '1',
        'free_plan' => '0',
        'default_signup_plan' => '0',
        'trial_day' => 0,
        'position' => 0,
        'desc' => '',
    ];

    public array $permissionsState = [];

    public function mount(?AdminPlan $plan = null): void
    {
        $this->plan = $plan?->exists ? $plan : new AdminPlan();
        $this->isEditing = $this->plan->exists;

        $this->form = [
            'name' => (string) ($this->plan->name ?? ''),
            'slug' => (string) ($this->plan->slug ?? ''),
            'status' => (string) (int) ($this->plan->status ?? true),
            'featured' => (string) (int) ($this->plan->featured ?? false),
            'currency' => CurrencyCatalog::normalizeCode((string) ($this->plan->currency ?: 'USD')),
            'price' => (float) ($this->plan->price ?? 0),
            'type' => (string) (int) ($this->plan->type ?: 1),
            'free_plan' => (string) (int) ($this->plan->free_plan ?? false),
            'default_signup_plan' => (string) (int) ($this->plan->default_signup_plan ?? false),
            'trial_day' => (int) ($this->plan->trial_day ?? 0),
            'position' => (int) ($this->plan->position ?? 0),
            'desc' => (string) ($this->plan->desc ?? ''),
        ];

        $this->permissionsState = $this->permissionSchema()->mapToState($this->plan->permissions ?? []);
    }

    public function save(): void
    {
        $this->form['name'] = trim((string) ($this->form['name'] ?? ''));
        $this->form['slug'] = trim((string) ($this->form['slug'] ?? ''));
        $this->form['desc'] = trim((string) ($this->form['desc'] ?? ''));

        $validated = $this->validate($this->rules(), $this->messages());
        $isDefaultSignupPlan = (bool) $validated['form']['default_signup_plan'];
        $isFreePlan = (bool) $validated['form']['free_plan'];
        $isEnabled = (bool) $validated['form']['status'];

        if ($isDefaultSignupPlan && ! $isFreePlan) {
            $this->addError('form.default_signup_plan', __('The default signup plan must also be a free plan.'));

            return;
        }

        if ($isDefaultSignupPlan && ! $isEnabled) {
            $this->addError('form.default_signup_plan', __('The default signup plan must be enabled.'));

            return;
        }

        $payload = [
            'name' => trim($validated['form']['name']),
            'slug' => $this->uniqueSlug($validated['form']['slug'] ?: $validated['form']['name'], $this->isEditing ? $this->plan : null),
            'status' => $isEnabled,
            'featured' => (bool) $validated['form']['featured'],
            'currency' => CurrencyCatalog::normalizeCode($validated['form']['currency']),
            'price' => $validated['form']['price'] ?? 0,
            'type' => (int) $validated['form']['type'],
            'free_plan' => $isFreePlan,
            'default_signup_plan' => $isDefaultSignupPlan,
            'trial_day' => $validated['form']['trial_day'] ?? 0,
            'position' => $validated['form']['position'] ?? 0,
            'desc' => $validated['form']['desc'] ?? '',
            'permissions' => $this->permissionSchema()->normalize($this->permissionsState),
        ];

        if ($this->isEditing) {
            DB::transaction(function () use ($payload, $isDefaultSignupPlan): void {
                if ($isDefaultSignupPlan) {
                    AdminPlan::query()
                        ->whereKeyNot($this->plan->id)
                        ->where('default_signup_plan', true)
                        ->update(['default_signup_plan' => false]);
                }

                $this->plan->update($payload);
            });

            log_activity('admin.plans.update', 'Updated a finance plan.', [
                'subject' => $this->plan,
                'metadata' => [
                    'plan' => $this->plan->name,
                    'status' => $this->plan->status ? 'enabled' : 'disabled',
                ],
            ]);

            $this->statusMessage = __('Plan updated successfully.');

            return;
        }

        $this->plan = DB::transaction(function () use ($payload, $isDefaultSignupPlan): AdminPlan {
            if ($isDefaultSignupPlan) {
                AdminPlan::query()
                    ->where('default_signup_plan', true)
                    ->update(['default_signup_plan' => false]);
            }

            return AdminPlan::query()->create($payload);
        });
        $this->isEditing = true;

        log_activity('admin.plans.create', 'Created a finance plan.', [
            'subject' => $this->plan,
            'metadata' => [
                'plan' => $this->plan->name,
                'status' => $this->plan->status ? 'enabled' : 'disabled',
            ],
        ]);

        session()->flash('status', __('Plan created successfully.'));
        $this->redirectRoute('admin-plans.edit', ['plan' => $this->plan->id], navigate: true);
    }

    public function delete(): void
    {
        if (! $this->isEditing || ! $this->plan?->exists) {
            return;
        }

        $metadata = [
            'plan' => $this->plan->name,
            'status' => $this->plan->status ? 'enabled' : 'disabled',
        ];

        User::query()->where('plan_id', $this->plan->id)->update([
            'plan_id' => null,
            'plan_started_at' => null,
            'plan_expires_at' => null,
        ]);

        $deletedPlanId = $this->plan->id;
        $this->plan->delete();

        log_activity('admin.plans.delete', 'Deleted a finance plan.', [
            'subject_type' => AdminPlan::class,
            'subject_id' => $deletedPlanId,
            'metadata' => $metadata,
        ]);

        session()->flash('status', __('Plan deleted successfully.'));
        $this->redirectRoute('admin-plans.index', navigate: true);
    }

    public function render(): View
    {
        return view('adminplans::livewire.form', [
            'plan' => $this->plan,
            'currencyOptions' => CurrencyCatalog::options(),
            'selectedCurrency' => CurrencyCatalog::find($this->form['currency']) ?? CurrencyCatalog::find('USD'),
            'permissionSections' => $this->permissionSchema()->definitions(),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => $this->isEditing ? __('Edit plan') : __('Create plan'),
        ]);
    }

    protected function rules(): array
    {
        return array_merge([
            'form.name' => ['required', 'string', 'min:2', 'max:255', 'regex:/\p{L}/u', Rule::unique('plans', 'name')->ignore($this->plan?->id)],
            'form.slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique('plans', 'slug')->ignore($this->plan?->id)],
            'form.status' => ['required', Rule::in(['0', '1'])],
            'form.featured' => ['required', Rule::in(['0', '1'])],
            'form.currency' => ['required', 'string', Rule::in(CurrencyCatalog::codes())],
            'form.price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'form.type' => ['required', Rule::in(['1', '2', '3'])],
            'form.free_plan' => ['required', Rule::in(['0', '1'])],
            'form.default_signup_plan' => ['required', Rule::in(['0', '1'])],
            'form.trial_day' => ['nullable', 'integer', 'min:-1', 'max:3650'],
            'form.position' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'form.desc' => ['nullable', 'string', 'max:5000'],
            'permissionsState' => ['nullable', 'array'],
        ], $this->permissionRules());
    }

    protected function messages(): array
    {
        return [
            'form.name.regex' => __('The plan name must contain at least one letter.'),
            'form.slug.alpha_dash' => __('The slug may only contain letters, numbers, dashes, and underscores.'),
            'form.price.decimal' => __('The price may have at most 2 decimal places.'),
            'permissionsState.*.*.min' => __('Enter a value of at least :min.'),
            'permissionsState.*.*.numeric' => __('Enter a valid number.'),
        ];
    }

    protected function permissionRules(): array
    {
        $rules = [];

        foreach ($this->permissionSchema()->definitions() as $definition) {
            $sectionKey = (string) ($definition['key'] ?? '');
            $type = $definition['type'] ?? 'toggle';

            if ($sectionKey === '' || $type === 'toggle') {
                continue;
            }

            foreach ($definition['fields'] ?? [] as $field) {
                $path = 'permissionsState.'.$sectionKey.'.'.$field['key'];
                $fieldType = $field['type'] ?? 'boolean';

                if ($fieldType === 'number') {
                    $min = $sectionKey === 'credits_usage' && $field['key'] !== 'credits_usage_limit' ? 0 : -1;
                    $rules[$path] = ['nullable', 'numeric', 'min:'.$min, 'max:1000000000'];
                } elseif ($fieldType === 'choice') {
                    $rules[$path] = ['nullable', Rule::in(collect($field['options'] ?? [])->pluck('value')->map(fn ($value) => (string) $value)->all())];
                } elseif ($fieldType === 'checkbox_list') {
                    $rules[$path] = ['nullable', 'array'];
                    $rules[$path.'.*'] = [Rule::in(collect($field['options'] ?? [])->pluck('key')->map(fn ($value) => (string) $value)->all())];
                }
            }
        }

        return $rules;
    }

    protected function uniqueSlug(string $value, ?AdminPlan $plan = null): string
    {
        $baseSlug = Str::slug($value);
        $slug = $baseSlug !== '' ? $baseSlug : 'plan';
        $counter = 2;

        while (
            AdminPlan::query()
                ->where('slug', $slug)
                ->when($plan, fn ($query) => $query->whereKeyNot($plan->id))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    protected function permissionSchema(): PlanPermissionSchema
    {
        return app(PlanPermissionSchema::class);
    }
}
