<?php

namespace Modules\AdminUser\Support;

use Illuminate\Support\Facades\DB;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\User;
class AdminAgencyLifecycle
{
    public function __construct(
        protected AdminAgencyDestroyer $destroyer,
        protected AdminAgencyImpact $impact,
    ) {}

    public function suspend(Agency $agency, User $actor, string $reason, ?string $note = null): void
    {
        $this->assertCanManage($agency, $actor);

        $agency->forceFill([
            'status' => 'suspended',
            'suspended_at' => now(),
            'suspend_reason' => $reason,
            'suspend_note' => $note,
        ])->save();

        log_activity('admin.agencies.suspend', 'Suspended an agency workspace.', [
            'subject' => $agency,
            'causer_user_id' => $actor->id,
            'metadata' => [
                'agency_id' => $agency->id,
                'owner_user_id' => $agency->owner_user_id,
                'reason' => $reason,
                'note' => $note,
            ],
        ]);
    }

    public function reactivate(Agency $agency, User $actor): void
    {
        $this->assertCanManage($agency, $actor);

        $agency->forceFill([
            'status' => 'active',
            'suspended_at' => null,
            'suspend_reason' => null,
            'suspend_note' => null,
        ])->save();

        log_activity('admin.agencies.reactivate', 'Reactivated an agency workspace.', [
            'subject' => $agency,
            'causer_user_id' => $actor->id,
            'metadata' => [
                'agency_id' => $agency->id,
                'owner_user_id' => $agency->owner_user_id,
            ],
        ]);
    }

    public function softDelete(Agency $agency, User $actor): void
    {
        $this->assertCanDelete($agency, $actor);

        $counts = $this->impact->forAgency($agency);

        DB::transaction(function () use ($agency): void {
            if (method_exists($agency, 'delete')) {
                $agency->delete();
            }
        });

        log_activity('admin.agencies.soft_delete', 'Soft-deleted an agency workspace.', [
            'subject_type' => Agency::class,
            'subject_id' => $agency->id,
            'causer_user_id' => $actor->id,
            'metadata' => array_merge(['agency_id' => $agency->id], $counts),
        ]);
    }

    public function hardDelete(Agency $agency, User $actor): void
    {
        $this->assertCanDelete($agency, $actor);
        $this->destroyer->destroy($agency, $actor);
    }

    public function assertCanManage(Agency $agency, User $actor): void
    {
        abort_unless($actor->isSuperAdmin(), 403);

        if (AdminAgencyConfig::isInternalAgency($agency)) {
            throw new \RuntimeException(__('This is the platform owner account and cannot be changed.'));
        }
    }

    public function assertCanDelete(Agency $agency, User $actor): void
    {
        abort_unless($actor->isSuperAdmin(), 403);

        if (AdminAgencyConfig::isInternalAgency($agency)) {
            throw new \RuntimeException(__('This is the platform owner account and cannot be deleted.'));
        }

        if (AdminAgencyStatus::hasActivePaidSubscription($agency->owner)) {
            throw new \RuntimeException(__('Cancel billing first. Delete unlocks once the subscription ends.'));
        }
    }
}