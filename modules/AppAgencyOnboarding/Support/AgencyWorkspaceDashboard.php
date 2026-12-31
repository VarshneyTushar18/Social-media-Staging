<?php

namespace Modules\AppAgencyOnboarding\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppCredits\Models\CreditRequest;
use Modules\AppCredits\Support\CreditBillingUser;
use Modules\AppTeams\Support\OwnedTeamService;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class AgencyWorkspaceDashboard
{
    public static function usesOwnerLayout(?User $user): bool
    {
        if ($user === null || $user->isTeamProvisionedMember()) {
            return false;
        }

        return app(AgencyOnboarding::class)->isComplete($user);
    }

    /**
     * @return array<int, array{id:int,name:string,initial:string,type_label:string,is_active:bool}>
     */
    public static function projectsSummary(User $user): array
    {
        $onboarding = app(AgencyOnboarding::class);
        $activeProject = $onboarding->activeProject($user);
        $activeId = $activeProject?->id ? (int) $activeProject->id : 0;
        $defaultProjectId = self::defaultProjectId((int) $user->id);

        return $onboarding->projectsForUser($user)
            ->map(function (AgencyProject $project) use ($activeId, $defaultProjectId): array {
                $projectId = (int) $project->id;
                $isDefault = $defaultProjectId !== null && $projectId === $defaultProjectId;

                return [
                    'id' => $projectId,
                    'name' => (string) $project->name,
                    'initial' => $project->initialLetter(),
                    'type_label' => $isDefault ? __('Default project') : __('Custom'),
                    'is_active' => $activeId > 0
                        ? $projectId === $activeId
                        : $isDefault,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{teams:int,members:int,projects:int}
     */
    public static function workspaceCounts(User $user): array
    {
        $ownerId = (int) $user->id;
        $projectIds = self::completedProjectIds($ownerId);
        $teamIds = Team::query()
            ->forAgencyWorkspace($ownerId, $projectIds)
            ->pluck('id');

        $memberCount = 0;

        if ($teamIds->isNotEmpty() && Schema::hasTable('team_user')) {
            $memberCount = (int) DB::table('team_user')
                ->whereIn('team_id', $teamIds)
                ->distinct()
                ->count('user_id');
        }

        return [
            'teams' => $teamIds->count(),
            'members' => $memberCount,
            'projects' => app(AgencyOnboarding::class)->projectsForUser($user)->count(),
        ];
    }

    /**
     * Plan caps for workspace resource cards (-1 = unlimited).
     *
     * @return array{teams: int, members_per_team: int, projects: int}
     */
    public static function workspacePlanLimits(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return [
                'teams' => -1,
                'members_per_team' => -1,
                'projects' => -1,
            ];
        }

        $ownedTeamService = app(OwnedTeamService::class);

        $maxProjects = $user->planLimit('max_agency_projects');
        if (! is_numeric($maxProjects)) {
            $maxProjects = -1;
        }

        $permissions = is_array($user->plan?->permissions) ? $user->plan->permissions : [];
        $maxMembers = array_key_exists('max_team_members', $permissions)
            ? (int) $permissions['max_team_members']
            : 5;

        return [
            'teams' => $ownedTeamService->maxOwnedTeams($user),
            'members_per_team' => $maxMembers,
            'projects' => (int) $maxProjects,
        ];
    }

    public static function formatPlanLimit(int $limit): string
    {
        return $limit < 0 ? __('Unlimited') : number_format($limit);
    }

    public static function formatUsageOfLimit(int $used, int $limit): string
    {
        return __(':used of :limit', [
            'used' => number_format($used),
            'limit' => self::formatPlanLimit($limit),
        ]);
    }

    /**
     * @return array{
     *     teams: array<int, array<string, mixed>>,
     *     projects: array<int, array<string, mixed>>,
     *     members: array<int, array<string, mixed>>
     * }
     */
    public static function directory(User $user): array
    {
        $ownerId = (int) $user->id;
        $projectIds = self::completedProjectIds($ownerId);

        $teams = Team::query()
            ->forAgencyWorkspace($ownerId, $projectIds)
            ->with(['members', 'agencyProject'])
            ->orderBy('name')
            ->get();

        $projects = app(AgencyOnboarding::class)->projectsForUser($user);

        $teamsByProject = $teams->groupBy(fn (Team $team) => (int) ($team->agency_project_id ?? 0));
        $defaultProjectId = self::defaultProjectId($ownerId);
        $ownedTeams = app(OwnedTeamService::class);
        $onboarding = app(AgencyOnboarding::class);

        $teamCards = $teams->map(function (Team $team) use ($ownerId, $ownedTeams, $user): array {
            $members = $team->members;
            $lead = self::resolveTeamLead($team, $ownerId);
            $isDefault = $ownedTeams->isDefaultOwnedTeam($team);

            return [
                'id' => (int) $team->id,
                'name' => (string) $team->name,
                'initial' => strtoupper(substr(trim((string) $team->name), 0, 1)) ?: 'T',
                'type_label' => $isDefault ? __('Default team') : __('Custom'),
                'is_default' => $isDefault,
                'members_count' => $members->count(),
                'projects_count' => (int) ($team->agency_project_id ?? 0) > 0 ? 1 : 0,
                'project_name' => $team->agencyProject?->name,
                'lead_name' => $lead?->name ?: $lead?->username ?: __('Unassigned'),
                'url' => Route::has('portal.teams') ? route('portal.teams', ['team' => $team->id]) : '#',
                'can_delete' => ! $isDefault && TeamWorkspaceAccess::userCanDeleteTeam($user, $team),
                'search_blob' => strtolower(implode(' ', array_filter([
                    $team->name,
                    $lead?->name,
                    $lead?->username,
                    $team->agencyProject?->name,
                    $isDefault ? 'default team custom' : 'custom',
                ]))),
            ];
        })->values()->all();

        $projectCards = $projects->map(function (AgencyProject $project) use ($teamsByProject, $user, $onboarding, $defaultProjectId): array {
            $linkedTeams = $teamsByProject->get((int) $project->id, collect());
            $isDefault = $defaultProjectId !== null && (int) $project->id === $defaultProjectId;
            $launchRoute = $onboarding->launchRoute($user, $project);
            $launchParams = $onboarding->launchRouteParameters($user, $project);

            return [
                'id' => (int) $project->id,
                'name' => (string) $project->name,
                'initial' => $project->initialLetter(),
                'type_label' => $isDefault ? __('Default project') : __('Custom'),
                'is_default' => $isDefault,
                'teams_count' => $linkedTeams->count(),
                'members_count' => (int) $linkedTeams->sum(fn (Team $team) => $team->members->count()),
                'category' => filled($project->industry) ? (string) $project->industry : __('—'),
                'can_delete' => $onboarding->canDeleteProject($user, $project),
                'open_url' => Route::has($launchRoute) ? route($launchRoute, $launchParams) : url('/portal/dashboard'),
                'search_blob' => strtolower(implode(' ', array_filter([
                    $project->name,
                    $project->industry,
                    $isDefault ? 'default project custom' : 'custom',
                ]))),
            ];
        })->values()->all();

        $memberRows = self::aggregateMembers($teams, $ownerId, User::query()->find($ownerId));
        $pendingCreditRequestsCount = (int) ($memberRows['pending_credit_requests_count'] ?? 0);
        $members = $memberRows['members'] ?? [];

        return [
            'teams' => $teamCards,
            'projects' => $projectCards,
            'members' => $members,
            'pending_credit_requests_count' => $pendingCreditRequestsCount,
        ];
    }

    /**
     * @return array<int, int>
     */
    protected static function defaultProjectId(int $ownerUserId): ?int
    {
        if (! Schema::hasTable('agency_projects')) {
            return null;
        }

        $id = AgencyProject::query()
            ->where('owner_user_id', $ownerUserId)
            ->whereNotNull('setup_completed_at')
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * @return array<int, int>
     */
    public static function completedProjectIdsForOwner(int $ownerUserId): array
    {
        return self::completedProjectIds($ownerUserId);
    }

    /**
     * @return array<int, int>
     */
    protected static function completedProjectIds(int $ownerUserId): array
    {
        if (! Schema::hasTable('agency_projects')) {
            return [];
        }

        return AgencyProject::query()
            ->where('owner_user_id', $ownerUserId)
            ->whereNotNull('setup_completed_at')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected static function resolveTeamLead(Team $team, int $ownerUserId): ?User
    {
        $preferredRoles = ['owner', 'lead', 'admin', 'manager'];

        foreach ($preferredRoles as $role) {
            $match = $team->members->first(fn (User $member) => strtolower((string) ($member->pivot->role ?? '')) === $role);

            if ($match !== null) {
                return $match;
            }
        }

        $nonOwnerMember = $team->members->first(fn (User $member) => (int) $member->id !== $ownerUserId);

        return $nonOwnerMember ?? $team->members->first();
    }

    /**
     * @param  Collection<int, Team>  $teams
     * @return array{members: array<int, array<string, mixed>>, pending_credit_requests_count: int}
     */
    protected static function aggregateMembers(Collection $teams, int $ownerUserId, ?User $owner = null): array
    {
        $ownerCredits = $owner && function_exists('credit_summary')
            ? credit_summary($owner)
            : ['unlimited' => true, 'limit' => null];
        $creditsUnlimited = (bool) ($ownerCredits['unlimited'] ?? true);
        $creditsLimit = $creditsUnlimited ? null : (int) ($ownerCredits['limit'] ?? 0);

        /** @var array<int, array<string, mixed>> $byUser */
        $byUser = [];

        foreach ($teams as $team) {
            foreach ($team->members as $member) {
                $userId = (int) $member->id;

                if (! isset($byUser[$userId])) {
                    $byUser[$userId] = [
                        'id' => $userId,
                        'name' => (string) ($member->name ?: $member->username),
                        'username' => (string) $member->username,
                        'email' => (string) $member->email,
                        'avatar' => self::memberAvatarPayload($member),
                        'teams' => [],
                        'roles' => [],
                        'primary_team_id' => (int) $team->id,
                        'primary_team_name' => (string) $team->name,
                        'joined_at' => $member->pivot->created_at ?? null,
                    ];
                }

                $pivotJoinedAt = $member->pivot->created_at ?? null;
                if ($pivotJoinedAt instanceof CarbonInterface) {
                    $existing = $byUser[$userId]['joined_at'] ?? null;
                    if (! $existing instanceof CarbonInterface || $pivotJoinedAt->lt($existing)) {
                        $byUser[$userId]['joined_at'] = $pivotJoinedAt;
                    }
                }

                $byUser[$userId]['teams'][] = (string) $team->name;
                $byUser[$userId]['roles'][] = (string) ($member->pivot->role ?? 'member');
            }
        }

        $pendingRequests = Schema::hasTable('credit_requests')
            ? CreditRequest::query()
                ->where('workspace_owner_user_id', $ownerUserId)
                ->where('status', CreditRequest::STATUS_PENDING)
                ->get()
                ->keyBy(fn (CreditRequest $request) => (int) $request->requester_user_id)
            : collect();

        $members = collect($byUser)
            ->sortBy(function (array $row) use ($pendingRequests): string {
                $hasPending = $pendingRequests->has((int) $row['id']);

                return ($hasPending ? '0-' : '1-').strtolower((string) $row['name']);
            })
            ->map(function (array $row) use ($ownerUserId, $creditsUnlimited, $creditsLimit, $pendingRequests): array {
                $teams = array_values(array_unique($row['teams']));
                $roles = array_values(array_unique($row['roles']));
                $primaryRole = collect($roles)->first(fn (string $role) => in_array(strtolower($role), ['owner', 'lead', 'admin', 'manager'], true))
                    ?? ($roles[0] ?? 'member');
                $isOwner = (int) $row['id'] === $ownerUserId;
                $memberUser = User::query()->find((int) $row['id']);
                $memberPool = ($memberUser && function_exists('credit_service') && ! $isOwner && CreditBillingUser::isWorkspaceMember($memberUser))
                    ? credit_service()->summaryForWorkspaceMember($memberUser)
                    : null;
                $creditsUsed = is_array($memberPool)
                    ? (int) ($memberPool['used'] ?? 0)
                    : ($memberUser && function_exists('credit_service')
                        ? (int) credit_service()->used($memberUser)
                        : 0);
                $memberSummary = $memberUser && function_exists('credit_summary') ? credit_summary($memberUser) : null;
                $primaryTeamId = (int) ($row['primary_team_id'] ?? 0);
                $primaryTeamName = (string) ($row['primary_team_name'] ?? '');
                $memberCreditsUnlimited = $creditsUnlimited && $isOwner;
                $creditsGiven = $memberCreditsUnlimited ? null : ($creditsUnlimited && is_array($memberPool)
                    ? max(0, (int) ($memberPool['limit'] ?? 0))
                    : max(0, (int) $creditsLimit));
                $creditsRemaining = null;
                if ($creditsUnlimited && is_array($memberPool)) {
                    $creditsRemaining = max(0, (int) ($memberPool['remaining'] ?? 0));
                } elseif (! $creditsUnlimited && $creditsGiven !== null) {
                    $creditsRemaining = $isOwner && is_array($memberSummary)
                        ? (int) ($memberSummary['total_remaining'] ?? max(0, $creditsGiven - $creditsUsed))
                        : max(0, $creditsGiven - $creditsUsed);
                }
                $creditsLimitDisplay = $memberCreditsUnlimited ? null : ($creditsUnlimited && is_array($memberPool)
                    ? max(0, (int) ($memberPool['limit'] ?? 0))
                    : max(0, (int) $creditsLimit));
                $creditsProgress = ($creditsGiven !== null && $creditsGiven > 0)
                    ? min(100, (int) round(($creditsUsed / $creditsGiven) * 100))
                    : 0;
                $joinedAt = $row['joined_at'] ?? null;
                $contextLabel = $isOwner
                    ? __('Workspace owner')
                    : ($primaryTeamName !== ''
                        ? __('Member in :team', ['team' => $primaryTeamName])
                        : __('Member'));
                $pendingRequest = $pendingRequests->get((int) $row['id']);
                $pendingRequestHint = null;
                $pendingRequestId = null;
                $pendingRequestAmount = null;
                if ($pendingRequest instanceof CreditRequest) {
                    $pendingRequestId = (int) $pendingRequest->id;
                    $pendingRequestAmount = (int) $pendingRequest->amount;
                    $requestMessage = trim((string) $pendingRequest->message);
                    $pendingRequestHint = $requestMessage !== ''
                        ? __('Requested :amount credits: :message', [
                            'amount' => number_format($pendingRequestAmount),
                            'message' => $requestMessage,
                        ])
                        : __('Requested :amount credits', ['amount' => number_format($pendingRequestAmount)]);
                }

                return [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'username' => $row['username'],
                    'avatar' => $row['avatar'],
                    'teams_label' => implode(', ', $teams),
                    'teams_count' => count($teams),
                    'primary_team_id' => $primaryTeamId,
                    'primary_team_name' => $primaryTeamName,
                    'email' => (string) ($row['email'] ?? ''),
                    'context_label' => $contextLabel,
                    'joined_label' => self::formatAgencyMemberDate($joinedAt),
                    'role_label' => $isOwner
                        ? __('Owner')
                        : __(str($primaryRole)->headline()->toString()),
                    'status_label' => __('Active'),
                    'is_owner' => $isOwner,
                    'can_remove' => ! $isOwner,
                    'pending_credit_request_id' => $pendingRequestId,
                    'pending_credit_request_hint' => $pendingRequestHint,
                    'pending_credit_request_amount' => $pendingRequestAmount,
                    'can_review_credit_request' => $pendingRequestId !== null
                        && Route::has('portal.credits.requests.approve')
                        && Route::has('portal.credits.requests.reject'),
                    'credits_used' => $creditsUsed,
                    'credits_given' => $creditsGiven,
                    'credits_remaining' => $creditsRemaining,
                    'credits_progress' => $creditsProgress,
                    'credits_given_formatted' => $creditsGiven !== null ? number_format($creditsGiven) : '',
                    'credits_used_formatted' => number_format($creditsUsed),
                    'credits_remaining_formatted' => $creditsRemaining !== null ? number_format($creditsRemaining) : '',
                    'credits_limit' => $creditsLimitDisplay,
                    'credits_unlimited' => $memberCreditsUnlimited,
                    'credits_label' => $memberCreditsUnlimited
                        ? __(':used (unlimited)', ['used' => number_format($creditsUsed)])
                        : number_format($creditsUsed).' / '.number_format(max(0, (int) $creditsLimitDisplay)),
                    'search_blob' => strtolower(implode(' ', array_filter([
                        $row['name'],
                        $row['username'],
                        implode(' ', $teams),
                        $isOwner ? 'owner active' : 'member active',
                        (string) $creditsUsed,
                        $pendingRequestHint,
                    ]))),
                ];
            })
            ->values()
            ->all();

        return [
            'members' => $members,
            'pending_credit_requests_count' => $pendingRequests->count(),
        ];
    }

    /**
     * @return array{name:string,initials:string,avatar_url:?string}
     */
    protected static function memberAvatarPayload(User $member): array
    {
        return [
            'name' => (string) ($member->name ?: $member->username),
            'initials' => $member->initials(),
            'avatar_url' => $member->avatar_url ?: null,
        ];
    }

    protected static function formatAgencyMemberDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return __('—');
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('j M Y');
        }

        try {
            return Carbon::parse($value)->format('j M Y');
        } catch (\Throwable) {
            return __('—');
        }
    }

}