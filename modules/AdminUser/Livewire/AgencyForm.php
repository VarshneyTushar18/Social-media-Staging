<?php

namespace Modules\AdminUser\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Support\AdminAgencyDirectory;

class AgencyForm extends Component
{
    public ?int $agencyId = null;

    public string $agency_name = '';

    public function mount(?Agency $agency = null): void
    {
        abort_unless($agency?->exists, 404);

        $this->agencyId = (int) $agency->id;
        $this->agency_name = (string) $agency->name;
        $agency->load('owner');
    }

    public function save(): void
    {
        $agency = $this->agencyRecord();
        abort_if(! $agency, 404);

        $validated = $this->validate([
            'agency_name' => ['required', 'string', 'max:255'],
        ], [], [
            'agency_name' => __('Agency name'),
        ]);

        $previousName = (string) $agency->name;

        $agency->update([
            'name' => trim($validated['agency_name']),
        ]);

        $owner = $agency->owner;

        if ($owner) {
            $primaryProject = \Modules\AppAgencyOnboarding\Models\AgencyProject::query()
                ->where('owner_user_id', $owner->id)
                ->orderBy('id')
                ->first();

            if ($primaryProject && trim((string) $primaryProject->name) === trim($previousName)) {
                $primaryProject->update(['name' => trim($validated['agency_name'])]);
            }
        }

        log_activity('admin.agencies.update', 'Updated agency workspace details.', [
            'causer_user_id' => auth()->id(),
            'subject' => $agency,
            'area' => 'admin',
            'metadata' => [
                'agency' => $agency->name,
                'agency_id' => $agency->id,
            ],
        ]);

        session()->flash('status', __('Agency updated successfully.'));
    }

    public function render(): View
    {
        $agency = $this->agencyRecord();
        abort_if(! $agency, 404);

        $directory = app(AdminAgencyDirectory::class);

        return view('adminuser::livewire.agency-form', [
            'agency' => $agency,
            'teamCount' => $directory->teamCountForAgency($agency),
            'memberCount' => $directory->memberCountForAgency($agency),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Manage agency'),
        ]);
    }

    protected function agencyRecord(): ?Agency
    {
        if (! $this->agencyId) {
            return null;
        }

        return Agency::query()->with(['owner.plan'])->find($this->agencyId);
    }
}