<?php

namespace Modules\AdminUser\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Support\AdminTeamListQuery;

#[Title('Agency Team Management')]
class TeamIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $agency_id = '';

    #[Url]
    public string $owner_id = '';

    #[Url]
    public string $status = '';

    public ?int $detailsTeamId = null;

    public ?int $editTeamId = null;

    public array $editForm = [
        'name' => '',
        'description' => '',
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function applyFilters(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->agency_id = '';
        $this->owner_id = '';
        $this->status = '';
        $this->resetPage();
    }

    public function openTeamDetails(int $teamId): void
    {
        $this->closeTeamEdit();
        $this->detailsTeamId = $teamId;
    }

    public function closeTeamDetails(): void
    {
        $this->detailsTeamId = null;
    }

    public function openTeamEdit(int $teamId): void
    {
        $team = Team::query()->find($teamId);

        if (! $team) {
            return;
        }

        $this->closeTeamDetails();
        $this->editTeamId = (int) $team->id;
        $this->editForm = [
            'name' => (string) $team->name,
            'description' => (string) ($team->description ?? ''),
        ];
    }

    public function closeTeamEdit(): void
    {
        $this->editTeamId = null;
        $this->editForm = ['name' => '', 'description' => ''];
        $this->resetValidation();
    }

    public function saveTeamEdit(): void
    {
        $team = $this->editTeamId ? Team::query()->find($this->editTeamId) : null;

        if (! $team) {
            $this->closeTeamEdit();

            return;
        }

        $this->editForm['name'] = trim((string) ($this->editForm['name'] ?? ''));
        $this->editForm['description'] = trim((string) ($this->editForm['description'] ?? ''));

        $validated = $this->validate([
            'editForm.name' => ['required', 'string', 'min:2', 'max:255', 'regex:/\p{L}/u'],
            'editForm.description' => ['nullable', 'string', 'max:5000'],
        ], [
            'editForm.name.regex' => __('The team name must contain at least one letter.'),
        ], [
            'editForm.name' => __('Team name'),
            'editForm.description' => __('Description'),
        ]);

        $team->update([
            'name' => $validated['editForm']['name'],
            'description' => $validated['editForm']['description'] ?: null,
            'slug' => $this->uniqueTeamSlug($validated['editForm']['name'], (int) $team->id),
        ]);

        log_activity('admin.teams.update', 'Updated a team.', [
            'subject' => $team,
            'metadata' => [
                'team' => $team->name,
                'owner_user_id' => $team->owner_user_id,
            ],
        ]);

        $this->closeTeamEdit();
        session()->flash('status', __('Team updated successfully.'));
    }

    public function render(): View
    {
        $listQuery = app(AdminTeamListQuery::class);
        $metrics = $listQuery->metrics();
        $agenciesByOwner = $listQuery->agenciesByOwnerNames();
        $agenciesByOwnerModels = $listQuery->agenciesByOwnerModels();

        $teams = $listQuery->paginate([
            'search' => $this->search,
            'agency_id' => $this->agency_id,
            'owner_id' => $this->owner_id,
            'status' => $this->status,
        ]);

        $rows = collect($teams->items())->map(function ($team) use ($listQuery, $agenciesByOwner, $agenciesByOwnerModels) {
            $ownerId = (int) $team->owner_user_id;
            $agency = $ownerId > 0 ? $agenciesByOwnerModels->get($ownerId) : null;

            return [
                'team' => $team,
                'agency_name' => $listQuery->agencyLabelForTeam($team, $agenciesByOwner),
                'agency_host' => $listQuery->agencyHostForTeam($team),
                'status' => $listQuery->teamStatus($team, $agency),
            ];
        });

        $detailsTeam = null;
        $detailsWorkspace = null;

        if ($this->detailsTeamId) {
            $detailsTeam = Team::query()
                ->with(['owner', 'agencyProject'])
                ->find($this->detailsTeamId);

            if ($detailsTeam) {
                $detailsWorkspace = $listQuery->workspaceDetailsForTeam($detailsTeam, $agenciesByOwner);
            } else {
                $this->detailsTeamId = null;
            }
        }

        $editTeam = $this->editTeamId
            ? Team::query()->find($this->editTeamId)
            : null;

        if ($this->editTeamId && ! $editTeam) {
            $this->closeTeamEdit();
        }

        return view('adminuser::livewire.teams-index', [
            'metrics' => $metrics,
            'teams' => $teams,
            'rows' => $rows,
            'agencyOptions' => $listQuery->agencyFilterOptions(),
            'ownerOptions' => $listQuery->ownerFilterOptions(),
            'detailsTeam' => $detailsTeam,
            'detailsWorkspace' => $detailsWorkspace,
            'editTeam' => $editTeam,
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Agency Team Management'),
        ]);
    }

    protected function uniqueTeamSlug(string $value, int $teamId): string
    {
        $baseSlug = Str::slug($value);
        $slug = $baseSlug !== '' ? $baseSlug : 'team';
        $counter = 2;

        while (
            Team::query()
                ->where('slug', $slug)
                ->whereKeyNot($teamId)
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}