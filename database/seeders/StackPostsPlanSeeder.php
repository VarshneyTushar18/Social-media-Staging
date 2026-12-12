<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AdminPlans\Models\AdminPlan;
use Modules\AdminPlans\Support\PlanPermissionSchema;
use Modules\AppChannels\Support\ChannelCatalog;

class StackPostsPlanSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->plans() as $plan) {
            $plan['permissions'] = $this->normalizePermissions($plan['permissions'] ?? []);

            AdminPlan::query()->updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }

    protected function plans(): array
    {
        return [
            [
                'name' => 'Free',
                'slug' => 'free',
                'status' => true,
                'featured' => true,
                'currency' => '$',
                'price' => 0,
                'type' => 1,
                'free_plan' => true,
                'default_signup_plan' => true,
                'trial_day' => 0,
                'position' => 5,
                'desc' => 'Start with social media management and one agent while you explore the platform.',
                'permissions' => $this->freePermissions(),
            ],
            [
                'name' => 'Starter Monthly',
                'slug' => 'starter-monthly',
                'status' => true,
                'featured' => false,
                'currency' => '$',
                'price' => 19,
                'type' => 1,
                'free_plan' => false,
                'trial_day' => 7,
                'position' => 10,
                'desc' => 'For solo creators and small brands starting with consistent Facebook and Instagram publishing.',
                'permissions' => $this->starterPermissions(),
            ],
            [
                'name' => 'Growth Monthly',
                'slug' => 'growth-monthly',
                'status' => true,
                'featured' => true,
                'currency' => '$',
                'price' => 39,
                'type' => 1,
                'free_plan' => false,
                'trial_day' => 10,
                'position' => 20,
                'desc' => 'For teams running recurring campaigns, queues, bulk publishing, and smarter content workflows.',
                'permissions' => $this->growthPermissions(),
            ],
            [
                'name' => 'Agency Monthly',
                'slug' => 'agency-monthly',
                'status' => true,
                'featured' => false,
                'currency' => '$',
                'price' => 79,
                'type' => 1,
                'free_plan' => false,
                'trial_day' => 14,
                'position' => 30,
                'desc' => 'For agencies and high-volume operators managing multiple brands, workspaces, and publishing pipelines.',
                'permissions' => $this->agencyPermissions(),
            ],
            [
                'name' => 'Starter Yearly',
                'slug' => 'starter-yearly',
                'status' => true,
                'featured' => false,
                'currency' => '$',
                'price' => 190,
                'type' => 2,
                'free_plan' => false,
                'trial_day' => 14,
                'position' => 10,
                'desc' => 'Yearly starter access for predictable publishing with better value and room to grow.',
                'permissions' => $this->starterPermissions(),
            ],
            [
                'name' => 'Growth Yearly',
                'slug' => 'growth-yearly',
                'status' => true,
                'featured' => true,
                'currency' => '$',
                'price' => 390,
                'type' => 2,
                'free_plan' => false,
                'trial_day' => 21,
                'position' => 20,
                'desc' => 'Best for scaling teams that want yearly savings across automation, scheduling, and team workflows.',
                'permissions' => $this->growthPermissions(),
            ],
            [
                'name' => 'Agency Yearly',
                'slug' => 'agency-yearly',
                'status' => true,
                'featured' => false,
                'currency' => '$',
                'price' => 790,
                'type' => 2,
                'free_plan' => false,
                'trial_day' => 30,
                'position' => 30,
                'desc' => 'Full-year agency capacity for larger workspaces, more channels, and advanced StackPosts operations.',
                'permissions' => $this->agencyPermissions(),
            ],
            [
                'name' => 'Starter Lifetime',
                'slug' => 'starter-lifetime',
                'status' => true,
                'featured' => false,
                'currency' => '$',
                'price' => 149,
                'type' => 3,
                'free_plan' => false,
                'trial_day' => 30,
                'position' => 10,
                'desc' => 'One-time access for lean teams that want a durable StackPosts publishing setup.',
                'permissions' => $this->starterPermissions(),
            ],
            [
                'name' => 'Growth Lifetime',
                'slug' => 'growth-lifetime',
                'status' => true,
                'featured' => true,
                'currency' => '$',
                'price' => 299,
                'type' => 3,
                'free_plan' => false,
                'trial_day' => 45,
                'position' => 20,
                'desc' => 'One-time purchase for active teams that need automation, AI workflows, and stronger publishing throughput.',
                'permissions' => $this->growthPermissions(),
            ],
            [
                'name' => 'Agency Lifetime',
                'slug' => 'agency-lifetime',
                'status' => true,
                'featured' => false,
                'currency' => '$',
                'price' => 599,
                'type' => 3,
                'free_plan' => false,
                'trial_day' => 60,
                'position' => 30,
                'desc' => 'Lifetime agency tier for heavy publishing teams managing many clients, assets, and automations.',
                'permissions' => $this->agencyPermissions(),
            ],
        ];
    }

    protected function freePermissions(): array
    {
        $permissions = $this->starterPermissions();
        $permissions['agent_social'] = true;
        $permissions['agent_seo'] = true;
        $permissions['agent_email'] = true;
        $permissions['agent_website'] = true;
        $permissions['max_agents_per_project'] = 4;
        $permissions = array_merge($permissions, $this->seoLimitPermissions(2, 5, 2, 1));

        return $permissions;
    }

    /**
     * @return array<string, int>
     */
    protected function seoLimitPermissions(int $aiRuns, int $audits, int $aiCreditCost, int $sitesMax = 1): array
    {
        return [
            'seo_ai_runs_per_month' => $aiRuns,
            'seo_audits_per_month' => $audits,
            'seo_audit_pages_per_run' => 1,
            'credit_cost_seo_health_check_ai' => $aiCreditCost,
            'seo_sites_max' => max(1, $sitesMax),
        ];
    }

    protected function starterPermissions(): array
    {
        return array_merge([
            'credits_usage' => true,
            'credits_usage_limit' => 300,
            'ai_publishing_generate_content' => 1,
            'ai_publishing_generate_image' => 3,
            'channels' => true,
            'max_channels' => 6,
            'channel_count_mode' => 'entire_social_network',
            'channel_facebook_pages' => true,
            'channel_instagram_profiles' => true,
            'publishing' => true,
            'max_posts_per_month' => 120,
            'facebook_page' => true,
            'instagram_profile' => true,
            'campaign_publishing' => true,
            'label_publishing' => false,
            'files' => true,
            'file_google_drive' => false,
            'file_dropbox' => false,
            'file_onedrive' => false,
            'image_editor' => true,
            'max_storage_size_mb' => 2048,
            'max_file_size_mb' => 128,
            'captions' => true,
            'bulk_posts' => false,
            'max_bulk_posts_per_csv' => 0,
            'url_shorteners' => false,
            'groups' => false,
            'ai_publishing' => false,
            'max_ai_publishing_posts_per_month' => 0,
            'ai_publishing_generate_images' => false,
            'ai_publishing_user_schedule_time' => false,
            'support' => true,
            'teams' => true,
            'max_owned_teams' => 1,
            'max_team_members' => 2,
            'affiliate' => false,
            'rss_schedules' => false,
            'watermark' => false,
            'agent_social' => true,
            'agent_seo' => true,
            'agent_email' => true,
            'agent_website' => true,
            'max_agents_per_project' => 4,
        ], $this->seoLimitPermissions(10, 30, 1, 3));
    }

    protected function growthPermissions(): array
    {
        return array_merge([
            'credits_usage' => true,
            'credits_usage_limit' => 2000,
            'ai_publishing_generate_content' => 1,
            'ai_publishing_generate_image' => 3,
            'channels' => true,
            'max_channels' => 20,
            'channel_count_mode' => 'entire_social_network',
            'channel_facebook_pages' => true,
            'channel_instagram_profiles' => true,
            'publishing' => true,
            'max_posts_per_month' => 600,
            'facebook_page' => true,
            'instagram_profile' => true,
            'campaign_publishing' => true,
            'label_publishing' => true,
            'files' => true,
            'file_google_drive' => true,
            'file_dropbox' => false,
            'file_onedrive' => false,
            'image_editor' => true,
            'max_storage_size_mb' => 10240,
            'max_file_size_mb' => 512,
            'captions' => true,
            'bulk_posts' => true,
            'max_bulk_posts_per_csv' => 500,
            'url_shorteners' => true,
            'groups' => true,
            'ai_publishing' => true,
            'max_ai_publishing_posts_per_month' => 80,
            'ai_publishing_generate_images' => true,
            'ai_publishing_user_schedule_time' => true,
            'support' => true,
            'teams' => true,
            'max_owned_teams' => 3,
            'max_team_members' => 5,
            'affiliate' => true,
            'rss_schedules' => true,
            'watermark' => true,
            'agent_social' => true,
            'agent_seo' => true,
            'agent_email' => true,
            'agent_website' => true,
            'max_agents_per_project' => 4,
        ], $this->seoLimitPermissions(40, 120, 1, 10));
    }

    protected function agencyPermissions(): array
    {
        return array_merge([
            'credits_usage' => true,
            'credits_usage_limit' => -1,
            'ai_publishing_generate_content' => 1,
            'ai_publishing_generate_image' => 3,
            'channels' => true,
            'max_channels' => -1,
            'channel_count_mode' => 'entire_social_network',
            'channel_facebook_pages' => true,
            'channel_instagram_profiles' => true,
            'publishing' => true,
            'max_posts_per_month' => -1,
            'facebook_page' => true,
            'instagram_profile' => true,
            'campaign_publishing' => true,
            'label_publishing' => true,
            'files' => true,
            'file_google_drive' => true,
            'file_dropbox' => true,
            'file_onedrive' => true,
            'image_editor' => true,
            'max_storage_size_mb' => 51200,
            'max_file_size_mb' => 2048,
            'captions' => true,
            'bulk_posts' => true,
            'max_bulk_posts_per_csv' => -1,
            'url_shorteners' => true,
            'groups' => true,
            'ai_publishing' => true,
            'max_ai_publishing_posts_per_month' => -1,
            'ai_publishing_generate_images' => true,
            'ai_publishing_user_schedule_time' => true,
            'support' => true,
            'agency_workspace' => true,
            'teams' => true,
            'max_owned_teams' => -1,
            'max_team_members' => 15,
            'affiliate' => true,
            'rss_schedules' => true,
            'watermark' => true,
            'agent_social' => true,
            'agent_seo' => true,
            'agent_email' => true,
            'agent_website' => true,
            'max_agents_per_project' => 4,
        ], $this->seoLimitPermissions(200, 500, 1, 30));
    }

    protected function normalizePermissions(array $permissions): array
    {
        /** @var PlanPermissionSchema $schema */
        $schema = app(PlanPermissionSchema::class);
        $defaults = $schema->normalize($schema->mapToState([]));
        $normalized = array_replace($defaults, $permissions);

        $normalized = $this->synchronizeParentFlags($normalized);

        if (($normalized['max_channels'] ?? 0) === -1) {
            $normalized = $this->enableAllChannelCapabilities($normalized);
            $normalized = $this->enableAllPublishingCapabilities($normalized);
        }

        return $normalized;
    }

    protected function synchronizeParentFlags(array $permissions): array
    {
        $permissions['channels'] = $this->truthy($permissions['channels'] ?? false)
            || $this->truthy($permissions['max_channels'] ?? 0)
            || $this->hasTruthyPrefixedKey($permissions, 'channel_');

        $permissions['publishing'] = $this->truthy($permissions['publishing'] ?? false)
            || $this->truthy($permissions['max_posts_per_month'] ?? 0)
            || $this->hasPublishingCapability($permissions)
            || $this->truthy($permissions['campaign_publishing'] ?? false)
            || $this->truthy($permissions['label_publishing'] ?? false);

        $permissions['ai_publishing'] = $this->truthy($permissions['ai_publishing'] ?? false)
            || $this->truthy($permissions['max_ai_publishing_posts_per_month'] ?? 0)
            || $this->truthy($permissions['ai_publishing_generate_images'] ?? false)
            || $this->truthy($permissions['ai_publishing_user_schedule_time'] ?? false);

        $permissions['ai_studio'] = $this->truthy($permissions['ai_studio'] ?? false)
            || $this->hasTruthyPrefixedKey($permissions, 'ai_studio_');

        $permissions['automation'] = $this->truthy($permissions['automation'] ?? false)
            || $this->truthy($permissions['max_automation_api_keys'] ?? 0)
            || $this->truthy($permissions['max_automation_webhooks'] ?? 0);

        if (! array_key_exists('max_owned_teams', $permissions) && $this->truthy($permissions['teams'] ?? false)) {
            if ($this->truthy($permissions['agency_workspace'] ?? false) || (int) ($permissions['max_team_members'] ?? 0) >= 15) {
                $permissions['max_owned_teams'] = -1;
            } elseif ((int) ($permissions['max_team_members'] ?? 0) >= 5) {
                $permissions['max_owned_teams'] = 3;
            } else {
                $permissions['max_owned_teams'] = 1;
            }
        }

        return $permissions;
    }

    protected function enableAllChannelCapabilities(array $permissions): array
    {
        /** @var ChannelCatalog $catalog */
        $catalog = app(ChannelCatalog::class);

        foreach ($catalog->capabilities() as $key => $capability) {
            $permissionKey = match ((string) $key) {
                'facebook_page' => 'channel_facebook_pages',
                'instagram_profile' => 'channel_instagram_profiles',
                default => 'channel_'.str_replace('-', '_', (string) $key),
            };

            $permissions[$permissionKey] = true;
        }

        return $permissions;
    }

    protected function enableAllPublishingCapabilities(array $permissions): array
    {
        /** @var ChannelCatalog $catalog */
        $catalog = app(ChannelCatalog::class);

        foreach ($catalog->capabilities() as $key => $capability) {
            if (! (bool) ($capability['supports_publishing'] ?? true)) {
                continue;
            }

            $permissions[(string) $key] = true;
        }

        return $permissions;
    }

    protected function hasTruthyPrefixedKey(array $permissions, string $prefix): bool
    {
        foreach ($permissions as $key => $value) {
            if (str_starts_with((string) $key, $prefix) && $this->truthy($value)) {
                return true;
            }
        }

        return false;
    }

    protected function hasPublishingCapability(array $permissions): bool
    {
        /** @var ChannelCatalog $catalog */
        $catalog = app(ChannelCatalog::class);

        foreach (array_keys($catalog->capabilities()) as $key) {
            if ($this->truthy($permissions[(string) $key] ?? false)) {
                return true;
            }
        }

        return false;
    }

    protected function truthy(mixed $value): bool
    {
        if (is_numeric($value)) {
            return (float) $value !== 0.0;
        }

        return in_array($value, [true, 1, '1'], true);
    }
}
