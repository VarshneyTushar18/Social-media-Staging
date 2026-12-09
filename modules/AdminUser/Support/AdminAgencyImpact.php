<?php

namespace Modules\AdminUser\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\Team;
use Modules\AppAgencyOnboarding\Models\AgencyProject;

class AdminAgencyImpact
{
    public function __construct(
        protected AdminAgencyDirectory $directory,
    ) {}

    /**
     * @return array{
     *     teams: int,
     *     members: int,
     *     credits_remaining: int|null,
     *     ai_generations: int,
     *     posts: int,
     *     social_accounts: int,
     *     projects: int
     * }
     */
    public function forAgency(Agency $agency): array
    {
        $ownerId = (int) $agency->owner_user_id;
        $owner = $agency->owner;
        $credit = $owner?->creditSummary() ?? [];

        $teamIds = Team::query()->where('owner_user_id', $ownerId)->pluck('id');
        $members = 0;

        if ($teamIds->isNotEmpty() && Schema::hasTable('team_user')) {
            $members = (int) DB::table('team_user')->whereIn('team_id', $teamIds)->distinct()->count('user_id');
        }

        $posts = 0;

        if (Schema::hasTable('posts') && Schema::hasColumn('posts', 'user_id')) {
            $posts = (int) DB::table('posts')->where('user_id', $ownerId)->count();
        }

        $socialAccounts = 0;

        if (Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'created_by_user_id')) {
            $socialAccounts = (int) DB::table('social_accounts')->where('created_by_user_id', $ownerId)->count();
        }

        $aiGenerations = 0;

        if (Schema::hasTable('credit_usage_logs')) {
            $aiGenerations = (int) DB::table('credit_usage_logs')->where('user_id', $ownerId)->count();
        }

        $projects = Schema::hasTable('agency_projects')
            ? (int) AgencyProject::query()->where('owner_user_id', $ownerId)->count()
            : $this->directory->projectCountForAgency($agency);

        return [
            'teams' => $this->directory->teamCountForAgency($agency),
            'members' => $members,
            'credits_remaining' => $credit['remaining'] ?? $credit['total_remaining'] ?? null,
            'ai_generations' => $aiGenerations,
            'posts' => $posts,
            'social_accounts' => $socialAccounts,
            'projects' => $projects,
        ];
    }
}