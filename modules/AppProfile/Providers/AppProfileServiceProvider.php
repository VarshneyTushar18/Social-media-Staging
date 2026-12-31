<?php

namespace Modules\AppProfile\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\AdminUser\Models\Agency;
use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;
use Modules\AppCredits\Support\CreditBillingUser;
use Modules\AppCredits\Support\CreditService;
use Modules\AppCredits\Support\PortalCreditAccess;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class AppProfileServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/config.php', 'modules.appprofile');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'appprofile');

        register_user_dashboard_item('app-profile.welcome', [
            'title' => 'Welcome',
            'view' => 'appprofile::dashboard.welcome',
            'region' => 'welcome',
            'surfaces' => ['workspace'],
            'order' => 10,
            'data' => fn ($user) => (function () use ($user) {
                $billingUser = CreditBillingUser::resolve($user);
                $billingUser?->loadMissing(['plan', 'nextPlan']);

                $credits = function_exists('credit_workspace_summary')
                    ? credit_workspace_summary($user)
                    : credit_summary($billingUser);
                $usageBreakdown = app(CreditService::class)->usageBreakdown($billingUser, 5);
                $used = (int) ($credits['used'] ?? 0);
                $remaining = $credits['remaining'];
                $unlimited = (bool) ($credits['unlimited'] ?? false);
                $limit = $unlimited ? null : max($used, (int) ($credits['limit'] ?? 0));
                $usagePercent = $unlimited
                    ? 0
                    : ($limit > 0 ? min(100, (int) round(($used / $limit) * 100)) : 0);

                $ownerUserId = $user ? TeamWorkspaceAccess::workspaceOwnerUserId($user) : 0;
                $agencyName = $ownerUserId > 0
                    ? (string) (Agency::query()->where('owner_user_id', $ownerUserId)->value('name') ?: '')
                    : '';
                $activeTeam = $user ? TeamWorkspaceAccess::resolveTeam($user) : null;
                $activeTeam?->loadMissing('owner');
                $workspaceLabel = (string) ($activeTeam?->name ?: '');

                if ($workspaceLabel === '' && $activeTeam?->owner) {
                    $ownerDisplay = (string) ($activeTeam->owner->name ?: $activeTeam->owner->username ?: '');
                    $workspaceLabel = $ownerDisplay !== ''
                        ? __(':name\'s Team', ['name' => $ownerDisplay])
                        : __('Workspace');
                } elseif ($workspaceLabel === '') {
                    $workspaceLabel = __('Workspace');
                }

                return [
                    'user' => $user,
                    'billingUser' => $billingUser,
                    'dateBadge' => now()->translatedFormat('j F Y'),
                    'roleLabel' => __('Team member'),
                    'todayLabel' => now()->translatedFormat('l, j F Y'),
                    'workspaceTeamName' => $workspaceLabel,
                    'agencyName' => $agencyName !== '' ? $agencyName : __('Agency'),
                    'planName' => $billingUser?->plan?->name ?? __('No plan assigned'),
                    'planExpiryLabel' => $billingUser?->plan_expires_at
                        ? __('Expires: :date', ['date' => $billingUser->plan_expires_at->format('Y-m-d')])
                        : __('Expires: Unlimited'),
                    'credits' => [
                        'used' => $used,
                        'remaining' => $remaining,
                        'unlimited' => $unlimited,
                        'limit' => $limit,
                        'usage_percent' => $usagePercent,
                        'charges_count' => (int) ($credits['charges_count'] ?? 0),
                        'started_at' => $credits['started_at'] ?? null,
                        'last_consumed_at' => $credits['last_consumed_at'] ?? null,
                    ],
                    'usageBreakdown' => $usageBreakdown,
                    'usesWorkspaceBilling' => $billingUser && $user && (int) $billingUser->id !== (int) $user->id,
                    'canViewPortalCredits' => PortalCreditAccess::userCanViewPortalCredits($user)
                        && Route::has('portal.credits'),
                    'portalCreditsUrl' => Route::has('portal.credits') ? route('portal.credits') : null,
                    'canRequestMoreCredits' => $ownerUserId > 0
                        && $user
                        && (int) $user->id !== $ownerUserId
                        && Route::has('portal.credits.request'),
                    'creditRequestUrl' => Route::has('portal.credits.request') ? route('portal.credits.request') : null,
                ];
            })(),
            'visible' => fn ($user) => $user !== null && ! AgencyWorkspaceDashboard::usesOwnerLayout($user),
        ]);

        register_header_item([
            'view' => 'appprofile::partials.header-user-menu',
            'position' => 'end',
            'order' => 80,
        ], 'user');

        register_header_item([
            'view' => 'appprofile::partials.header-user-menu',
            'position' => 'end',
            'order' => 80,
        ], 'admin');

    }
}
