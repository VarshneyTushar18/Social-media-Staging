<?php

namespace Modules\AdminUser\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AdminUser\Models\AuditLog;

class ClearPortalActivityController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        AuditLog::query()
            ->portalAccountActivity((int) $user->id)
            ->delete();

        return redirect()
            ->back()
            ->with('status', __('Activity log cleared.'))
            ->with('portal_activity_cleared', true);
    }
}