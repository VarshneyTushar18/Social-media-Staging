<?php

namespace Modules\AdminUser\Livewire;

use App\Support\NamedEntityInput;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;
use Modules\AdminUser\Models\Team;

class TeamForm extends Component
{
    public ?int $teamId = null;

    public array $form = [
        'name' => '',
        'description' => '',
    ];

    public function mount(?Team $team = null): void
    {
        abort_unless($team?->exists, 404);

        $this->teamId = (int) $team->id;
        $this->form = [
            'name' => (string) $team->name,
            'description' => (string) ($team->description ?? ''),
        ];
    }

    public function save()
    {
        $team = $this->teamRecord();

        if (! $team) {
            return;
        }

        $this->form['name'] = NamedEntityInput::normalize((string) ($this->form['name'] ?? ''));
        $this->form['description'] = trim((string) ($this->form['description'] ?? ''));

        $validated = $this->validate([
            'form.name' => NamedEntityInput::rules(2, 100),
            'form.description' => ['nullable', 'string', 'max:2000'],
        ], array_merge(NamedEntityInput::messages('form.name', __('Team name'), 2, 100), [
            'form.description.max' => __('Description must be 2000 characters or fewer.'),
        ]), [
            'form.name' => __('Team name'),
            'form.description' => __('Description'),
        ]);

        $team->update([
            'name' => $validated['form']['name'],
            'description' => $validated['form']['description'] ?: null,
            'slug' => $this->uniqueSlug($validated['form']['name']),
        ]);

        log_activity('admin.teams.update', 'Updated a team.', [
            'subject' => $team,
            'metadata' => [
                'team' => $team->name,
                'owner_user_id' => $team->owner_user_id,
            ],
        ]);

        session()->flash('status', __('Team updated successfully.'));

        return $this->redirect(route('admin-user-teams.index'), navigate: true);
    }

    public function render(): View
    {
        return view('adminuser::livewire.team-form')->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Edit team'),
        ]);
    }

    protected function teamRecord(): ?Team
    {
        return $this->teamId ? Team::query()->find($this->teamId) : null;
    }

    protected function uniqueSlug(string $value): string
    {
        $baseSlug = Str::slug($value);
        $slug = $baseSlug !== '' ? $baseSlug : 'team';
        $counter = 2;

        while (
            Team::query()
                ->where('slug', $slug)
                ->when($this->teamId, fn ($query) => $query->whereKeyNot($this->teamId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}