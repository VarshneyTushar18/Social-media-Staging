<?php

namespace Modules\AdminUser\Support;

use Illuminate\Support\Carbon;
use Modules\AdminPaymentSubscriptions\Models\PaymentSubscription;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppCredits\Support\CreditService;

class AdminUserDetailResolver
{
    /**
     * @return array<string, mixed>
     */
    public function resolve(User $user): array
    {
        $user->loadMissing([
            'plan',
            'nextPlan',
            'role',
            'referredBy',
            'teams' => fn ($query) => $query->with(['agencyProject', 'owner'])->orderByPivot('created_at'),
        ]);

        $ownedAgency = Agency::query()->where('owner_user_id', $user->id)->first();
        $agencyNamesByOwner = $this->agencyNamesByOwnerIds(
            $user->teams->pluck('owner_user_id')->filter()->map(fn ($id) => (int) $id)->unique()->all()
        );

        /** @var Team|null $primaryTeam */
        $primaryTeam = $user->teams->first();

        $isCustomerProfile = $ownedAgency !== null
            || $user->isTeamProvisionedMember()
            || $user->teams->isNotEmpty();

        $common = array_merge($this->identityBlock($user), [
            'account_status' => $this->accountStatus($user, $isCustomerProfile),
            'access' => $this->accessBlock($user),
            'plan_status' => $this->planStatusSummary($user),
            'plan_started_at' => $this->formatDate($user->plan_started_at),
            'next_plan' => $user->nextPlan?->name,
            'subscription' => $this->subscriptionSummary($user),
            'referral' => $this->referralBlock($user),
            'credit_balance' => $this->creditBalanceLabel($user),
        ]);

        if ($ownedAgency) {
            $memberTeams = $this->memberTeamRows($user, $agencyNamesByOwner, excludeOwnedTeamLead: true);

            return array_merge($common, [
                'type' => 'owner',
                'tag' => __('AGENCY OWNER'),
                'plan' => $user->plan?->name,
                'plan_expiry' => $this->formatDate($user->plan_expires_at),
                'plan_expiry_empty_label' => __('No expiry set'),
                'created_at' => $this->formatDate($user->created_at),
                'agency' => null,
                'project' => null,
                'team' => null,
                'added_at' => null,
                'agency_workspace' => $this->ownerWorkspaceSummary($ownedAgency, $user),
                'member_teams' => $memberTeams,
            ]);
        }

        $isMember = $user->isTeamProvisionedMember() || $user->teams->isNotEmpty();

        if ($isMember) {
            $pivotCreated = $primaryTeam?->pivot?->created_at;
            $agencyName = null;
            $project = null;
            $teamName = null;
            $addedAt = null;
            if ($primaryTeam) {
                $agencyName = $this->agencyNameForTeam($primaryTeam, $agencyNamesByOwner);
                $project = $primaryTeam->agencyProject?->name;
                $teamName = $primaryTeam->name;
                $addedAt = $this->formatDate($pivotCreated);
            } elseif ($user->active_agency_project_id) {
                $agencyProject = AgencyProject::query()->find((int) $user->active_agency_project_id);
                if ($agencyProject) {
                    $project = $agencyProject->name;
                    $agencyName = Agency::query()
                        ->where('owner_user_id', (int) $agencyProject->owner_user_id)
                        ->value('name');
                }
            }

            return array_merge($common, [
                'type' => 'member',
                'tag' => __('TEAM MEMBER'),
                'plan' => null,
                'plan_expiry' => null,
                'plan_expiry_empty_label' => null,
                'created_at' => $this->formatDate($user->created_at),
                'agency' => $agencyName,
                'project' => $project,
                'team' => $teamName,
                'added_at' => $addedAt,
                'agency_workspace' => null,
                'member_teams' => [],
            ]);
        }

        return array_merge($common, [
            'type' => 'member',
            'tag' => __('USER'),
            'plan' => $user->plan?->name,
            'plan_expiry' => $this->formatDate($user->plan_expires_at),
            'plan_expiry_empty_label' => __('No expiry set'),
            'created_at' => $this->formatDate($user->created_at),
            'agency' => null,
            'project' => null,
            'team' => null,
            'added_at' => null,
            'agency_workspace' => null,
            'member_teams' => [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function identityBlock(User $user): array
    {
        return [
            'name' => (string) $user->name,
            'email' => (string) ($user->email ?? ''),
            'avatar_url' => $user->avatar_url,
            'initials' => $user->initials(),
            'user_id' => (int) $user->id,
            'username' => filled($user->username) ? '@'.ltrim((string) $user->username, '@') : null,
            'email_verified' => $user->email_verified_at
                ? $this->formatDate($user->email_verified_at)
                : null,
            'email_verified_label' => $user->email_verified_at
                ? __('Verified')
                : __('Not verified'),
        ];
    }

    /**
     * @return array{label: string, variant: string}
     */
    protected function accountStatus(User $user, bool $isCustomerProfile): array
    {
        $needsRoleReview = ! $user->isSuperAdmin()
            && ! $isCustomerProfile
            && blank($user->role_id);

        $needsReview = blank($user->email)
            || blank($user->plan_id)
            || $needsRoleReview;

        return [
            'label' => $needsReview ? __('Needs review') : __('Ready'),
            'variant' => $needsReview ? 'danger' : 'success',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function accessBlock(User $user): array
    {
        return [
            'admin_role' => $user->role?->name,
            'is_super_admin' => $user->isSuperAdmin(),
            'can_access_admin' => $user->canAccessAdmin(),
            'two_factor_enabled' => filled($user->two_factor_secret),
        ];
    }

    /**
     * @return array{label: string, variant: string}
     */
    protected function planStatusSummary(User $user): array
    {
        if (! $user->plan) {
            return ['label' => __('No plan'), 'variant' => 'neutral'];
        }

        if ($user->isInPlanTrial()) {
            return ['label' => __('Trial'), 'variant' => 'primary'];
        }

        if ($user->hasActivePlan()) {
            return ['label' => __('Active'), 'variant' => 'success'];
        }

        return ['label' => __('Expired'), 'variant' => 'danger'];
    }

    /**
     * @return array{label: string, variant: string, changed_at: ?string}|null
     */
    protected function subscriptionSummary(User $user): ?array
    {
        $subscription = PaymentSubscription::query()
            ->where('uid', $user->id)
            ->orderByDesc('changed')
            ->orderByDesc('created')
            ->first();

        if (! $subscription) {
            return null;
        }

        return [
            'label' => $subscription->statusLabel(),
            'variant' => $subscription->statusVariant(),
            'changed_at' => $subscription->changedAtFormatted('j M Y'),
        ];
    }

    /**
     * @return array{code: ?string, referred_by: ?string}
     */
    protected function referralBlock(User $user): array
    {
        $referredBy = null;

        if ($user->referredBy) {
            $name = trim((string) $user->referredBy->name);
            $email = trim((string) ($user->referredBy->email ?? ''));
            $referredBy = $name !== '' ? $name : $email;
            if ($name !== '' && $email !== '') {
                $referredBy = $name.' ('.$email.')';
            }
        }

        return [
            'code' => filled($user->referral_code) ? (string) $user->referral_code : null,
            'referred_by' => $referredBy,
        ];
    }

    protected function creditBalanceLabel(User $user): ?string
    {
        $summary = app(CreditService::class)->summary($user);

        if ($summary['unlimited'] ?? false) {
            return __('Unlimited');
        }

        $remaining = $summary['total_remaining'];

        return $remaining === null ? null : (string) (int) $remaining;
    }

    /**
     * @return array{
     *     name: string,
     *     status: array{label: string, variant: string},
     *     last_active: ?string,
     *     teams_count: int,
     *     members_count: int,
     *     projects_count: int,
     *     agency_id: int
     * }
     */
    protected function ownerWorkspaceSummary(Agency $agency, User $owner): array
    {
        $ownerUserId = (int) $owner->id;
        $projectIds = AgencyProject::query()
            ->where('owner_user_id', $ownerUserId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $projectsCount = count($projectIds);

        $workspaceTeams = Team::query()
            ->forAgencyWorkspace($ownerUserId, $projectIds)
            ->withCount('members')
            ->get();

        $lastActive = AdminAgencyConfig::resolveLastActiveAt($agency, $owner);

        $status = ['label' => $agency->statusLabel(), 'variant' => $agency->statusBadgeVariant()];

        if ((string) $agency->status === 'suspended') {
            $status = ['label' => __('Inactive'), 'variant' => 'neutral'];
        } elseif ($agency->isActive()) {
            $status = ['label' => __('Active'), 'variant' => 'success'];
        }

        return [
            'name' => $agency->displayName(),
            'status' => $status,
            'last_active' => $this->formatDate($lastActive),
            'teams_count' => $workspaceTeams->count(),
            'members_count' => (int) $workspaceTeams->sum('members_count'),
            'projects_count' => $projectsCount,
            'agency_id' => (int) $agency->id,
        ];
    }

    /**
     * @param  array<int, int>  $ownerIds
     * @return array<int, string>
     */
    protected function agencyNamesByOwnerIds(array $ownerIds): array
    {
        if ($ownerIds === []) {
            return [];
        }

        return Agency::query()
            ->whereIn('owner_user_id', $ownerIds)
            ->pluck('name', 'owner_user_id')
            ->all();
    }

    /**
     * @param  array<int, string>  $agencyNamesByOwner
     * @return array<int, array{team: string, agency: string|null, project: string|null, added_at: string|null}>
     */
    protected function memberTeamRows(User $user, array $agencyNamesByOwner, bool $excludeOwnedTeamLead): array
    {
        return $user->teams
            ->filter(function (Team $team) use ($user, $excludeOwnedTeamLead): bool {
                if (! $excludeOwnedTeamLead) {
                    return true;
                }

                return (int) $team->owner_user_id !== (int) $user->id;
            })
            ->map(fn (Team $team) => [
                'team' => (string) $team->name,
                'agency' => $this->agencyNameForTeam($team, $agencyNamesByOwner),
                'project' => $team->agencyProject?->name,
                'added_at' => $this->formatDate($team->pivot?->created_at),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $agencyNamesByOwner
     */
    protected function agencyNameForTeam(Team $team, array $agencyNamesByOwner): ?string
    {
        $ownerId = (int) $team->owner_user_id;

        if ($ownerId > 0 && isset($agencyNamesByOwner[$ownerId])) {
            return (string) $agencyNamesByOwner[$ownerId];
        }

        $projectName = trim((string) ($team->agencyProject?->name ?? ''));

        return $projectName !== '' ? $projectName : null;
    }

    protected function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $value instanceof Carbon ? $value : Carbon::parse($value);

        return $date->format('j M Y');
    }
}