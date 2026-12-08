<?php

namespace Modules\AppTeams\Support;

use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgencyProjectScope;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;

class TeamAgentModuleCatalog
{
    /**
     * @return array<string, array{label: string, color: string, modules: list<array{key: string, label: string, type: string}>}>
     */
    public static function agents(): array
    {
        return [
            'social' => [
                'label' => __('Social Media'),
                'color' => '#2563eb',
                'modules' => [
                    ['key' => 'channels', 'label' => __('Channels'), 'type' => 'registry'],
                    ['key' => 'publishing', 'label' => __('Publishing'), 'type' => 'registry'],
                    ['key' => 'bulk_posts', 'label' => __('Bulk posts'), 'type' => 'registry'],
                    ['key' => 'ai_publishing', 'label' => __('AI publishing'), 'type' => 'registry'],
                    ['key' => 'ai_campaign_wizard', 'label' => __('AI Campaign Wizard'), 'type' => 'registry'],
                    ['key' => 'ai_trend_finder', 'label' => __('AI Trend Finder'), 'type' => 'registry'],
                    ['key' => 'ai_competitor_watch', 'label' => __('AI Competitor Watch'), 'type' => 'registry'],
                    ['key' => 'automation', 'label' => __('Automation API'), 'type' => 'registry'],
                ],
            ],
            'website' => [
                'label' => __('Website Builder'),
                'color' => '#7c3aed',
                'modules' => [
                    ['key' => 'dashboard', 'label' => __('Dashboard & sites'), 'type' => 'feature'],
                    ['key' => 'templates', 'label' => __('Templates'), 'type' => 'feature'],
                    ['key' => 'domains', 'label' => __('Domains'), 'type' => 'feature'],
                    ['key' => 'audit', 'label' => __('Website audit'), 'type' => 'feature'],
                ],
            ],
            'seo' => [
                'label' => __('SEO'),
                'color' => '#0d9488',
                'modules' => [
                    ['key' => 'keyword_research', 'label' => __('Keyword Research'), 'type' => 'feature'],
                    ['key' => 'site_audit', 'label' => __('Site Audit'), 'type' => 'feature'],
                    ['key' => 'rank_tracker', 'label' => __('Rank Tracker'), 'type' => 'feature'],
                    ['key' => 'content_optimizer', 'label' => __('Content Optimizer'), 'type' => 'feature'],
                    ['key' => 'backlinks', 'label' => __('Backlinks'), 'type' => 'feature'],
                ],
            ],
            'email' => [
                'label' => __('Email Marketing'),
                'color' => '#ea580c',
                'modules' => [
                    ['key' => 'campaigns', 'label' => __('Campaigns'), 'type' => 'feature'],
                    ['key' => 'audience', 'label' => __('Audience'), 'type' => 'feature'],
                    ['key' => 'automations', 'label' => __('Automations'), 'type' => 'feature'],
                    ['key' => 'templates', 'label' => __('Templates'), 'type' => 'feature'],
                    ['key' => 'analytics', 'label' => __('Analytics'), 'type' => 'feature'],
                ],
            ],
        ];
    }

    /**
     * Agent areas shown in team permissions UI but not yet assignable.
     *
     * @return list<string>
     */
    public static function underDevelopmentAgentKeys(): array
    {
        return ['seo', 'email'];
    }

    public static function isAgentUnderDevelopment(string $agentKey): bool
    {
        return in_array($agentKey, self::underDevelopmentAgentKeys(), true);
    }

    /**
     * @return array<string, array{label: string, color: string, modules: list<array{key: string, label: string, type: string}>}>
     */
    public static function agentsForUser(?User $user): array
    {
        if (! $user || ! class_exists(AgencyOnboarding::class)) {
            return array_intersect_key(self::agents(), array_flip(['social']));
        }

        $projectAgents = app(AgencyOnboarding::class)->projectEnabledAgents($user);

        return collect(self::agents())
            ->filter(fn (array $agent, string $key) => in_array($key, $projectAgents, true))
            ->all();
    }

    /**
     * Agents enabled on the team’s agency project (overview cards + approval filters).
     *
     * @return array<string, array{label: string, color: string, modules: list<array{key: string, label: string, type: string}>}>
     */
    public static function agentsForTeamOverview(?User $user, ?Team $team = null): array
    {
        if (! $user || ! class_exists(AgencyOnboarding::class)) {
            return array_intersect_key(self::agents(), array_flip(['social']));
        }

        $projectAgents = self::projectAgentKeysForTeamOverview($user, $team);

        return collect(self::agents())
            ->filter(fn (array $agent, string $key) => in_array($key, $projectAgents, true))
            ->all();
    }

    /**
     * @return list<string>
     */
    protected static function projectAgentKeysForTeamOverview(?User $user, ?Team $team): array
    {
        $onboarding = app(AgencyOnboarding::class);

        if ($team !== null && class_exists(AgencyProjectScope::class)) {
            $project = AgencyProjectScope::projectForTeam($team);

            if ($project !== null) {
                return $onboarding->storedEnabledAgentsForProject($project);
            }
        }

        return $onboarding->projectEnabledAgents($user);
    }

    public static function featureStorageKey(string $agentKey, string $moduleKey): string
    {
        return $agentKey.'.'.$moduleKey;
    }

    /**
     * @return list<string>
     */
    public static function registryModuleKeysForAgent(string $agentKey): array
    {
        return collect(self::agents()[$agentKey]['modules'] ?? [])
            ->where('type', 'registry')
            ->pluck('key')
            ->values()
            ->all();
    }

    public static function registryModuleAgentKey(string $moduleKey): ?string
    {
        foreach (self::agents() as $agentKey => $agentDefinition) {
            foreach ($agentDefinition['modules'] as $module) {
                if (($module['type'] ?? '') === 'registry' && (string) $module['key'] === $moduleKey) {
                    return $agentKey;
                }
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function defaultEnabledAgentsForUser(?User $user): array
    {
        return array_keys(self::agentsForUser($user));
    }

    /**
     * @return list<string>
     */
    public static function defaultFeatureKeysForUser(?User $user): array
    {
        $keys = [];

        foreach (self::agentsForUser($user) as $agentKey => $agent) {
            foreach ($agent['modules'] as $module) {
                if (($module['type'] ?? '') === 'feature') {
                    $keys[] = self::featureStorageKey($agentKey, (string) $module['key']);
                }
            }
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    public static function defaultRegistryModulesForUser(?User $user): array
    {
        $keys = [];

        foreach (self::agentsForUser($user) as $agentKey => $agent) {
            foreach ($agent['modules'] as $module) {
                if (($module['type'] ?? '') === 'registry') {
                    $keys[] = (string) $module['key'];
                }
            }
        }

        $available = array_keys(TeamPermissionRegistry::moduleLabels(true));

        return array_values(array_intersect($keys, $available));
    }

    public static function agentMeta(string $agentKey): ?array
    {
        $agent = AgentCatalog::get($agentKey);

        if ($agent) {
            return $agent;
        }

        return self::agents()[$agentKey] ?? null;
    }

    /**
     * When access is managed at the agent level, every enabled agent gets all of its modules.
     *
     * @param  list<string>  $enabledAgents
     * @return array{registry: list<string>, features: list<string>}
     */
    public static function moduleAccessForEnabledAgents(?User $user, array $enabledAgents): array
    {
        $registry = [];
        $features = [];
        $allowedRegistry = self::defaultRegistryModulesForUser($user);
        $allowedFeatures = self::defaultFeatureKeysForUser($user);

        foreach (self::agentsForUser($user) as $agentKey => $agentDefinition) {
            if (! in_array($agentKey, $enabledAgents, true)) {
                continue;
            }

            foreach ($agentDefinition['modules'] as $module) {
                if (($module['type'] ?? '') === 'registry') {
                    $key = (string) $module['key'];
                    if (in_array($key, $allowedRegistry, true)) {
                        $registry[] = $key;
                    }

                    continue;
                }

                if (($module['type'] ?? '') === 'feature') {
                    $featureKey = self::featureStorageKey($agentKey, (string) $module['key']);
                    if (in_array($featureKey, $allowedFeatures, true)) {
                        $features[] = $featureKey;
                    }
                }
            }
        }

        return [
            'registry' => array_values(array_unique($registry)),
            'features' => array_values(array_unique($features)),
        ];
    }
}