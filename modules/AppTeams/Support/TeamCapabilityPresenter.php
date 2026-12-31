<?php

namespace Modules\AppTeams\Support;

use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;

class TeamCapabilityPresenter
{
    /**
     * Capability groups stored on a team record (member read-only views).
     *
     * @return list<array{key: string, label: string, capabilities: list<string>}>
     */
    public static function fromTeam(?Team $team, ?User $contextUser = null): array
    {
        if (! $team) {
            return [];
        }

        $planUser = $team->owner ?? $contextUser;
        $enabledAgents = TeamWorkspaceAccess::storedEnabledAgents($team)
            ?? TeamAgentModuleCatalog::defaultEnabledAgentsForUser($planUser);

        $moduleAccess = TeamAgentModuleCatalog::moduleAccessForEnabledAgents($planUser, $enabledAgents);
        $enabledModules = TeamWorkspaceAccess::enabledModules($team);

        $storedFeatures = TeamWorkspaceAccess::storedEnabledAgentFeatures($team);

        if (is_array($team->enabled_agents)) {
            $enabledFeatures = collect($moduleAccess['features'])
                ->filter(function (string $featureKey) use ($enabledAgents) {
                    $agentKey = explode('.', $featureKey, 2)[0] ?? '';

                    return in_array($agentKey, $enabledAgents, true);
                })
                ->values()
                ->all();
        } elseif ($storedFeatures !== null) {
            $enabledFeatures = $storedFeatures;
        } else {
            $enabledFeatures = collect($moduleAccess['features'])
                ->filter(function (string $featureKey) use ($enabledAgents) {
                    $agentKey = explode('.', $featureKey, 2)[0] ?? '';

                    return in_array($agentKey, $enabledAgents, true);
                })
                ->values()
                ->all();
        }

        return self::buildGroups($planUser, $enabledAgents, $enabledModules, $enabledFeatures);
    }

    /**
     * Live preview for owners editing agent toggles (matches saveTeam output).
     *
     * @param  list<string>  $enabledAgents
     * @return list<array{key: string, label: string, capabilities: list<string>}>
     */
    public static function fromAgentSelection(
        ?User $planUser,
        array $enabledAgents,
    ): array {
        $moduleAccess = TeamAgentModuleCatalog::moduleAccessForEnabledAgents($planUser, $enabledAgents);
        $registryModules = TeamWorkspaceAccess::normalizeModuleList($moduleAccess['registry']);
        $alwaysEnabled = TeamPermissionRegistry::alwaysEnabledModuleKeys();
        $registryModules = array_values(array_unique(array_merge($registryModules, $alwaysEnabled)));

        return self::buildGroups(
            $planUser,
            $enabledAgents,
            $registryModules,
            $moduleAccess['features'],
        );
    }

    /**
     * @param  list<string>  $enabledAgents
     * @param  list<string>  $enabledRegistryModules
     * @param  list<string>  $enabledFeatures
     * @return list<array{key: string, label: string, capabilities: list<string>}>
     */
    protected static function buildGroups(
        ?User $planUser,
        array $enabledAgents,
        array $enabledRegistryModules,
        array $enabledFeatures,
    ): array {
        $groups = [];
        $moduleLabels = TeamPermissionRegistry::moduleLabels(true);
        $assignedRegistryKeys = [];

        foreach (TeamAgentModuleCatalog::agentsForUser($planUser) as $agentKey => $agentDefinition) {
            if (TeamAgentModuleCatalog::isAgentUnderDevelopment($agentKey)) {
                continue;
            }

            if (! in_array($agentKey, $enabledAgents, true)) {
                continue;
            }

            $capabilities = [];

            foreach ($agentDefinition['modules'] as $module) {
                $type = (string) ($module['type'] ?? 'registry');
                $moduleKey = (string) $module['key'];
                $label = (string) $module['label'];

                if ($type === 'registry') {
                    if (in_array($moduleKey, $enabledRegistryModules, true)) {
                        $capabilities[] = $label;
                        $assignedRegistryKeys[] = $moduleKey;
                    }

                    continue;
                }

                if ($type === 'feature') {
                    $featureKey = TeamAgentModuleCatalog::featureStorageKey($agentKey, $moduleKey);

                    if (in_array($featureKey, $enabledFeatures, true)) {
                        $capabilities[] = $label;
                    }
                }
            }

            if ($capabilities === []) {
                continue;
            }

            $groups[] = [
                'key' => $agentKey,
                'label' => (string) $agentDefinition['label'],
                'capabilities' => array_values(array_unique($capabilities)),
            ];
        }

        $workspaceCapabilities = [];

        foreach (TeamPermissionRegistry::alwaysEnabledModuleKeys() as $moduleKey) {
            if (! in_array($moduleKey, $enabledRegistryModules, true)) {
                continue;
            }

            if (in_array($moduleKey, $assignedRegistryKeys, true)) {
                continue;
            }

            $workspaceCapabilities[] = (string) ($moduleLabels[$moduleKey] ?? str($moduleKey)->headline());
        }

        if ($workspaceCapabilities !== []) {
            $groups[] = [
                'key' => 'workspace',
                'label' => __('Team workspace'),
                'capabilities' => array_values(array_unique($workspaceCapabilities)),
            ];
        }

        return $groups;
    }
}