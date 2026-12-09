<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\User;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgencyOwnerIsNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || $user->isTeamProvisionedMember() || ! Schema::hasTable('agencies')) {
            return $next($request);
        }

        $agency = Agency::query()
            ->where('owner_user_id', $user->id)
            ->when(Schema::hasColumn('agencies', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->first();

        if ($agency && (string) ($agency->status ?? 'active') === 'suspended') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', __('This agency workspace has been suspended. Contact support if you need help.'));
        }

        return $next($request);
    }
}