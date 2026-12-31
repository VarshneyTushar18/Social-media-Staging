<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppTeams\Support\TeamAgentModuleCatalog;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class WebsiteTeamAccess
{
    /** @var list<string> */
    public const FEATURE_KEYS = ['create_site', 'domains', 'audit'];

    /** @var array<string, string> */
    public const FEATURE_ROUTE_NAMES = [
        'create_site' => 'portal.agents.website.dashboard',
        'domains' => 'portal.agents.website.domains',
        'audit' => 'portal.agents.website.audit',
    ];

    /** @var array<string, string> */
    protected const LEGACY_FEATURE_ALIASES = [
        'dashboard' => 'create_site',
        'templates' => 'create_site',
    ];

    /** @var list<string> */
    protected const LEGACY_CREATE_SITE_PERMISSIONS = [
        'website.dashboard.access',
        'website.templates.access',
    ];

    /** @var list<string> */
    protected const LEGACY_CREATE_SITE_TEAM_FEATURES = [
        'website.dashboard',
        'website.templates',
    ];

    public static function permissionKey(string $featureKey): string
    {
        return 'website.'.strtolower(trim(self::canonicalFeatureKey($featureKey))).'.access';
    }

    public static function canonicalFeatureKey(string $featureKey): string
    {
        $key = strtolower(trim($featureKey));

        return self::LEGACY_FEATURE_ALIASES[$key] ?? $key;
    }

    public static function canCreateSite(?User $user): bool
    {
        return self::canAccessFeature($user, 'create_site');
    }

    public static function canManageDomains(?User $user): bool
    {
        return self::canAccessFeature($user, 'domains');
    }

    /**
     * @return list<string>
     */
    public static function permissionKeysForFeature(string $featureKey): array
    {
        $canonical = self::canonicalFeatureKey($featureKey);
        $keys = [self::permissionKey($canonical)];

        if ($canonical === 'create_site') {
            $keys = array_merge($keys, self::LEGACY_CREATE_SITE_PERMISSIONS);
        }

        return array_values(array_unique($keys));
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
        abort_unless(in_array('website', $onboarding->enabledAgentsForProject($user), true), 403);
        abort_unless(self::teamHasWebsiteAgent($user), 403);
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

        return 'portal.agents.website.overview';
    }

    public static function teamHasWebsiteAgent(?User $user): bool
    {
        if (! self::userHasWebsiteAgent($user)) {
            return false;
        }

        $team = TeamWorkspaceAccess::teamForAgentScope($user);

        if (! $team) {
            return true;
        }

        if (TeamWorkspaceAccess::userBypassesWorkspaceRestrictions($user, $team)) {
            return true;
        }

        $enabledAgents = TeamWorkspaceAccess::storedEnabledAgents($team)
            ?? TeamAgentModuleCatalog::defaultEnabledAgentsForUser($team->owner);

        return in_array('website', $enabledAgents, true);
    }

    public static function teamHasFeature(?User $user, string $featureKey): bool
    {
        $team = TeamWorkspaceAccess::teamForAgentScope($user);

        if (! $team) {
            return true;
        }

        if (TeamWorkspaceAccess::userBypassesWorkspaceRestrictions($user, $team)) {
            return true;
        }

        $canonical = self::canonicalFeatureKey($featureKey);
        $stored = TeamWorkspaceAccess::storedEnabledAgentFeatures($team);

        if ($stored === null) {
            return true;
        }

        $required = [TeamAgentModuleCatalog::featureStorageKey('website', $canonical)];

        if ($canonical === 'create_site') {
            $required = array_merge($required, self::LEGACY_CREATE_SITE_TEAM_FEATURES);
        }

        foreach ($required as $featureStorageKey) {
            if (in_array($featureStorageKey, $stored, true)) {
                return true;
            }
        }

        return false;
    }

    public static function canAccessFeature(?User $user, string $featureKey): bool
    {
        if (! self::teamHasWebsiteAgent($user)) {
            return false;
        }

        $team = TeamWorkspaceAccess::teamForAgentScope($user);

        if ($team && ! self::teamHasFeature($user, $featureKey)) {
            return false;
        }

        if (! $team) {
            return true;
        }

        foreach (self::permissionKeysForFeature($featureKey) as $permissionKey) {
            if (TeamWorkspaceAccess::hasPermission($user, $permissionKey, $team)) {
                return true;
            }
        }

        return false;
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