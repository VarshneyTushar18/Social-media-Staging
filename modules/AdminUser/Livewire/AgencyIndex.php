<?php

namespace Modules\AdminUser\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Support\AdminAgencyDestroyer;
use Modules\AdminUser\Support\AdminAgencyDirectory;

#[Title('Agency')]
class AgencyIndex extends Component
{
    public function deleteAgency(int $agencyId): void
    {
        $agency = Agency::query()->with('owner')->find($agencyId);

        if (! $agency) {
            return;
        }

        $actor = auth()->user();

        if (! $actor) {
            return;
        }

        try {
            app(AdminAgencyDestroyer::class)->destroy($agency, $actor);
        } catch (\RuntimeException $exception) {
            session()->flash('error', $exception->getMessage());

            return;
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('error', __('Could not delete the agency workspace. No changes were saved. Check application logs for agency #:id.', [
                'id' => (int) $agency->id,
            ]));

            return;
        }

        session()->flash('status', __('Agency and all related workspace data were deleted.'));
    }

    public function render(): View
    {
        $directory = app(AdminAgencyDirectory::class);
        $agencies = $directory->agenciesForAdmin();
        $metrics = $directory->metrics($agencies);

        $rows = $agencies->map(function ($agency) use ($directory): array {
            return [
                'agency' => $agency,
                'projects' => $directory->projectCountForAgency($agency),
                'teams' => $directory->teamCountForAgency($agency),
                'members' => $directory->memberCountForAgency($agency),
            ];
        });

        return view('adminuser::livewire.agencies-index', [
            'agencies' => $agencies,
            'rows' => $rows,
            'metrics' => $metrics,
            'authUser' => auth()->user(),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Agency'),
        ]);
    }
}