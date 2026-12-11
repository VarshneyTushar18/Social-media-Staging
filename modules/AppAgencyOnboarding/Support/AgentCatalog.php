<?php

namespace Modules\AppAgencyOnboarding\Support;

use Illuminate\Support\Facades\Route;

class AgentCatalog
{
    /**
     * Default landing route when the user opens an agent from the sidebar (workspace dashboard, not marketing overview).
     */
    public static function primaryRoute(string $key): string
    {
        return match ($key) {
            'website' => 'portal.agents.website.dashboard',
            'seo' => 'portal.agents.seo.dashboard',
            'email' => 'portal.agents.email.dashboard',
            'social' => Route::has('portal.publishing.calendar')
                ? 'portal.publishing.calendar'
                : 'portal.agents.social.overview',
            default => (string) (self::get($key)['route'] ?? 'portal.agents.social.overview'),
        };
    }
    /**
     * Shared project media (same routes on every agent and HQ).
     *
     * @return list<string>
     */
    public static function sharedLibrarySidebarSections(): array
    {
        return ['library'];
    }

    /**
     * Premium support tickets — Workspace dashboard (HQ) only, not inside agent shells.
     *
     * @return list<string>
     */
    public static function sharedHelpDeskSidebarSections(): array
    {
        return ['help-desk'];
    }

    /**
     * Full portal sidebar for the Social agent (workspace, publishing, etc.).
     *
     * @return list<string>
     */
    public static function socialSidebarSections(): array
    {
        return array_merge(
            ['overview', 'agents', 'workspace', 'content-tools'],
            self::sharedLibrarySidebarSections(),
            ['portal'],
        );
    }

    /**
     * Workspace HQ: agents only — library appears after an agent is opened.
     *
     * @return list<string>
     */
    public static function mainHubSidebarSections(): array
    {
        return array_merge(['agents', 'agent-coming-soon', 'collaboration'], self::sharedHelpDeskSidebarSections());
    }

    /**
     * Agents section only — dedicated agent shell (Website, SEO, Email).
     *
     * @return list<string>
     */
    public static function agentOnlySidebarSections(): array
    {
        return ['agents'];
    }

    /**
     * Website Builder: agent overview + website workspace tools (not social publishing).
     *
     * @return list<string>
     */
    public static function agentWorkspaceSidebarSections(): array
    {
        return array_merge(['agents', 'workspace'], self::sharedLibrarySidebarSections());
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'social' => [
                'key' => 'social',
                'label' => __('Social Media'),
                'short' => 'SM',
                'description' => __('Plans, writes and schedules posts, and replies to comments.'),
                'availability' => 'live',
                'plan_feature' => 'agent_social',
                'route' => 'portal.publishing.calendar',
                'color' => '#2563eb',
                'sidebar_sections' => self::socialSidebarSections(),
                'sidebar_active_when' => [
                    'portal.agents.social.*',
                    'portal.publishing.*',
                    'portal.channels',
                    'portal.channels.*',
                ],
            ],
            'website' => [
                'key' => 'website',
                'label' => __('Website Builder'),
                'short' => 'WB',
                'description' => __('Designs pages, publishes sites and manages domains.'),
                'availability' => 'live',
                'plan_feature' => 'agent_website',
                'route' => 'portal.agents.website.dashboard',
                'color' => '#7c3aed',
                'sidebar_sections' => self::agentWorkspaceSidebarSections(),
                'sidebar_active_when' => [
                    'portal.agents.website.*',
                ],
            ],
            'seo' => [
                'key' => 'seo',
                'label' => __('SEO'),
                'short' => 'SE',
                'description' => __('Tracks rankings, audits the site and writes content briefs.'),
                'availability' => 'live',
                'plan_feature' => 'agent_seo',
                'route' => 'portal.agents.seo.dashboard',
                'color' => '#0d9488',
                'sidebar_sections' => self::agentWorkspaceSidebarSections(),
                'sidebar_active_when' => [
                    'portal.agents.seo.*',
                ],
            ],
            'email' => [
                'key' => 'email',
                'label' => __('Email Marketing'),
                'short' => 'EM',
                'description' => __('Builds segments, writes campaigns and runs automations.'),
                'availability' => 'preview',
                'plan_feature' => 'agent_email',
                'route' => 'portal.agents.email.dashboard',
                'color' => '#ea580c',
                'sidebar_sections' => self::agentWorkspaceSidebarSections(),
                'sidebar_active_when' => [
                    'portal.agents.email.*',
                ],
            ],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function availability(string $key): string
    {
        $agent = self::get($key);

        return (string) ($agent['availability'] ?? 'live');
    }

    public static function isLive(string $key): bool
    {
        return self::availability($key) === 'live';
    }

    public static function isPreview(string $key): bool
    {
        return self::availability($key) === 'preview';
    }

    /**
     * @return list<string>
     */
    public static function liveKeys(): array
    {
        return array_values(array_filter(
            array_keys(self::all()),
            fn (string $key): bool => self::isLive($key),
        ));
    }

    /**
     * @return list<string>
     */
    public static function previewKeys(): array
    {
        return array_values(array_filter(
            array_keys(self::all()),
            fn (string $key): bool => self::isPreview($key),
        ));
    }
}
