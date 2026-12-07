<?php

namespace Modules\AppTeams\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\AdminPlans\Support\DefaultSignupPlanResolver;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAffiliate\Support\AffiliateService;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppTeams\Models\TeamInvitation;
use Modules\AppTeams\Notifications\TeamMemberProvisionedNotification;

class TeamMemberProvisioner
{
    public function __construct(
        protected AffiliateService $affiliate,
        protected DefaultSignupPlanResolver $defaultSignupPlanResolver,
        protected AgencyOnboarding $onboarding,
    ) {}

    /**
     * @param  list<string>  $permissions
     * @param  list<int>  $managedAccountIds
     */
    public function provision(
        Team $team,
        User $inviter,
        string $name,
        string $username,
        string $email,
        string $password,
        array $permissions,
        array $managedAccountIds,
        string $message = '',
    ): User {
        return DB::transaction(function () use (
            $team,
            $inviter,
            $name,
            $username,
            $email,
            $password,
            $permissions,
            $managedAccountIds,
            $message,
        ): User {
            $defaultPlan = $this->defaultSignupPlanResolver->resolve();
            $planId = $defaultPlan?->id ?? $inviter->plan_id;
            $timezone = (string) ($inviter->timezone ?: config('app.timezone', 'UTC'));

            $user = User::query()->create([
                'name' => trim($name),
                'username' => strtolower(trim($username)),
                'email' => strtolower(trim($email)),
                'password' => $password,
                'timezone' => $timezone,
                'email_verified_at' => now(),
                'team_provisioned_member' => true,
                'plan_id' => $planId,
                'plan_started_at' => $planId ? now() : null,
                'plan_expires_at' => null,
                'onboarding_plan_chosen_at' => now(),
                'referral_code' => $this->affiliate->generateReferralCode(strtolower(trim($username))),
            ]);

            $this->affiliate->ensureProfile($user);
            $this->onboarding->markOnboardingPlanChosen($user);

            $encodedPermissions = json_encode(array_values($permissions), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $encodedManagedAccounts = json_encode(
                array_values($managedAccountIds),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            );

            $team->members()->syncWithoutDetaching([
                $user->id => [
                    'role' => 'member',
                    'permissions' => $encodedPermissions,
                    'managed_account_ids' => $encodedManagedAccounts,
                ],
            ]);

            TeamInvitation::query()->create([
                'team_id' => $team->id,
                'invited_by_user_id' => $inviter->id,
                'invited_user_id' => $user->id,
                'accepted_by_user_id' => $user->id,
                'email' => $user->email,
                'invite_code' => strtoupper(Str::random(8)),
                'role' => 'member',
                'permissions' => $permissions,
                'status' => 'accepted',
                'message' => trim($message) !== '' ? trim($message) : null,
                'expires_at' => now()->addYear(),
                'accepted_at' => now(),
                'metadata' => [
                    'delivery' => 'provisioned',
                    'managed_account_ids' => $managedAccountIds,
                ],
            ]);

            $user->notify(new TeamMemberProvisionedNotification(
                $team,
                $password,
                trim($message),
                (string) ($inviter->name ?: $inviter->username),
            ));

            log_activity('teams.member.provision', 'Provisioned a team member account.', [
                'causer_user_id' => $inviter->id,
                'subject' => $user,
                'area' => 'teams',
                'metadata' => [
                    'team_id' => $team->id,
                    'team' => $team->name,
                    'email' => $user->email,
                ],
            ]);

            return $user;
        });
    }
}