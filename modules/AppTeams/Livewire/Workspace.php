<?php

namespace Modules\AppTeams\Livewire;

use App\Concerns\PasswordValidationRules;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AdminUser\Concerns\ProfileValidationRules;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppChannels\Models\SocialAccount;
use Modules\AppTeams\Models\TeamConversation;
use Modules\AppTeams\Models\TeamInvitation;
use Modules\AppTeams\Models\TeamMessage;
use Modules\AppTeams\Models\TeamPostComment;
use Modules\AppTeams\Models\TeamPostReview;
use Modules\AppTeams\Support\OwnedTeamService;
use Modules\AppTeams\Support\TeamMemberProvisioner;
use Modules\AppTeams\Support\TeamCapabilityPresenter;
use Modules\AppTeams\Support\TeamAgentModuleCatalog;
use Modules\AppTeams\Support\TeamMemberAccessPresenter;
use Modules\AppTeams\Support\TeamPermissionRegistry;
use Modules\AppTeams\Support\TeamWorkspaceAccess;
use Modules\AppCredits\Support\CreditTopupService;
use Modules\AppPublishing\Models\PublishingPost;
use Modules\AppPublishing\Jobs\PublishScheduledPostJob;

#[Title('Teams')]
class Workspace extends Component
{
    use PasswordValidationRules, ProfileValidationRules;

    public string $team = '';

    public string $conversation = '';

    public string $teams_tab = 'overview';


    public string $team_name = '';

    public string $team_description = '';

    public string $new_team_name = '';

    public string $new_team_description = '';

    public int $directory_edit_team_id = 0;

    public int $directory_members_team_id = 0;

    public int $directory_delete_team_id = 0;

    public string $directory_team_name = '';

    public string $directory_team_description = '';

    public string $email = '';

    public string $invite_member_name = '';

    public string $invite_member_username = '';

    public string $invite_password = '';

    public string $invite_password_confirmation = '';

    public string $role = 'member';

    public string $message = '';

    public string $invite_credit_allocation = '';

    public string $expires_at = '';

    /** @var array<int, string> */
    public array $enabled_modules = [];

    /** @var array<int, string> */
    public array $enabled_agents = [];

    /** @var array<int, string> */
    public array $enabled_agent_features = [];

    /** @var array<int, string> */
    public array $invite_permissions = [];

    /** @var array<int, string> */
    public array $inviteManagedAccounts = [];

    /** @var array<int, array<int, string>> */
    public array $memberPermissions = [];

    /** @var array<int, array<int, string>> */
    public array $memberManagedAccounts = [];

    public string $conversation_title = '';

    public string $conversation_description = '';

    public string $edit_conversation_title = '';

    public string $edit_conversation_description = '';

    public string $initial_message = '';

    public string $body = '';

    /** @var array<int, string> */
    public array $reviewNotes = [];

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public string $approval_agent_filter = 'all';

    protected function queryString(): array
    {
        return [
            'team' => ['except' => ''],
            'conversation' => ['except' => ''],
            'teams_tab' => ['except' => 'overview'],
            'approval_agent_filter' => ['except' => 'all'],
        ];
    }

    public function mount(?string $inviteCode = null): void
    {
        if ($inviteCode) {
            $this->acceptInvite($this->user(), $inviteCode);

            return;
        }

        abort_unless($this->teamsEnabled(), 404);

        $this->initializeWorkspace();
    }

    public function updatedTeam(): void
    {
        $this->syncTeamState();
    }

    public function updatedTeamsTab(string $value): void
    {
        if (! in_array($value, ['overview', 'members', 'approvals'], true)) {
            $this->teams_tab = 'overview';
        }
    }

    public function updatedApprovalAgentFilter(string $value): void
    {
        if ($value !== 'all' && TeamAgentModuleCatalog::isAgentUnderDevelopment($value)) {
            $this->approval_agent_filter = 'all';
        }
    }

    public function openConversation(int $conversationId): void
    {
        $this->conversation = (string) $conversationId;
    }

    public function refreshConversation(): void
    {
        // Livewire polling re-renders the active chat thread so new messages appear automatically.
    }

    public function saveTeam(): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->isTeamOwner($team, (int) $this->user()->id), 403);

        $user = $this->user();

        $this->validate([
            'enabled_agent_features' => ['nullable', 'array'],
        ]);

        $enabledAgents = TeamWorkspaceAccess::storedEnabledAgents($team) ?? $this->enabled_agents;
        $allowedAgents = array_keys(TeamAgentModuleCatalog::agentsForUser($user));
        $enabledAgents = collect($enabledAgents)
            ->filter(fn ($agent) => is_scalar($agent) && in_array((string) $agent, $allowedAgents, true))
            ->map(fn ($agent) => (string) $agent)
            ->unique()
            ->values()
            ->all();

        $moduleAccess = TeamAgentModuleCatalog::moduleAccessForEnabledAgents($user, $enabledAgents);
        $enabledModules = TeamWorkspaceAccess::normalizeModuleList($moduleAccess['registry']);
        $enabledFeatures = $moduleAccess['features'];

        $team->update([
            'enabled_agents' => $enabledAgents,
            'enabled_modules' => $enabledModules,
            'enabled_agent_features' => $enabledFeatures,
        ]);

        $team = $team->fresh();
        $this->syncAgentWorkspaceState($team);
        $this->notifySuccess(__('Team updated successfully.'));
    }

    public function openDirectoryMembers(int $teamId): void
    {
        abort_unless($this->teamsEnabled(), 404);

        $team = $this->directoryTeamOrFail($teamId);
        $this->directory_members_team_id = (int) $team->id;
        $this->dispatch('team-directory-members-open');
    }

    public function removeDirectoryMember(int $userId): void
    {
        abort_unless($this->teamsEnabled(), 404);

        $team = $this->directoryTeamOrFail($this->directory_members_team_id);
        abort_unless($this->canManageMembers($team, $this->user()->id), 403);

        if ((int) $team->owner_user_id === $userId) {
            $this->notifyError(__('The team owner cannot be removed. Transfer ownership first.'));

            return;
        }

        $team->members()->detach($userId);
        TeamWorkspaceAccess::flushPermissionsCache();
        $this->notifySuccess(__('Member removed successfully.'));
    }

    public function openDirectoryInvite(): void
    {
        abort_unless($this->teamsEnabled(), 404);

        $team = $this->directoryTeamOrFail($this->directory_members_team_id);
        abort_unless($this->canManageInvites($team, $this->user()->id), 403);

        $this->team = (string) $team->id;
        session(['portal_team_id' => $team->id]);
        $this->syncTeamState($team, $this->accessibleTeams($this->user()->id));
        $this->dispatch('team-directory-members-close');
        $this->dispatch('team-invite-modal-open');
    }

    public function openDirectoryEdit(int $teamId): void
    {
        abort_unless($this->teamsEnabled(), 404);

        $team = $this->directoryTeamOrFail($teamId);
        abort_unless(TeamWorkspaceAccess::userCanManageTeamSettings($this->user(), $team), 403);

        $this->directory_edit_team_id = (int) $team->id;
        $this->directory_team_name = $team->name;
        $this->directory_team_description = (string) ($team->description ?? '');
        $this->dispatch('team-directory-edit-open');
    }

    public function saveDirectoryTeam(): void
    {
        abort_unless($this->teamsEnabled(), 404);

        $team = $this->directoryTeamOrFail($this->directory_edit_team_id);
        abort_unless(TeamWorkspaceAccess::userCanManageTeamSettings($this->user(), $team), 403);

        $this->directory_team_name = preg_replace('/\s+/u', ' ', trim($this->directory_team_name)) ?? '';
        $this->directory_team_description = trim($this->directory_team_description);

        $validated = $this->validate([
            'directory_team_name' => \App\Support\NamedEntityInput::rules(2, 100),
            'directory_team_description' => ['nullable', 'string', 'max:2000'],
        ], $this->teamNameMessages('directory_team_name', 'directory_team_description'));

        $team->update([
            'name' => trim($validated['directory_team_name']),
            'description' => trim((string) ($validated['directory_team_description'] ?? '')) ?: null,
        ]);

        $activeTeamId = (int) ($this->team !== '' ? $this->team : session('portal_team_id', 0));
        if ($activeTeamId === (int) $team->id) {
            $team = $team->fresh();
            $this->team_name = $team->name;
            $this->team_description = (string) ($team->description ?? '');
        }

        $this->notifySuccess(__('Team updated successfully.'));
        $this->dispatch('team-directory-edit-close');
    }

    public function saveTeamProfile(): void
    {
        abort_unless($this->teamsEnabled(), 404);

        $team = $this->currentTeamOrFail();
        abort_unless(TeamWorkspaceAccess::userCanManageTeamSettings($this->user(), $team), 403);

        $this->team_name = preg_replace('/\s+/u', ' ', trim($this->team_name)) ?? '';
        $this->team_description = trim($this->team_description);

        $validated = $this->validate([
            'team_name' => \App\Support\NamedEntityInput::rules(2, 100),
            'team_description' => ['nullable', 'string', 'max:2000'],
        ], $this->teamNameMessages('team_name', 'team_description'));

        $team->update([
            'name' => trim($validated['team_name']),
            'description' => trim((string) ($validated['team_description'] ?? '')) ?: null,
        ]);

        $this->team_name = $team->fresh()->name;
        $this->team_description = (string) ($team->description ?? '');
        $this->notifySuccess(__('Team profile updated successfully.'));
    }

    public function createTeam(): mixed
    {
        abort_unless($this->teamsEnabled(), 404);

        $user = $this->user();
        $ownedTeams = app(OwnedTeamService::class);

        if (! $ownedTeams->canCreateMore($user)) {
            $this->notifyError(__('Your plan does not allow creating more teams. Upgrade your plan to add teams.'));

            return null;
        }

        $this->new_team_name = preg_replace('/\s+/u', ' ', trim($this->new_team_name)) ?? '';
        $this->new_team_description = trim($this->new_team_description);

        $validated = $this->validate([
            'new_team_name' => \App\Support\NamedEntityInput::rules(2, 100),
            'new_team_description' => ['nullable', 'string', 'max:2000'],
        ], $this->teamNameMessages('new_team_name', 'new_team_description'));

        $activeProjectId = \Modules\AppAgencyOnboarding\Support\AgencyProjectScope::activeProjectId($user)
            ?? \Modules\AppAgencyOnboarding\Support\AgencyProjectScope::defaultProjectIdForOwner((int) $user->id);

        if ($activeProjectId === null || $activeProjectId <= 0) {
            $this->notifyError(__('Create or finish a project before adding a team.'));

            return null;
        }

        $team = $ownedTeams->create(
            $user,
            trim($validated['new_team_name']),
            trim((string) ($validated['new_team_description'] ?? '')) ?: null,
        );

        $this->reset('new_team_name', 'new_team_description');
        $this->team = (string) $team->id;
        session(['portal_team_id' => $team->id]);
        $this->syncTeamState($team, $this->accessibleTeams($user->id));
        $this->notifySuccess(__('Team created successfully.'));
        $this->dispatch('team-create-modal-close');

        return $this->redirectRoute('portal.teams', ['team' => $team->id], navigate: true);
    }

    public function openDirectoryDelete(int $teamId): void
    {
        abort_unless($this->teamsEnabled(), 404);

        $team = $this->directoryTeamOrFail($teamId);

        if (app(OwnedTeamService::class)->isDefaultOwnedTeam($team)) {
            $this->notifyError(__('You can\'t delete this team.'));

            return;
        }

        abort_unless(TeamWorkspaceAccess::userCanDeleteTeam($this->user(), $team), 403);

        $this->directory_delete_team_id = (int) $team->id;
        $this->dispatch('team-directory-delete-open');
    }

    public function cancelDirectoryDelete(): void
    {
        $this->directory_delete_team_id = 0;
    }

    public function confirmDirectoryDeleteTeam(): mixed
    {
        abort_unless($this->teamsEnabled(), 404);

        $teamId = $this->directory_delete_team_id;
        abort_if($teamId <= 0, 404);

        $this->directory_delete_team_id = 0;
        $this->dispatch('team-directory-delete-close');

        return $this->deleteTeam($teamId);
    }

    public function deleteTeam(int $teamId): mixed
    {
        abort_unless($this->teamsEnabled(), 404);

        $user = $this->user();
        $team = Team::query()->findOrFail($teamId);

        if (app(OwnedTeamService::class)->isDefaultOwnedTeam($team)) {
            $this->notifyError(__('You can\'t delete this team.'));

            return null;
        }

        abort_unless(TeamWorkspaceAccess::userCanDeleteTeam($user, $team), 403);

        $deletedTeamId = (int) $team->id;
        app(OwnedTeamService::class)->delete($team);

        if ((int) session('portal_team_id', 0) === $deletedTeamId) {
            session()->forget('portal_team_id');
        }

        if ($this->directory_edit_team_id === $deletedTeamId) {
            $this->directory_edit_team_id = 0;
            $this->reset('directory_team_name', 'directory_team_description');
            $this->dispatch('team-directory-edit-close');
        }

        if ($this->directory_members_team_id === $deletedTeamId) {
            $this->directory_members_team_id = 0;
            $this->dispatch('team-directory-members-close');
        }

        if ($this->directory_delete_team_id === $deletedTeamId) {
            $this->directory_delete_team_id = 0;
            $this->dispatch('team-directory-delete-close');
        }

        $this->team = '';
        $this->conversation = '';
        $this->initializeWorkspace();
        $this->notifySuccess(__('Team deleted successfully.'));

        return $this->redirectRoute('portal.teams', navigate: true);
    }

    /**
     * @return array<string, string>
     */
    protected function teamNameMessages(string $nameField, string $descriptionField): array
    {
        return [
            $nameField.'.required' => __('Enter a team name.'),
            $nameField.'.min' => __('Team name must be at least 2 characters.'),
            $nameField.'.max' => __('Team name must be 100 characters or fewer.'),
            $nameField.'.regex' => __('Team name must include letters, not only numbers or symbols.'),
            $descriptionField.'.max' => __('Description must be 2000 characters or fewer.'),
        ];
    }

    public function updatedEnabledAgents(): void
    {
        $this->syncEnabledAgentModules();
    }

    protected function syncEnabledAgentModules(): void
    {
        $user = $this->user();
        $moduleAccess = TeamAgentModuleCatalog::moduleAccessForEnabledAgents($user, $this->enabled_agents);

        $this->enabled_modules = TeamWorkspaceAccess::normalizeModuleList($moduleAccess['registry']);
        $this->enabled_agent_features = $moduleAccess['features'];
    }

    public function createInvite(): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canManageInvites($team, $this->user()->id), 403);

        if ($this->hasReachedTeamMemberLimit($team)) {
            $this->notifyError(__('Your current plan has reached the team member limit.'));

            return;
        }

        $this->invite_member_name = preg_replace('/\s+/u', ' ', trim($this->invite_member_name)) ?? '';
        $this->invite_member_username = strtolower(trim($this->invite_member_username));
        $this->email = strtolower(trim($this->email));
        $this->message = trim($this->message);

        $validated = $this->validate([
            'invite_member_name' => $this->nameRules(),
            'invite_member_username' => $this->usernameRules(),
            'email' => $this->emailRules(),
            'invite_password' => $this->passwordRules(),
            'message' => ['nullable', 'string', 'max:1000'],
            'invite_permissions' => ['nullable', 'array'],
            'invite_permissions.*' => ['string', Rule::in(array_keys($this->availableTeamPermissions($team)))],
            'inviteManagedAccounts' => ['nullable', 'array'],
            'inviteManagedAccounts.*' => ['string', Rule::in(array_map('strval', $this->availableManagedAccountIds($team)))],
            'invite_credit_allocation' => ['nullable', 'integer', 'min:0', 'max:99999999'],
        ], [
            'invite_member_name.min' => __('Name must be at least 2 characters.'),
            'invite_member_name.regex' => __('Name must include letters, not only numbers or symbols.'),
            'invite_member_username.alpha_dash' => __('Username may only contain letters, numbers, dashes, and underscores.'),
            'email.email' => __('Enter a valid email address.'),
            'message.max' => __('Invite message must be 1000 characters or fewer.'),
            'invite_permissions.*.in' => __('Choose permissions from the list.'),
            'inviteManagedAccounts.*.in' => __('Choose accounts from the list.'),
            'invite_credit_allocation.integer' => __('Enter a whole number of credits.'),
            'invite_credit_allocation.min' => __('Credit allocation cannot be negative.'),
            'invite_credit_allocation.max' => __('Credit allocation is too large.'),
        ], [
            'invite_member_name' => __('Name'),
            'invite_member_username' => __('Username'),
            'email' => __('Email address'),
            'invite_password' => __('Password'),
        ]);

        $inviteRole = 'member';
        $invitePermissions = collect((array) ($validated['invite_permissions'] ?? []))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($invitePermissions === []) {
            $invitePermissions = $this->defaultPermissionsForRole($inviteRole, $team);
        }

        $invitePermissions = $this->filterPermissionsForEnabledModules($invitePermissions, $team);

        $inviteManagedAccounts = $this->filterManagedAccountIdsForTeam(
            collect((array) ($validated['inviteManagedAccounts'] ?? []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all(),
            $team,
        );

        $plainPassword = (string) $validated['invite_password'];
        $creditAllocation = max(0, (int) ($validated['invite_credit_allocation'] ?? 0));

        if ($creditAllocation > 0 && ! $this->workspaceOwnerCanAllocateCredits($team, $creditAllocation)) {
            return;
        }

        try {
            $member = app(TeamMemberProvisioner::class)->provision(
                $team,
                $this->user(),
                (string) $validated['invite_member_name'],
                (string) $validated['invite_member_username'],
                (string) $validated['email'],
                $plainPassword,
                $invitePermissions,
                $inviteManagedAccounts,
                trim((string) ($validated['message'] ?? '')),
            );

            if ($creditAllocation > 0) {
                app(CreditTopupService::class)->grantAdjustment($member, $creditAllocation, [
                    'source' => 'invite_member_allocation',
                    'team_id' => (int) $team->id,
                    'allocated_by_user_id' => (int) $this->user()->id,
                ]);

                if (function_exists('log_activity')) {
                    log_activity('credits.invite.allocate', 'Allocated credits to a new team member.', [
                        'subject' => $member,
                        'metadata' => [
                            'team_id' => (int) $team->id,
                            'amount' => $creditAllocation,
                            'allocated_by_user_id' => (int) $this->user()->id,
                        ],
                    ]);
                }
            }
        } catch (\Throwable $exception) {
            report($exception);
            $this->notifyError(__('Could not create the member or send the invitation email. Check your mail settings and try again.'));

            return;
        }

        $this->reset(
            'email',
            'invite_member_name',
            'invite_member_username',
            'invite_password',
            'invite_password_confirmation',
            'message',
            'inviteManagedAccounts',
            'invite_credit_allocation',
        );
        $this->invite_permissions = $this->defaultPermissionsForRole($inviteRole, $team);
        $this->role = 'member';
        $this->notifySuccess(__('Member created successfully.'));
        $this->dispatch('team-invite-modal-close');
    }

    public function deleteInvite(int $inviteId): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canManageInvites($team, $this->user()->id), 403);

        $invite = TeamInvitation::query()
            ->whereKey($inviteId)
            ->where('team_id', $team->id)
            ->where('status', 'pending')
            ->first();

        if (! $invite) {
            $this->notifyError(__('This invite could not be found or has already been removed.'));

            return;
        }

        $invite->delete();

        $this->notifySuccess(__('Invite deleted successfully.'));
    }

    public function setMemberPermissionGroup(int $userId, string $groupKey, bool $enabled): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canManageMembers($team, $this->user()->id), 403);

        if ((int) $team->owner_user_id === $userId) {
            return;
        }

        $group = collect($this->assignableTeamPermissionGroups($team))
            ->first(fn (array $group): bool => (string) ($group['key'] ?? '') === $groupKey);

        $keys = array_keys((array) ($group['items'] ?? []));
        $current = array_values(array_unique((array) ($this->memberPermissions[$userId] ?? [])));

        if ($enabled) {
            $this->memberPermissions[$userId] = array_values(array_unique(array_merge($current, $keys)));

            return;
        }

        $this->memberPermissions[$userId] = array_values(array_diff($current, $keys));
    }

    public function updateMemberPermissions(int $userId): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canManageMembers($team, $this->user()->id), 403);

        if ((int) $team->owner_user_id === $userId) {
            $this->memberPermissions[$userId] = $this->defaultPermissionsForRole('owner', $team);
            $this->notifySuccess(__('Team owner always has full permissions.'));

            return;
        }

        $validated = $this->validate([
            "memberPermissions.$userId" => ['nullable', 'array'],
            "memberPermissions.$userId.*" => ['string', Rule::in(array_keys($this->availableTeamPermissions($team)))],
        ]);

        $permissions = $this->normalizeStoredTeamPermissions(
            collect((array) ($validated['memberPermissions'][$userId] ?? []))
                ->filter()
                ->map(fn ($permission) => (string) $permission)
                ->unique()
                ->values()
                ->all()
        );

        $team->members()->updateExistingPivot($userId, [
            'permissions' => $this->encodePermissions($permissions),
        ]);

        TeamWorkspaceAccess::flushPermissionsCache();
        $this->memberPermissions[$userId] = $permissions;
        $this->dispatch('member-permissions-close-'.$userId);
        $this->notifySuccess(__('Member permissions updated successfully.'));
    }

    public function updateMemberManagedAccounts(int $userId): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canManageMembers($team, $this->user()->id), 403);
        abort_unless(TeamWorkspaceAccess::teamHasModule($team, 'channels'), 403);

        if ((int) $team->owner_user_id === $userId) {
            $allAccountIds = array_map('strval', $this->availableManagedAccountIds($team));
            $this->memberManagedAccounts[$userId] = $allAccountIds;
            $this->notifySuccess(__('Team owner always has access to all workspace accounts.'));

            return;
        }

        $availableAccountIds = $this->availableManagedAccountIds($team);
        $availableAccountValues = array_map('strval', $availableAccountIds);

        $validated = $this->validate([
            "memberManagedAccounts.$userId" => ['nullable', 'array'],
            "memberManagedAccounts.$userId.*" => ['string', Rule::in($availableAccountValues)],
        ]);

        $managedAccountIds = collect((array) ($validated['memberManagedAccounts'][$userId] ?? []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $team->members()->updateExistingPivot($userId, [
            'managed_account_ids' => $this->encodeManagedAccountIds($managedAccountIds),
        ]);

        $this->memberManagedAccounts[$userId] = array_map('strval', $managedAccountIds);
        $this->notifySuccess(__('Member account access updated successfully.'));
    }

    public function removeMember(int $userId): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canManageMembers($team, $this->user()->id), 403);

        if ((int) $team->owner_user_id === (int) $userId) {
            $this->notifyError(__('The team owner cannot be removed. Transfer ownership first.'));

            return;
        }

        $team->members()->detach($userId);
        unset($this->memberPermissions[$userId], $this->memberManagedAccounts[$userId]);
        TeamWorkspaceAccess::flushPermissionsCache();
        $this->notifySuccess(__('Member removed successfully.'));
    }

    public function storeConversation(): mixed
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canUseChat($team, $this->user()->id), 403);

        $this->conversation_title = preg_replace('/\s+/u', ' ', trim($this->conversation_title)) ?? '';
        $this->initial_message = trim($this->initial_message);

        $validated = $this->validate([
            'conversation_title' => ['required', 'string', 'min:2', 'max:255'],
            'conversation_description' => ['nullable', 'string', 'max:1000', Rule::in(array_keys($this->conversationTopicOptions()))],
            'initial_message' => ['nullable', 'string', 'max:5000'],
        ], [
            'conversation_title.required' => __('Enter a room name.'),
            'conversation_title.min' => __('Room name must be at least 2 characters.'),
            'conversation_title.max' => __('Room name must be 255 characters or fewer.'),
            'conversation_description.in' => __('Choose a topic from the list.'),
            'initial_message.max' => __('Message must be 5000 characters or fewer.'),
        ]);

        $conversation = TeamConversation::query()->create([
            'team_id' => $team->id,
            'created_by_user_id' => $this->user()->id,
            'type' => 'room',
            'title' => trim($validated['conversation_title']),
            'description' => trim((string) ($validated['conversation_description'] ?? '')) ?: null,
            'last_message_at' => null,
        ]);

        $participantIds = $team->members()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
        if ((int) $team->owner_user_id > 0) {
            $participantIds[] = (int) $team->owner_user_id;
        }

        $conversation->participants()->syncWithoutDetaching(
            collect($participantIds)
                ->unique()
                ->mapWithKeys(fn ($id) => [$id => ['role' => $id === (int) $team->owner_user_id ? 'owner' : 'member']])
                ->all()
        );

        $initialMessage = trim((string) ($validated['initial_message'] ?? ''));
        if ($initialMessage !== '') {
            TeamMessage::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $this->user()->id,
                'body' => $initialMessage,
                'sent_at' => now(),
            ]);

            $conversation->update(['last_message_at' => now()]);
        }

        $this->reset('conversation_title', 'conversation_description', 'initial_message');
        $this->conversation = (string) $conversation->id;
        $this->notifySuccess(__('Conversation created successfully.'));
        $this->dispatch('team-conversation-create-modal-close');

        return $this->redirectRoute('portal.teams', [
            'team' => $team->id,
            'conversation' => $conversation->id,
            'teams_tab' => 'chat',
        ], navigate: true);
    }

    public function storeMessage(?string $body = null): void
    {
        $team = $this->currentTeamOrFail();
        $conversation = $this->activeConversationModel($team);

        abort_if(! $conversation, 404);
        abort_unless($this->canUseChat($team, $this->user()->id), 403);
        abort_unless($this->canAccessConversation($conversation, $this->user()->id), 403);

        if ($body !== null) {
            $this->body = $body;
        }

        $validated = $this->validate([
            'body' => ['required', 'string', 'max:5000'],
        ], [
            'body.required' => __('Write a message before sending.'),
            'body.max' => __('Message must be 5000 characters or fewer.'),
        ]);

        TeamMessage::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $this->user()->id,
            'body' => trim($validated['body']),
            'sent_at' => now(),
        ]);

        $conversation->update(['last_message_at' => now()]);

        $this->reset('body');
        $this->notifySuccess(__('Message sent successfully.'));
        $this->dispatch('team-chat-scroll-bottom');
    }

    public function beginEditConversation(): void
    {
        $team = $this->currentTeamOrFail();
        $conversation = $this->activeConversationModel($team);

        abort_if(! $conversation, 404);
        abort_unless($this->canManageChat($team, $this->user()->id), 403);

        $this->edit_conversation_title = (string) ($conversation->title ?? '');
        $this->edit_conversation_description = (string) ($conversation->description ?? '');

        $this->dispatch('team-conversation-edit-modal-open');
    }

    public function updateConversation(): void
    {
        $team = $this->currentTeamOrFail();
        $conversation = $this->activeConversationModel($team);

        abort_if(! $conversation, 404);
        abort_unless($this->canManageChat($team, $this->user()->id), 403);

        $this->edit_conversation_title = preg_replace('/\s+/u', ' ', trim($this->edit_conversation_title)) ?? '';

        $allowedTopics = array_keys($this->conversationTopicOptions());
        if (filled($conversation->description)) {
            $allowedTopics[] = (string) $conversation->description;
        }

        $validated = $this->validate([
            'edit_conversation_title' => ['required', 'string', 'min:2', 'max:255'],
            'edit_conversation_description' => ['nullable', 'string', 'max:1000', Rule::in($allowedTopics)],
        ], [
            'edit_conversation_title.required' => __('Enter a room name.'),
            'edit_conversation_title.min' => __('Room name must be at least 2 characters.'),
            'edit_conversation_title.max' => __('Room name must be 255 characters or fewer.'),
            'edit_conversation_description.in' => __('Choose a topic from the list.'),
        ]);

        $conversation->update([
            'title' => trim($validated['edit_conversation_title']),
            'description' => trim((string) ($validated['edit_conversation_description'] ?? '')) ?: null,
        ]);

        $this->notifySuccess(__('Conversation updated successfully.'));
        $this->dispatch('team-conversation-edit-modal-close');
    }

    public function deleteConversation(): void
    {
        $team = $this->currentTeamOrFail();
        $conversation = $this->activeConversationModel($team);

        abort_if(! $conversation, 404);
        abort_unless($this->canManageChat($team, $this->user()->id), 403);

        $conversation->messages()->delete();
        $conversation->participants()->detach();
        $conversation->delete();

        $this->conversation = (string) (TeamConversation::query()
            ->where('team_id', $team->id)
            ->latest('last_message_at')
            ->value('id') ?? '');

        $this->notifySuccess(__('Conversation deleted successfully.'));
    }

    public function approveReview(int $reviewId): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canApprovePosts($team, $this->user()->id), 403);

        $this->validate([
            "reviewNotes.$reviewId" => ['nullable', 'string', 'max:1000'],
        ]);

        $review = TeamPostReview::query()
            ->where('team_id', $team->id)
            ->where('status', 'pending')
            ->findOrFail($reviewId);

        $requestedStatus = (int) ($review->metadata['requested_status'] ?? PublishingPost::STATUS_SCHEDULED);

        $publishImmediately = $review->post
            && $requestedStatus === PublishingPost::STATUS_SCHEDULED
            && (string) ($review->metadata['schedule_mode'] ?? '') === 'immediately';

        $review->post?->update([
            'status' => $requestedStatus,
            'changed' => now()->timestamp,
        ]);

        $review->update([
            'status' => 'approved',
            'decided_by_user_id' => $this->user()->id,
            'decision_note' => trim((string) ($this->reviewNotes[$reviewId] ?? '')) ?: null,
            'decided_at' => now(),
        ]);

        unset($this->reviewNotes[$reviewId]);

        if ($publishImmediately) {
            PublishScheduledPostJob::dispatch((int) $review->post->id)->afterResponse();
        }

        $message = $publishImmediately
            ? __('The post was approved. Publishing continues in the background—check the calendar for status.')
            : __('Approval item approved successfully.');

        $this->notifySuccess($message);
    }

    public function rejectReview(int $reviewId): void
    {
        $team = $this->currentTeamOrFail();
        abort_unless($this->canApprovePosts($team, $this->user()->id), 403);

        $this->validate([
            "reviewNotes.$reviewId" => ['nullable', 'string', 'max:1000'],
        ]);

        $review = TeamPostReview::query()
            ->where('team_id', $team->id)
            ->where('status', 'pending')
            ->findOrFail($reviewId);

        $review->post?->update([
            'status' => PublishingPost::STATUS_DRAFT,
            'changed' => now()->timestamp,
        ]);

        $review->update([
            'status' => 'rejected',
            'decided_by_user_id' => $this->user()->id,
            'decision_note' => trim((string) ($this->reviewNotes[$reviewId] ?? '')) ?: null,
            'decided_at' => now(),
        ]);

        unset($this->reviewNotes[$reviewId]);
        $this->notifySuccess(__('Approval item rejected successfully.'));
    }

    public function render(): View
    {
        abort_unless($this->teamsEnabled(), 404);

        $user = $this->user();
        $accessibleTeams = $this->accessibleTeams($user->id);
        $team = $this->currentTeamModel($accessibleTeams);
        $activeTab = $this->teams_tab ?: 'overview';
        $reviews = collect();
        $comments = collect();
        $conversations = collect();
        $activeConversation = null;
        $pendingReviewCount = 0;
        $conversationCount = 0;
        $memberTeamPortalView = false;

        if ($team) {
            $team->load([
                'owner',
                'members' => fn ($query) => $query->orderBy('name'),
            ]);

            $memberTeamPortalView = ! in_array(
                (string) $this->currentUserRole($team, $user->id),
                ['owner', 'admin'],
                true,
            );

            if ($this->team_name === '' && $this->team_description === '') {
                $this->syncTeamState($team, $accessibleTeams);
            }

            if ($memberTeamPortalView) {
                return view('appteams::index', $this->memberTeamsViewData($user, $team, $accessibleTeams))
                    ->layout(theme_view('layouts.app', 'app'), [
                        'title' => __('Teams'),
                    ]);
            }

            $pendingReviewCount = TeamPostReview::query()
                ->where('team_id', $team->id)
                ->where('status', 'pending')
                ->count();

            $conversationCount = TeamConversation::query()
                ->where('team_id', $team->id)
                ->count();

            $reviews = TeamPostReview::query()
                ->where('team_id', $team->id)
                ->latest('submitted_at')
                ->with(['post', 'submitter', 'decider'])
                ->limit(8)
                ->get();

            $postComments = TeamPostComment::query()
                ->where('team_id', $team->id)
                ->latest()
                ->with(['post', 'author'])
                ->limit(8)
                ->get();

            $comments = $reviews
                ->map(function (TeamPostReview $review) {
                    $postTitle = (string) ($review->post?->data['title'] ?? __('Untitled post'));
                    $submittedBy = $review->submitter?->name ?: __('Unknown');
                    $decidedBy = $review->decider?->name ?: null;
                    $status = (string) $review->status;
                    $note = trim((string) ($review->decision_note ?? ''));

                    return (object) [
                        'kind' => 'review',
                        'author_name' => $decidedBy ?: $submittedBy,
                        'title' => $postTitle,
                        'message' => $note !== ''
                            ? $note
                            : __('Review status changed to :status.', ['status' => str($status)->headline()]),
                        'meta' => $decidedBy
                            ? __(':status by :user', ['status' => str($status)->headline(), 'user' => $decidedBy])
                            : __('Submitted by :user', ['user' => $submittedBy]),
                        'created_at' => $review->decided_at ?: $review->submitted_at ?: $review->created_at,
                    ];
                })
                ->concat(
                    $postComments->map(function (TeamPostComment $comment) {
                        return (object) [
                            'kind' => 'comment',
                            'author_name' => $comment->author?->name ?: __('Unknown'),
                            'title' => (string) ($comment->post?->data['title'] ?? __('Untitled post')),
                            'message' => (string) $comment->message,
                            'meta' => __('Post comment'),
                            'created_at' => $comment->created_at,
                        ];
                    })
                )
                ->sortByDesc(fn ($item) => $item->created_at?->getTimestamp() ?? 0)
                ->take(8)
                ->values();

            if ($activeTab === 'chat') {
                $conversations = TeamConversation::query()
                    ->where('team_id', $team->id)
                    ->latest('last_message_at')
                    ->withCount('messages')
                    ->get();

                $activeConversation = $this->activeConversationModel($team);

                if ($activeConversation) {
                    $activeConversation->load([
                        'participants' => fn ($query) => $query->orderBy('name'),
                        'messages' => fn ($query) => $query->with('author')->latest()->limit(40),
                    ]);

                    $activeConversation->setRelation(
                        'messages',
                        $activeConversation->messages->sortBy('created_at')->values()
                    );
                }
            }
        }

        $teamPermissionLabels = $this->availableTeamPermissions($team);
        $canManageInvitesForTeam = $this->canManageInvites($team, $user->id);
        // Invite modal lives in the page header on every tab; keep catalog loaded whenever invites can be sent.
        $needsPermissionCatalog = $team !== null && (
            in_array($activeTab, ['overview', 'members'], true)
            || $canManageInvitesForTeam
        );
        $ownedTeamService = app(OwnedTeamService::class);
        $ownedTeamCount = $ownedTeamService->ownedTeamCount($user);
        $maxOwnedTeams = $ownedTeamService->maxOwnedTeams($user);
        $canCreateOwnedTeam = $ownedTeamService->canCreateMore($user);
        $projectPreviewAgents = TeamAgentModuleCatalog::defaultEnabledAgentsForUser($user);
        $activeAgencyProject = app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)->activeProject($user);

        return view('appteams::index', [
            'teamModel' => $team,
            'user' => $user,
            'accessibleTeams' => $accessibleTeams,
            'conversationTopicOptions' => $activeTab === 'chat' ? $this->conversationTopicOptions() : [],
            'reviews' => $reviews,
            'comments' => $comments,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'pendingReviewCount' => $pendingReviewCount,
            'conversationCount' => $conversationCount,
            'canManageTeam' => $this->canManageTeam($team, $user->id),
            'canManageMembers' => $this->canManageMembers($team, $user->id),
            'canManageInvites' => $canManageInvitesForTeam,
            'canManageChat' => $this->canManageChat($team, $user->id),
            'canApprovePosts' => $this->canApprovePosts($team, $user->id),
            'canUseChat' => $this->canUseChat($team, $user->id),
            'teamPermissionLabels' => $teamPermissionLabels,
            'teamPermissionGroups' => $needsPermissionCatalog ? $this->assignableTeamPermissionGroups($team) : [],
            'assignablePermissionCount' => count($teamPermissionLabels),
            'teamModuleLabels' => $this->availableTeamModules(),
            'teamAgentCatalog' => $team
                ? TeamAgentModuleCatalog::agentsForTeamOverview($team->owner ?? $user, $team)
                : TeamAgentModuleCatalog::agentsForUser($user),
            'previewEnabledAgents' => $team === null ? $projectPreviewAgents : [],
            'activeProjectName' => $activeAgencyProject?->name,
            'approvalQueueItems' => $team ? $this->approvalQueueItems($team) : collect(),
            'approvalAgentFilters' => $team ? $this->approvalAgentFilterOptions($user, $team) : [],
            'workspaceAccounts' => $team && $needsPermissionCatalog && TeamWorkspaceAccess::teamHasModule($team, 'channels')
                ? SocialAccount::query()
                    ->where('created_by_user_id', (int) $team->owner_user_id)
                    ->orderBy('display_name')
                    ->get(['id', 'display_name', 'provider_key', 'username'])
                : collect(),
            'publishingEnabled' => TeamWorkspaceAccess::teamHasModule($team, 'publishing'),
            'chatEnabled' => TeamWorkspaceAccess::teamHasModule($team, 'chat'),
            'currentUserTeamRole' => $team ? $this->currentUserRole($team, $user->id) : null,
            'canCreateOwnedTeam' => $canCreateOwnedTeam,
            'ownedTeamCount' => $ownedTeamCount,
            'maxOwnedTeams' => $maxOwnedTeams,
            'teamCapabilityGroups' => $team
                ? TeamCapabilityPresenter::fromAgentSelection($team->owner ?? $user, $this->enabled_agents)
                : (
                    $canCreateOwnedTeam && $projectPreviewAgents !== []
                        ? TeamCapabilityPresenter::fromAgentSelection($user, $projectPreviewAgents)
                        : []
                ),
            'isWorkspaceAdmin' => false,
            'directoryMembersTeam' => $this->directoryMembersTeamModel(),
            'directoryCanManageMembers' => ($directoryMembersTeam = $this->directoryMembersTeamModel())
                ? $this->canManageMembers($directoryMembersTeam, $user->id)
                : false,
            'directoryCanManageInvites' => $directoryMembersTeam
                ? $this->canManageInvites($directoryMembersTeam, $user->id)
                : false,
            'directoryDeleteTeam' => $this->directory_delete_team_id > 0
                ? Team::query()->find($this->directory_delete_team_id)
                : null,
            'inviteCreditAllocation' => $this->inviteCreditAllocationContext($team),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Teams'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function memberTeamsViewData(
        User $user,
        Team $team,
        Collection $accessibleTeams,
    ): array {
        TeamWorkspaceAccess::flushPermissionsCache();
        $team->unsetRelation('members');
        $team->load([
            'owner',
            'members' => fn ($query) => $query->orderBy('name'),
        ]);
        $canManageMembersForPortal = $this->canManageMembers($team, $user->id);
        $canManageTeamForPortal = $this->canManageTeam($team, $user->id);

        $this->syncCurrentMemberAccessState($team, $user->id);

        $teamPermissionLabels = $this->availableTeamPermissions($team);
        $memberAccessPermissionKeys = TeamWorkspaceAccess::permissionsForUser($user, $team);
        $memberAccessItems = collect($memberAccessPermissionKeys)
            ->map(function (string $permissionKey) use ($teamPermissionLabels): ?array {
                $label = (string) ($teamPermissionLabels[$permissionKey] ?? '');

                if ($label === '') {
                    return null;
                }

                return [
                    'key' => $permissionKey,
                    'label' => $label,
                ];
            })
            ->filter()
            ->values()
            ->all();
        $directoryMembersTeam = $this->directoryMembersTeamModel();

        return [
            'teamModel' => $team,
            'user' => $user,
            'accessibleTeams' => $accessibleTeams,
            'conversationTopicOptions' => [],
            'reviews' => collect(),
            'comments' => collect(),
            'conversations' => collect(),
            'activeConversation' => null,
            'pendingReviewCount' => 0,
            'conversationCount' => 0,
            'canManageTeam' => $canManageTeamForPortal,
            'canManageMembers' => $canManageMembersForPortal,
            'canManageInvites' => false,
            'canManageChat' => false,
            'canApprovePosts' => false,
            'canUseChat' => false,
            'teamPermissionLabels' => $teamPermissionLabels,
            'teamPermissionGroups' => [],
            'assignablePermissionCount' => count($teamPermissionLabels),
            'teamModuleLabels' => $this->availableTeamModules(),
            'teamAgentCatalog' => [],
            'previewEnabledAgents' => [],
            'activeProjectName' => null,
            'approvalQueueItems' => collect(),
            'approvalAgentFilters' => [],
            'workspaceAccounts' => TeamWorkspaceAccess::teamHasModule($team, 'channels')
                ? SocialAccount::query()
                    ->where('created_by_user_id', (int) $team->owner_user_id)
                    ->orderBy('display_name')
                    ->get(['id', 'display_name', 'provider_key', 'username'])
                : collect(),
            'publishingEnabled' => TeamWorkspaceAccess::teamHasModule($team, 'publishing'),
            'chatEnabled' => false,
            'currentUserTeamRole' => $this->currentUserRole($team, $user->id),
            'canCreateOwnedTeam' => false,
            'ownedTeamCount' => 0,
            'maxOwnedTeams' => 0,
            'teamCapabilityGroups' => TeamCapabilityPresenter::fromTeam($team, $user),
            'isWorkspaceAdmin' => false,
            'directoryMembersTeam' => $directoryMembersTeam,
            'directoryCanManageMembers' => $directoryMembersTeam
                ? $this->canManageMembers($directoryMembersTeam, $user->id)
                : false,
            'directoryCanManageInvites' => $directoryMembersTeam
                ? $this->canManageInvites($directoryMembersTeam, $user->id)
                : false,
            'directoryDeleteTeam' => null,
            'inviteCreditAllocation' => ['enabled' => false],
            'memberAccessItems' => $memberAccessItems,
        ];
    }

    protected function initializeWorkspace(): void
    {
        $accessibleTeams = $this->accessibleTeams($this->user()->id);
        $this->syncTeamState(null, $accessibleTeams);
    }

    protected function syncTeamState(?Team $team = null, ?Collection $accessibleTeams = null): void
    {
        $accessibleTeams ??= $this->accessibleTeams($this->user()->id);
        $team ??= $this->currentTeamModel($accessibleTeams);

        if (! $team) {
            $this->team = '';
            $this->conversation = '';
            $this->team_name = '';
            $this->team_description = '';
            $this->enabled_modules = [];
            $this->enabled_agents = [];
            $this->enabled_agent_features = [];

            return;
        }

        $viewerId = $this->user()->id;
        $memberPortalViewer = ! in_array(
            (string) $this->currentUserRole($team, $viewerId),
            ['owner', 'admin'],
            true,
        );

        $this->team = (string) $team->id;
        $this->team_name = (string) $team->name;
        $this->team_description = (string) ($team->description ?? '');

        if ($memberPortalViewer) {
            $this->syncCurrentMemberAccessState($team, $viewerId);
            session(['portal_team_id' => $team->id]);

            return;
        }

        $this->syncAgentWorkspaceState($team);
        $this->invite_permissions = $this->defaultPermissionsForRole('member', $team);
        $this->inviteManagedAccounts = [];
        $this->invite_credit_allocation = '';
        $this->syncMemberAccessState($team);
        session(['portal_team_id' => $team->id]);

        if (! TeamWorkspaceAccess::teamHasModule($team, 'chat')) {
            $this->conversation = '';

            if ($this->teams_tab === 'chat') {
                $this->teams_tab = 'overview';
            }
        } else {
            $conversationExists = TeamConversation::query()
                ->where('team_id', $team->id)
                ->when($this->conversation !== '', fn ($query) => $query->whereKey((int) $this->conversation))
                ->exists();

            if (! $conversationExists) {
                $this->conversation = (string) (TeamConversation::query()
                    ->where('team_id', $team->id)
                    ->latest('last_message_at')
                    ->value('id') ?? '');
            }
        }
    }

    protected function currentTeamOrFail(): Team
    {
        $team = $this->currentTeamModel();
        abort_if(! $team, 404);

        return $team;
    }

    protected function directoryTeamOrFail(int $teamId): Team
    {
        abort_if($teamId <= 0, 404);

        $team = Team::query()->with('owner')->findOrFail($teamId);
        abort_unless(TeamWorkspaceAccess::canAccessTeam($this->user(), $team), 403);

        return $team;
    }

    protected function directoryMembersTeamModel(): ?Team
    {
        if ($this->directory_members_team_id <= 0) {
            return null;
        }

        return Team::query()
            ->with([
                'owner',
                'members' => fn ($query) => $query->orderBy('name'),
            ])
            ->find($this->directory_members_team_id);
    }

    protected function currentTeamModel(?Collection $accessibleTeams = null): ?Team
    {
        $accessibleTeams ??= $this->accessibleTeams($this->user()->id);

        if ($accessibleTeams->isEmpty()) {
            return null;
        }

        $requestedTeamId = (int) ($this->team !== '' ? $this->team : session('portal_team_id', 0));

        if ($requestedTeamId > 0) {
            $team = $accessibleTeams->firstWhere('id', $requestedTeamId);
            if ($team) {
                return $team;
            }
        }

        return $accessibleTeams->first();
    }

    protected function activeConversationModel(Team $team): ?TeamConversation
    {
        return TeamConversation::query()
            ->where('team_id', $team->id)
            ->when(
                $this->conversation !== '',
                fn ($query) => $query->whereKey((int) $this->conversation),
                fn ($query) => $query->latest('last_message_at')
            )
            ->first();
    }

    protected function accessibleTeams(?int $userId): Collection
    {
        if (! $userId) {
            return collect();
        }

        $user = User::query()->find($userId);

        return TeamWorkspaceAccess::directoryTeamsForUser($user);
    }

    protected function syncCurrentMemberAccessState(Team $team, int $userId): void
    {
        $team->loadMissing([
            'members' => fn ($query) => $query->orderBy('name'),
        ]);

        $member = $team->members->firstWhere('id', $userId);

        if (! $member) {
            return;
        }

        $this->memberPermissions[$userId] = (int) $team->owner_user_id === $userId
            ? $this->defaultPermissionsForRole('owner', $team)
            : $this->decodePermissions(
                $member->pivot->permissions ?? null,
                (string) ($member->pivot->role ?? 'member'),
                $team,
            );

        $this->memberManagedAccounts[$userId] = (int) $team->owner_user_id === $userId
            ? array_map('strval', $this->availableManagedAccountIds($team))
            : $this->decodeManagedAccountIds($member->pivot->managed_account_ids ?? null);
    }

    protected function syncMemberAccessState(Team $team): void
    {
        $team->loadMissing([
            'members' => fn ($query) => $query->orderBy('name'),
        ]);

        $this->memberPermissions = $team->members
            ->mapWithKeys(fn ($member) => [(int) $member->id => (int) $team->owner_user_id === (int) $member->id
                ? $this->defaultPermissionsForRole('owner', $team)
                : $this->decodePermissions($member->pivot->permissions ?? null, (string) ($member->pivot->role ?? 'member'), $team)])
            ->all();

        $this->memberManagedAccounts = $team->members
            ->mapWithKeys(fn ($member) => [(int) $member->id => (int) $team->owner_user_id === (int) $member->id
                ? array_map('strval', $this->availableManagedAccountIds($team))
                : $this->decodeManagedAccountIds($member->pivot->managed_account_ids ?? null)])
            ->all();
    }

    protected function acceptInvite(User $user, string $inviteCode): mixed
    {
        $normalizedInviteCode = strtoupper(trim($inviteCode));

        $invitation = TeamInvitation::query()
            ->where('invite_code', $normalizedInviteCode)
            ->where('status', 'pending')
            ->first();

        if (! $invitation || ($invitation->expires_at && $invitation->expires_at->isPast())) {
            $this->notifyError(__('This invite code is invalid or has expired.'));

            return null;
        }

        if ($invitation->invited_user_id && (int) $invitation->invited_user_id !== (int) $user->id) {
            $this->notifyError(__('This invite is linked to another account. Sign in with the invited email address.'));

            return null;
        }

        if ($invitation->email && strcasecmp((string) $invitation->email, (string) $user->email) !== 0) {
            $this->notifyError(__('This invite was sent to a different email address.'));

            return null;
        }

        if ($invitation->team->members()->where('users.id', $user->id)->exists()) {
            session(['portal_team_id' => $invitation->team_id]);
            $this->team = (string) $invitation->team_id;
            $this->notifySuccess(__('You are already a member of this team.'));

            return null;
        }

        if (! $this->canJoinTeamUnderCurrentPlan($user, $invitation->team)) {
            $this->notifyError(__('This team has reached the maximum member limit for its current plan.'));

            return null;
        }

        $acceptedRole = in_array($invitation->role, ['admin', 'editor', 'member'], true)
            ? $invitation->role
            : 'member';

        $invitation->team->members()->syncWithoutDetaching([
            $user->id => [
                'role' => $acceptedRole,
                'permissions' => $this->encodePermissions(
                    is_array($invitation->permissions) && $invitation->permissions !== []
                        ? $invitation->permissions
                        : $this->defaultPermissionsForRole($acceptedRole, $invitation->team)
                ),
                'managed_account_ids' => $this->encodeManagedAccountIds(
                    $this->filterManagedAccountIdsForTeam(
                        $this->decodeManagedAccountIds((array) data_get($invitation->metadata, 'managed_account_ids', [])),
                        $invitation->team,
                    )
                ),
            ],
        ]);

        $invitation->update([
            'status' => 'accepted',
            'accepted_by_user_id' => $user->id,
            'accepted_at' => now(),
        ]);

        session(['portal_team_id' => $invitation->team_id]);

        return $this->redirectRoute('portal.teams', ['team' => $invitation->team_id], navigate: true);
    }

    protected function canManageTeam(?Team $team, ?int $userId): bool
    {
        if ($this->userIsWorkspaceAdmin($userId)) {
            return $team !== null;
        }

        return $this->hasTeamPermission($team, $userId, 'team.manage');
    }

    protected function canManageMembers(?Team $team, ?int $userId): bool
    {
        if ($this->userIsWorkspaceAdmin($userId)) {
            return $team !== null;
        }

        return $this->hasTeamPermission($team, $userId, 'member.manage');
    }

    protected function canManageInvites(?Team $team, ?int $userId): bool
    {
        if ($this->userIsWorkspaceAdmin($userId)) {
            return $team !== null;
        }

        return $this->isTeamOwner($team, $userId);
    }

    protected function canApprovePosts(?Team $team, ?int $userId): bool
    {
        if ($this->userIsWorkspaceAdmin($userId)) {
            return $team !== null;
        }

        return $this->hasTeamPermission($team, $userId, 'post.approve');
    }

    protected function canManageChat(?Team $team, ?int $userId): bool
    {
        if ($this->userIsWorkspaceAdmin($userId)) {
            return $team !== null;
        }

        return $this->hasTeamPermission($team, $userId, 'chat.manage');
    }

    protected function canUseChat(?Team $team, ?int $userId): bool
    {
        if (! $team || ! $userId) {
            return false;
        }

        if (! TeamWorkspaceAccess::teamHasModule($team, 'chat')) {
            return false;
        }

        return $this->hasTeamPermission($team, $userId, 'chat.manage')
            || $this->hasTeamPermission($team, $userId, 'chat.participate');
    }

    protected function canAccessConversation(TeamConversation $conversation, int $userId): bool
    {
        return $conversation->participants()->where('users.id', $userId)->exists()
            || $conversation->team()->where('owner_user_id', $userId)->exists();
    }

    protected function defaultPermissionsForRole(string $role, ?Team $team = null): array
    {
        if ($role === 'owner') {
            return array_keys($this->availableTeamPermissions($team));
        }

        return TeamPermissionRegistry::defaultPermissionsForRole($role, TeamWorkspaceAccess::enabledModules($team));
    }

    protected function availableTeamPermissions(?Team $team = null): array
    {
        return TeamPermissionRegistry::permissionLabels(null);
    }

    /**
     * @return list<array{key: string, label: string, items: array<string, string>}>
     */
    protected function assignableTeamPermissionGroups(?Team $team = null): array
    {
        $user = $team?->owner ?? $this->user();
        $agentLabels = collect(TeamAgentModuleCatalog::agentsForUser($user))
            ->mapWithKeys(fn (array $agent, string $key): array => [$key => (string) $agent['label']])
            ->all();

        $agentColors = collect(TeamAgentModuleCatalog::agents())
            ->mapWithKeys(fn (array $agent, string $key): array => [$key => (string) ($agent['color'] ?? '#2563eb')])
            ->all();

        $groups = [
            'workspace' => [
                'key' => 'workspace',
                'label' => __('Workspace'),
                'color' => '#6366f1',
                'items' => [],
            ],
        ];

        foreach ($agentLabels as $agentKey => $agentLabel) {
            $groups[$agentKey] = [
                'key' => $agentKey,
                'label' => $agentLabel,
                'color' => $agentColors[$agentKey] ?? '#2563eb',
                'items' => [],
            ];
        }

        foreach ($this->availableTeamPermissions($team) as $permissionKey => $permissionLabel) {
            $groupKey = $this->permissionGroupKey((string) $permissionKey);

            if ($groupKey !== 'workspace' && ! array_key_exists($groupKey, $agentLabels)) {
                continue;
            }

            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'key' => $groupKey,
                    'label' => str($groupKey)->headline()->toString(),
                    'color' => $agentColors[$groupKey] ?? '#6366f1',
                    'items' => [],
                ];
            }

            $groups[$groupKey]['items'][(string) $permissionKey] = (string) $permissionLabel;
        }

        return collect($groups)
            ->filter(fn (array $group): bool => $group['items'] !== [])
            ->map(function (array $group): array {
                ksort($group['items']);

                return $group;
            })
            ->values()
            ->all();
    }

    protected function permissionGroupKey(string $permissionKey): string
    {
        if (in_array($permissionKey, ['team.manage', 'member.manage'], true)) {
            return 'workspace';
        }

        $module = TeamPermissionRegistry::permissionModule($permissionKey);

        if (is_string($module) && $module !== '') {
            $agentKey = TeamAgentModuleCatalog::registryModuleAgentKey($module);

            if ($agentKey !== null) {
                return $agentKey;
            }
        }

        if (preg_match('/^([a-z_]+)\.[a-z0-9_]+\.access$/', $permissionKey, $matches) === 1) {
            return $matches[1];
        }

        return 'workspace';
    }

    protected function availableTeamModules(): array
    {
        return TeamPermissionRegistry::moduleLabels(true);
    }

    protected function syncAgentWorkspaceState(Team $team): void
    {
        $user = $this->user();

        $this->enabled_agents = TeamWorkspaceAccess::storedEnabledAgents($team)
            ?? TeamAgentModuleCatalog::defaultEnabledAgentsForUser($user);

        $this->enabled_modules = TeamWorkspaceAccess::enabledModules($team);
        $registryDefaults = TeamAgentModuleCatalog::defaultRegistryModulesForUser($user);

        if (! is_array($team->enabled_modules)) {
            $this->enabled_modules = array_values(array_intersect($this->enabled_modules, $registryDefaults));
        }

        $this->enabled_agent_features = TeamWorkspaceAccess::storedEnabledAgentFeatures($team)
            ?? TeamAgentModuleCatalog::defaultFeatureKeysForUser($user);

        if (! is_array($team->enabled_agent_features)) {
            $enabledAgents = $this->enabled_agents;
            $this->enabled_agent_features = collect(TeamAgentModuleCatalog::defaultFeatureKeysForUser($user))
                ->filter(function (string $featureKey) use ($enabledAgents) {
                    $agentKey = explode('.', $featureKey, 2)[0] ?? '';

                    return in_array($agentKey, $enabledAgents, true);
                })
                ->values()
                ->all();
        }

        $this->enabled_agent_features = $this->normalizeEnabledAgentFeatures($this->enabled_agent_features);
    }

    /**
     * @param  list<string>  $featureKeys
     * @return list<string>
     */
    protected function normalizeEnabledAgentFeatures(array $featureKeys): array
    {
        $legacyMap = [
            'website.ai_site_generator' => 'website.create_site',
            'website.pages' => 'website.create_site',
            'website.blog' => 'website.create_site',
            'website.forms' => 'website.create_site',
            'website.dashboard' => 'website.create_site',
            'website.templates' => 'website.create_site',
        ];

        $allowed = collect(TeamAgentModuleCatalog::defaultFeatureKeysForUser($this->user()))
            ->flip();

        return collect($featureKeys)
            ->map(fn (string $featureKey): string => $legacyMap[$featureKey] ?? $featureKey)
            ->filter(fn (string $featureKey): bool => $allowed->has($featureKey))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<string, array{label: string, coming_soon: bool}>
     */
    protected function approvalAgentFilterOptions(?User $user = null, ?Team $team = null): array
    {
        $user ??= $this->user();
        $planUser = $team?->owner ?? $user;

        $options = [
            'all' => [
                'label' => __('All'),
                'coming_soon' => false,
            ],
        ];

        foreach (TeamAgentModuleCatalog::agentsForTeamOverview($planUser, $team) as $agentKey => $agentDefinition) {
            $options[$agentKey] = [
                'label' => (string) $agentDefinition['label'],
                'coming_soon' => TeamAgentModuleCatalog::isAgentUnderDevelopment($agentKey),
            ];
        }

        return $options;
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    protected function approvalQueueItems(?Team $team): \Illuminate\Support\Collection
    {
        if (! $team) {
            return collect();
        }

        $reviews = TeamPostReview::query()
            ->where('team_id', $team->id)
            ->where('status', 'pending')
            ->with(['post', 'submitter'])
            ->latest('submitted_at')
            ->get();

        $accountIds = $reviews
            ->map(fn (TeamPostReview $review) => (int) ($review->post?->account_id ?? 0))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $accountsById = $accountIds === []
            ? collect()
            : SocialAccount::query()->whereIn('id', $accountIds)->get()->keyBy('id');

        return $reviews
            ->map(fn (TeamPostReview $review) => $this->mapApprovalQueueItem($review, $accountsById))
            ->filter()
            ->when(
                $this->approval_agent_filter !== 'all',
                fn (\Illuminate\Support\Collection $items) => $items
                    ->filter(fn (array $item) => ($item['agent'] ?? '') === $this->approval_agent_filter)
                    ->values()
            );
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function mapApprovalQueueItem(TeamPostReview $review, ?\Illuminate\Support\Collection $accountsById = null): ?array
    {
        $metadata = is_array($review->metadata) ? $review->metadata : [];
        $agent = (string) ($metadata['agent'] ?? 'social');
        $submitter = (string) ($review->submitter?->name ?: __('Unknown'));

        if ($agent === 'social' && $review->post) {
            $post = $review->post;
            $postData = is_array($post->data) ? $post->data : [];
            $titleBody = trim((string) ($postData['title'] ?? ''));
            if ($titleBody === '') {
                $titleBody = Str::limit(trim((string) ($postData['caption'] ?? '')), 72);
            }
            if ($titleBody === '') {
                $titleBody = __('Untitled post');
            }

            $channel = $accountsById?->get((int) $post->account_id)
                ?? SocialAccount::query()->find((int) $post->account_id);
            $providerLabel = $channel
                ? (string) ($channel->display_name ?: str((string) $channel->provider_key)->headline())
                : str((string) ($post->social_network ?? 'social'))->headline();

            return [
                'id' => (int) $review->id,
                'agent' => 'social',
                'title' => __('Post: :title', ['title' => $titleBody]),
                'subtitle' => $submitter.' • '.$providerLabel,
                'can_decide' => true,
            ];
        }

        $displayTitle = trim((string) ($metadata['title'] ?? __('Approval item')));

        $subtitleParts = array_filter([
            $submitter,
            (string) ($metadata['context'] ?? TeamAgentModuleCatalog::agents()[$agent]['label'] ?? str($agent)->headline()),
        ]);

        return [
            'id' => (int) $review->id,
            'agent' => $agent,
            'title' => match ($agent) {
                'website' => __('Blog page: :title', ['title' => $displayTitle]),
                'seo' => __('Meta titles update for :title', ['title' => $displayTitle]),
                'email' => __('Campaign: :title', ['title' => $displayTitle]),
                default => $displayTitle,
            },
            'subtitle' => implode(' • ', $subtitleParts),
            'can_decide' => (bool) ($metadata['can_decide'] ?? false),
        ];
    }

    protected function conversationTopicOptions(): array
    {
        return [
            __('Content planning') => __('Content planning'),
            __('Campaign coordination') => __('Campaign coordination'),
            __('Post approvals') => __('Post approvals'),
            __('Publishing schedule') => __('Publishing schedule'),
            __('Customer support') => __('Customer support'),
            __('General discussion') => __('General discussion'),
        ];
    }

    protected function hasTeamPermission(?Team $team, ?int $userId, string $permission): bool
    {
        if (! $team || ! $userId) {
            return false;
        }

        $user = User::query()->find($userId);

        return TeamWorkspaceAccess::hasPermission($user, $permission, $team);
    }

    protected function permissionsForTeamMember(Team $team, int $userId): array
    {
        $user = User::query()->find($userId);

        return TeamWorkspaceAccess::permissionsForUser($user, $team);
    }

    protected function currentUserRole(Team $team, int $userId): string
    {
        if ((int) $team->owner_user_id === $userId) {
            return 'owner';
        }

        return (string) ($team->members->firstWhere('id', $userId)?->pivot->role
            ?? $team->members()->where('users.id', $userId)->first()?->pivot?->role
            ?? 'member');
    }

    protected function isTeamOwner(?Team $team, ?int $userId): bool
    {
        return $team && $userId && (int) $team->owner_user_id === (int) $userId;
    }

    protected function userIsWorkspaceAdmin(?int $userId): bool
    {
        return false;
    }

    protected function decodePermissions(mixed $permissions, string $role = 'member', ?Team $team = null): array
    {
        $decodedPermissions = [];

        if (is_array($permissions)) {
            $decodedPermissions = collect($permissions)->filter()->map(fn ($permission) => (string) $permission)->unique()->values()->all();
        }

        if ($decodedPermissions === [] && is_string($permissions) && trim($permissions) !== '') {
            $decoded = json_decode($permissions, true);

            if (is_array($decoded)) {
                $decodedPermissions = collect($decoded)->filter()->map(fn ($permission) => (string) $permission)->unique()->values()->all();
            }
        }

        $decodedPermissions = $this->normalizeStoredTeamPermissions($decodedPermissions);

        $knownPermissions = collect($decodedPermissions)
            ->filter(fn ($permission) => TeamPermissionRegistry::hasPermission((string) $permission))
            ->map(fn ($permission) => (string) $permission)
            ->values()
            ->all();
        $containsLegacyPermissions = count($knownPermissions) !== count($decodedPermissions);
        $defaultPermissions = $this->filterPermissionsForEnabledModules($this->defaultPermissionsForRole($role, $team), $team);

        if ($knownPermissions === []) {
            return $defaultPermissions;
        }

        if ($containsLegacyPermissions) {
            return collect(array_merge($defaultPermissions, $knownPermissions))
                ->filter(fn ($permission) => TeamPermissionRegistry::hasPermission((string) $permission))
                ->unique()
                ->values()
                ->all();
        }

        return $this->normalizeStoredTeamPermissions(
            collect($knownPermissions)
                ->unique()
                ->values()
                ->all()
        );
    }

  /**
     * @param  list<string>  $permissions
     * @return list<string>
     */
    protected function normalizeStoredTeamPermissions(array $permissions): array
    {
        $legacyMap = [
            'website.ai_site_generator.access' => 'website.create_site.access',
            'website.pages.access' => 'website.create_site.access',
            'website.blog.access' => 'website.create_site.access',
            'website.forms.access' => 'website.create_site.access',
            'website.dashboard.access' => 'website.create_site.access',
            'website.templates.access' => 'website.create_site.access',
        ];

        return collect($permissions)
            ->map(fn (string $permission): string => $legacyMap[$permission] ?? $permission)
            ->unique()
            ->values()
            ->all();
    }

    protected function filterPermissionsForEnabledModules(array $permissions, ?Team $team): array
    {
        return collect($permissions)
            ->reject(fn ($permission) => str_starts_with((string) $permission, 'chat.'))
            ->filter(fn ($permission) => $this->permissionEnabledForTeam((string) $permission, $team))
            ->map(fn ($permission) => (string) $permission)
            ->unique()
            ->values()
            ->all();
    }

    protected function permissionEnabledForTeam(string $permission, ?Team $team): bool
    {
        $module = TeamPermissionRegistry::permissionModule($permission);

        return $module ? TeamWorkspaceAccess::teamHasModule($team, $module) : true;
    }

    protected function encodePermissions(?array $permissions): ?string
    {
        if ($permissions === null) {
            return null;
        }

        return json_encode(array_values($permissions), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function decodeManagedAccountIds(mixed $managedAccountIds): array
    {
        if (is_array($managedAccountIds)) {
            return collect($managedAccountIds)
                ->map(fn ($id) => (string) (int) $id)
                ->filter(fn ($id) => (int) $id > 0)
                ->unique()
                ->values()
                ->all();
        }

        if (is_string($managedAccountIds) && trim($managedAccountIds) !== '') {
            $decoded = json_decode($managedAccountIds, true);

            if (is_array($decoded)) {
                return collect($decoded)
                    ->map(fn ($id) => (string) (int) $id)
                    ->filter(fn ($id) => (int) $id > 0)
                    ->unique()
                    ->values()
                    ->all();
            }
        }

        return [];
    }

    protected function encodeManagedAccountIds(?array $managedAccountIds): ?string
    {
        if ($managedAccountIds === null) {
            return null;
        }

        return json_encode(array_values($managedAccountIds), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function filterManagedAccountIdsForTeam(array $managedAccountIds, Team $team): array
    {
        $availableAccountIds = $this->availableManagedAccountIds($team);

        return collect($managedAccountIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0 && in_array($id, $availableAccountIds, true))
            ->unique()
            ->values()
            ->all();
    }

    protected function availableManagedAccountIds(Team $team): array
    {
        return \Modules\AppTeams\Support\TeamWorkspaceAccess::accessibleAccountsQueryForTeam($team, $this->user())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function makeQrCodeSvg(string $value): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(
                220,
                2,
                null,
                null,
                Fill::uniformColor(new Rgb(15, 23, 42), new Rgb(255, 255, 255))
            ),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($value);
    }

    protected function notifySuccess(string $message): void
    {
        $this->statusMessage = $message;
        $this->errorMessage = null;
        $this->dispatch('app-toast', type: 'success', message: $message);
    }

    protected function notifyError(string $message): void
    {
        $this->errorMessage = $message;
        $this->statusMessage = null;
        $this->dispatch('app-toast', type: 'error', message: $message);
    }

    protected function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    protected function teamsEnabled(?Team $team = null): bool
    {
        $planUser = $this->teamsPlanUser($team);

        if (! $planUser?->plan) {
            return true;
        }

        return $planUser->hasPlanFeature('teams') || $planUser->hasPlanFeature('teams_feature');
    }

    protected function maxTeamMembers(?Team $team = null): ?int
    {
        $limit = (int) ($this->teamsPlanUser($team)?->planLimit('max_team_members', -1) ?? -1);

        return $limit < 0 ? null : $limit;
    }

    protected function hasReachedTeamMemberLimit(Team $team): bool
    {
        $limit = $this->maxTeamMembers($team);

        if ($limit === null) {
            return false;
        }

        return $team->members()->count() >= $limit;
    }

    protected function canJoinTeamUnderCurrentPlan(User $user, Team $team): bool
    {
        $planUser = $this->teamsPlanUser($team) ?: $user;

        if ($planUser?->plan && ! ($planUser->hasPlanFeature('teams') || $planUser->hasPlanFeature('teams_feature'))) {
            return false;
        }

        $limit = (int) ($planUser?->planLimit('max_team_members', -1) ?? -1);

        if ($limit < 0) {
            return true;
        }

        return $team->members()->count() < $limit;
    }

    protected function teamsPlanUser(?Team $team = null): ?User
    {
        $user = auth()->user();
        $team ??= $this->currentTeamModel($user ? $this->accessibleTeams($user->id) : collect());
        $team ??= TeamWorkspaceAccess::activeTeam($user);

        return $team?->owner ?: $user;
    }

    /**
     * @return array{enabled: bool}
     */
    protected function inviteCreditAllocationContext(?Team $team): array
    {
        if ($team === null || ! function_exists('credit_service')) {
            return ['enabled' => false];
        }

        return ['enabled' => true];
    }

    protected function workspaceOwnerCanAllocateCredits(Team $team, int $amount): bool
    {
        if ($amount < 1 || ! function_exists('credit_service')) {
            return true;
        }

        $owner = $team->owner ?? $this->user();
        $summary = credit_service()->summary($owner);

        if ($summary['unlimited'] ?? false) {
            return true;
        }

        $remaining = (int) ($summary['total_remaining'] ?? $summary['remaining'] ?? 0);
        if ($remaining < $amount) {
            $this->addError(
                'invite_credit_allocation',
                __('You do not have enough credits available to allocate this amount.'),
            );

            return false;
        }

        return true;
    }
}
