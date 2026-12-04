<?php

namespace Modules\AppTeams\Support;

use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;

class TeamMemberAccessPresenter
{
    /**
     * @param  list<string>  $permissions
     * @return list<string>
     */
    public static function tags(Team $team, User $member, array $permissions, bool $isOwner): array
    {
        if ($isOwner) {
            return self::ownerTags($team);
        }

        return self::memberTags($permissions);
    }

    /**
     * @return list<string>
     */
    protected static function ownerTags(Team $team): array
    {
        $tags = [];

        $enabledAgents = TeamWorkspaceAccess::storedEnabledAgents($team);

        if ($enabledAgents === null) {
            $enabledAgents = TeamAgentModuleCatalog::defaultEnabledAgentsForUser($team->owner);
        }

        foreach (TeamAgentModuleCatalog::agentsForUser($team->owner) as $agentKey => $agentDefinition) {
            if (! in_array($agentKey, $enabledAgents, true)) {
                continue;
            }

            $tags[] = strtoupper((string) $agentDefinition['label']).': '.__('FULL');
        }

        $tags[] = __('MANAGE MEMBERS AND ROLES');
        $tags[] = __('MANAGE TEAM PROFILE');

        return $tags;
    }

    /**
     * @param  list<string>  $permissions
     * @return list<string>
     */
    protected static function memberTags(array $permissions): array
    {
        $tags = [];

        if (in_array('post.publish', $permissions, true)) {
            $tags[] = __('SOCIAL MEDIA: FULL');
        } elseif (in_array('post.approve', $permissions, true)) {
            $tags[] = __('SOCIAL MEDIA: APPROVE');
        } elseif (in_array('post.create', $permissions, true)) {
            $tags[] = __('SOCIAL MEDIA: CREATE');
        }

        if (in_array('channel.manage', $permissions, true)) {
            $tags[] = __('CHANNELS: MANAGE');
        } elseif (in_array('channel.view', $permissions, true)) {
            $tags[] = __('CHANNELS: VIEW');
        }

        if (in_array('chat.participate', $permissions, true)) {
            $tags[] = __('PARTICIPATE IN CHAT');
        }

        if (in_array('member.manage', $permissions, true)) {
            $tags[] = __('MANAGE MEMBERS AND ROLES');
        }

        if (in_array('team.manage', $permissions, true)) {
            $tags[] = __('MANAGE TEAM PROFILE');
        }

        if (in_array('website.dashboard.access', $permissions, true)) {
            $tags[] = __('WEBSITE: DASHBOARD & SITES');
        }

        if (in_array('website.templates.access', $permissions, true)) {
            $tags[] = __('WEBSITE: TEMPLATES');
        }

        if (in_array('website.domains.access', $permissions, true)) {
            $tags[] = __('WEBSITE: DOMAINS');
        }

        if (in_array('website.audit.access', $permissions, true)) {
            $tags[] = __('WEBSITE: AUDIT');
        }

        return $tags;
    }
}