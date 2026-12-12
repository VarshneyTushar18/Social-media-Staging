<?php

namespace Modules\AdminUser\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Support\AdminAgencyImpact;
use Modules\AdminUser\Support\AdminAgencyLifecycle;
use Modules\AdminUser\Support\AdminAgencyListQuery;
use Modules\AdminUser\Support\AdminAgencyMetrics;
#[Title('Agencies')]
class AgencyIndex extends Component
{
    use WithPagination;

    protected const SUSPEND_REASONS = ['payment_dispute', 'abuse_spam', 'owner_request', 'other'];

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $plan = '';

    #[Url]
    public string $sort = 'id';

    #[Url]
    public string $direction = 'desc';

    public ?int $drawerAgencyId = null;

    public ?int $impactAgencyId = null;

    public array $impactCounts = [];

    public string $deleteConfirmName = '';

    public string $deleteMode = 'archive';

    public string $suspendReason = 'payment_dispute';

    public string $suspendNote = '';

    public bool $impersonateReadOnly = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingPlan(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sort === $field) {
            $this->direction = $this->direction === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $field;
            $this->direction = 'asc';
        }

        $this->resetPage();
    }

    public function openDrawer(int $agencyId): void
    {
        $this->drawerAgencyId = $agencyId;
        $this->loadImpact($agencyId);
    }

    public function closeDrawer(): void
    {
        $this->drawerAgencyId = null;
    }

    public function loadImpact(int $agencyId): void
    {
        $agency = Agency::query()->with('owner.plan')->find($agencyId);

        if (! $agency) {
            $this->impactCounts = [];

            return;
        }

        $this->impactAgencyId = $agencyId;
        $this->impactCounts = app(AdminAgencyImpact::class)->forAgency($agency);
    }

    public function suspendAgency(int $agencyId): void
    {
        $agency = Agency::query()->with('owner')->findOrFail($agencyId);
        $actor = auth()->user();

        abort_unless($actor?->isSuperAdmin(), 403);

        $this->suspendNote = trim($this->suspendNote);

        $validator = Validator::make([
            'suspendReason' => $this->suspendReason,
            'suspendNote' => $this->suspendNote,
        ], [
            'suspendReason' => ['required', 'string', Rule::in(self::SUSPEND_REASONS)],
            'suspendNote' => ['nullable', 'string', 'max:1000'],
        ], [
            'suspendReason.required' => __('Select a suspension reason.'),
            'suspendReason.in' => __('Select a valid suspension reason.'),
            'suspendNote.max' => __('The note may not be greater than :max characters.'),
        ]);

        if ($validator->fails()) {
            $this->dispatch('agency-toast', message: $validator->errors()->first(), tone: 'warning');

            return;
        }

        try {
            app(AdminAgencyLifecycle::class)->suspend(
                $agency,
                $actor,
                $this->suspendReason,
                $this->suspendNote !== '' ? $this->suspendNote : null,
            );
        } catch (\RuntimeException $exception) {
            $this->dispatch('agency-toast', message: $exception->getMessage(), tone: 'danger');

            return;
        }

        $this->suspendNote = '';
        $this->closeDrawer();
        $this->dispatch('agency-toast', message: __('Agency suspended'), tone: 'success');
    }

    public function reactivateAgency(int $agencyId): void
    {
        $agency = Agency::query()->with('owner')->findOrFail($agencyId);
        $actor = auth()->user();

        abort_unless($actor?->isSuperAdmin(), 403);

        try {
            app(AdminAgencyLifecycle::class)->reactivate($agency, $actor);
        } catch (\RuntimeException $exception) {
            $this->dispatch('agency-toast', message: $exception->getMessage(), tone: 'danger');

            return;
        }

        $this->dispatch('agency-toast', message: __('Agency reactivated'), tone: 'success');
    }

    public function softDeleteAgency(int $agencyId): void
    {
        $agency = Agency::query()->with('owner')->findOrFail($agencyId);
        $actor = auth()->user();

        abort_unless($actor?->isSuperAdmin(), 403);

        if (! in_array($this->deleteMode, ['archive', 'everything'], true)) {
            $this->dispatch('agency-toast', message: __('Select a valid delete option.'), tone: 'warning');

            return;
        }

        if (mb_strlen($this->deleteConfirmName) > 255 || strcasecmp(trim($this->deleteConfirmName), trim($agency->displayName())) !== 0) {
            $this->dispatch('agency-toast', message: __('Type the exact agency name to confirm deletion.'), tone: 'warning');

            return;
        }

        $deleteEverything = $this->deleteMode === 'everything';

        try {
            if ($deleteEverything) {
                app(AdminAgencyLifecycle::class)->hardDelete($agency, $actor);
            } else {
                app(AdminAgencyLifecycle::class)->softDelete($agency, $actor);
            }
        } catch (\RuntimeException $exception) {
            $this->dispatch('agency-toast', message: $exception->getMessage(), tone: 'danger');

            return;
        }

        $this->deleteConfirmName = '';
        $this->deleteMode = 'archive';
        $this->closeDrawer();
        $this->dispatch(
            'agency-toast',
            message: $deleteEverything
                ? __('Agency, owner account and workspace data deleted')
                : __('Agency archived. The owner account was kept.'),
            tone: 'success',
        );
    }

    public function prepareDeleteDialog(int $agencyId): void
    {
        $this->deleteConfirmName = '';
        $this->deleteMode = 'archive';
        $this->loadImpact($agencyId);
    }

    public function render(): View
    {
        $metrics = app(AdminAgencyMetrics::class)->summarize();
        $planOptions = app(AdminAgencyMetrics::class)->planFilters();

        $filters = [
            'search' => $this->search,
            'status' => $this->status,
            'plan' => $this->plan,
            'sort' => $this->sort,
            'direction' => $this->direction,
        ];

        $listQuery = app(AdminAgencyListQuery::class);

        if ($this->status !== '') {
            $allRows = $listQuery->allRows($filters);
            $page = $this->getPage();
            $perPage = (int) config('admin_agencies.per_page', 20);
            $slice = collect($allRows)->forPage($page, $perPage)->values();
            $paginator = new LengthAwarePaginator(
                $slice,
                count($allRows),
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()],
            );
            $rows = $slice->all();
        } else {
            $result = $listQuery->paginated($filters);
            $paginator = $result['paginator'];
            $rows = $result['rows'];
        }

        $drawerAgency = null;
        $drawerRow = null;

        if ($this->drawerAgencyId) {
            $drawerAgency = Agency::query()->with(['owner.plan'])->find($this->drawerAgencyId);
            $drawerRow = collect($rows)->first(fn (array $row) => (int) $row['agency']->id === (int) $this->drawerAgencyId);
        }

        $teamsForDrawer = $drawerAgency
            ? \Modules\AdminUser\Models\Team::query()
                ->where('owner_user_id', (int) $drawerAgency->owner_user_id)
                ->with(['members'])
                ->orderBy('name')
                ->get()
            : collect();

        return view('adminuser::livewire.agencies-index', [
            'metrics' => $metrics,
            'rows' => $rows,
            'paginator' => $paginator,
            'planOptions' => $planOptions,
            'authUser' => auth()->user(),
            'drawerAgency' => $drawerAgency,
            'drawerRow' => $drawerRow,
            'teamsForDrawer' => $teamsForDrawer,
            'drawerImpact' => $this->drawerAgencyId === $this->impactAgencyId ? $this->impactCounts : [],
            'impactAgencyId' => $this->impactAgencyId,
            'impactCounts' => $this->impactCounts,
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Agencies'),
        ]);
    }
}