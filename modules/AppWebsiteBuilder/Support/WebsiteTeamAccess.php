<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppTeams\Support\TeamAgentModuleCatalog;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class WebsiteTeamAccess
{
    /** @var list<string> */
    public const FEATURE_KEYS = ['dashboard', 'templates', 'domains', 'audit'];

    /** @var array<string, string> */
    public const FEATURE_ROUTE_NAMES = [
        'dashboard' => 'portal.agents.website.overview',
        'templates' => 'portal.agents.website.templates',
        'domains' => 'portal.agents.website.domains',
        'audit' => 'portal.agents.website.audit',
    ];

    public static function permissionKey(string $featureKey): string
    {
        return 'website.'.strtolower(trim($featureKey)).'.access';
    }

    public static function workspaceUser(?User $user): ?User
    {
        if (! $user) {
            return null;
        }

        $team = TeamWorkspaceAccess::activeTeam($user);

        if ($team && (int) $team->owner_user_id > 0 && (int) $team->owner_user_id !== (int) $user->id) {
            return $team->owner;
        }

        return $user;
    }

    public static function userHasWebsiteAgent(?User $user): bool
    {
        if ($user === null || ! class_exists(AgencyOnboarding::class)) {
            return false;
        }

        return in_array('website', app(AgencyOnboarding::class)->enabledAgentsForProject($user), true);
    }

    public static function ensureWebsiteWorkspaceIsReady(?User $user = null): void
    {
        $user ??= auth()->user();
        abort_unless($user, 403);

        if (! class_exists(AgencyOnboarding::class)) {
            abort(403);
        }

        $onboarding = app(AgencyOnboarding::class);
        $workspaceUser = self::workspaceUser($user) ?? $user;

        abort_unless($onboarding->isComplete($workspaceUser), 403);
        abort_unless(in_array('website', $onboarding->enabledAgentsForProject($workspaceUser), true), 403);
    }

    public static function landingRouteName(?User $user): ?string
    {
        if (! $user || ! self::canAccessAnyFeature($user)) {
            return null;
        }

        foreach (self::FEATURE_KEYS as $featureKey) {
            if (self::canAccessFeature($user, $featureKey)) {
                return self::FEATURE_ROUTE_NAMES[$featureKey] ?? null;
            }
        }

        return null;
    }

    public static function teamHasWebsiteAgent(?User $user): bool
    {
        if (! self::userHasWebsiteAgent($user)) {
            return false;
        }

        $team = TeamWorkspaceAccess::activeTeam($user);

        if (! $team) {
            return true;
        }

        // Project-enabled website is enough for owners and direct accounts; team
        // agent toggles only gate provisioned members (same as portal agent list).
        if ($user !== null && ! $user->isTeamProvisionedMember()) {
            return true;
        }

        $enabledAgents = TeamWorkspaceAccess::storedEnabledAgents($team)
            ?? TeamAgentModuleCatalog::defaultEnabledAgentsForUser($team->owner);

        return in_array('website', $enabledAgents, true);
    }

    public static function canAccessFeature(?User $user, string $featureKey): bool
    {
        if (! self::teamHasWebsiteAgent($user)) {
            return false;
        }

        $team = TeamWorkspaceAccess::activeTeam($user);

        if (! $team) {
            return true;
        }

        return TeamWorkspaceAccess::hasPermission($user, self::permissionKey($featureKey), $team);
    }

    public static function canAccessAnyFeature(?User $user): bool
    {
        foreach (self::FEATURE_KEYS as $featureKey) {
            if (self::canAccessFeature($user, $featureKey)) {
                return true;
            }
        }

        return false;
    }
}