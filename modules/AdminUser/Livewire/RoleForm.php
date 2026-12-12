<?php

namespace Modules\AdminUser\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Modules\AdminUser\Models\AdminRole;
use Modules\AdminUser\Models\User;
use Modules\AdminUser\Support\AdminPermissionCatalog;

class RoleForm extends Component
{
    public ?int $roleId = null;

    public array $form = [
        'name' => '',
        'slug' => '',
        'description' => '',
    ];

    public array $selectedPermissions = [];

    public function mount(?AdminRole $role = null): void
    {
        if ($role?->exists) {
            $this->roleId = (int) $role->id;
            $this->form = [
                'name' => (string) $role->name,
                'slug' => (string) $role->slug,
                'description' => (string) ($role->description ?? ''),
            ];
            $this->selectedPermissions = collect($role->permissions ?? [])->values()->all();
        }
    }

    public function save()
    {
        $role = $this->roleRecord();

        foreach (['name', 'slug', 'description'] as $field) {
            $this->form[$field] = trim((string) ($this->form[$field] ?? ''));
        }

        $allowedPermissions = collect(AdminPermissionCatalog::groups())
            ->flatMap(fn (array $group) => collect($group['permissions'] ?? [])->pluck('key'))
            ->merge($role?->permissions ?? [])
            ->filter(fn ($key) => is_string($key) && $key !== '')
            ->unique()
            ->values()
            ->all();

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'min:2', 'max:255', 'regex:/\p{L}/u', Rule::unique('admin_roles', 'name')->ignore($this->roleId)],
            'form.slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique('admin_roles', 'slug')->ignore($this->roleId)],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'selectedPermissions' => ['nullable', 'array'],
            'selectedPermissions.*' => ['string', 'max:255', Rule::in($allowedPermissions)],
        ], [
            'form.name.regex' => __('The role name must contain at least one letter.'),
            'form.slug.alpha_dash' => __('The slug may only contain letters, numbers, dashes, and underscores.'),
            'selectedPermissions.*.in' => __('One or more selected permissions are not valid.'),
        ], [
            'form.name' => __('Role name'),
            'form.slug' => __('Slug'),
            'form.description' => __('Description'),
        ]);

        $payload = [
            'name' => $validated['form']['name'],
            'slug' => $this->uniqueSlug($validated['form']['slug'] ?: $validated['form']['name']),
            'description' => $validated['form']['description'] ?: null,
            'permissions' => array_values(array_unique($validated['selectedPermissions'] ?? [])),
        ];

        if ($role) {
            $role->update($payload);

            log_activity('admin.roles.update', 'Updated a user role.', [
                'subject' => $role,
                'metadata' => [
                    'role' => $role->name,
                    'permissions' => count($role->permissions ?? []),
                ],
            ]);

            session()->flash('status', __('User role updated successfully.'));

            return;
        }

        $role = AdminRole::query()->create($payload);
        $this->roleId = (int) $role->id;

        log_activity('admin.roles.create', 'Created a user role.', [
            'subject' => $role,
            'metadata' => [
                'role' => $role->name,
                'permissions' => count($role->permissions ?? []),
            ],
        ]);

        return redirect()
            ->route('admin-user-roles.edit', $role)
            ->with('status', __('User role created successfully.'));
    }

    public function deleteRole()
    {
        $role = $this->roleRecord();

        if (! $role) {
            return;
        }

        $metadata = [
            'role' => $role->name,
            'permissions' => count($role->permissions ?? []),
        ];

        User::query()->where('role_id', $role->id)->update(['role_id' => null]);
        $role->delete();

        log_activity('admin.roles.delete', 'Deleted a user role.', [
            'subject_type' => AdminRole::class,
            'subject_id' => $this->roleId,
            'metadata' => $metadata,
        ]);

        return redirect()
            ->route('admin-user-roles.index')
            ->with('status', __('User role deleted successfully.'));
    }

    public function render(): View
    {
        $role = $this->roleRecord();

        return view('adminuser::livewire.role-form', [
            'role' => $role ?? new AdminRole(),
            'isEditing' => $role !== null,
            'permissionGroups' => AdminPermissionCatalog::groups(),
            'users' => $role
                ? User::query()->where('role_id', $role->id)->orderBy('name')->get(['id', 'name', 'username', 'email'])
                : collect(),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => $role ? __('Edit user role') : __('Create user role'),
        ]);
    }

    protected function roleRecord(): ?AdminRole
    {
        return $this->roleId ? AdminRole::query()->find($this->roleId) : null;
    }

    protected function uniqueSlug(string $value): string
    {
        $baseSlug = Str::slug($value);
        $slug = $baseSlug !== '' ? $baseSlug : 'role';
        $counter = 2;

        while (
            AdminRole::query()
                ->where('slug', $slug)
                ->when($this->roleId, fn ($query) => $query->whereKeyNot($this->roleId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
