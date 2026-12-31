<?php

namespace Modules\AppCredits\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\AppCredits\Models\CreditRequest;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class StoreCreditRequestController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $ownerUserId = (int) TeamWorkspaceAccess::workspaceOwnerUserId($user);
        abort_unless($ownerUserId > 0 && $ownerUserId !== (int) $user->id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $hasPending = CreditRequest::query()
            ->where('requester_user_id', (int) $user->id)
            ->where('status', CreditRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'amount' => [__('You already have a pending credit request. Wait for your agency owner to respond.')],
            ]);
        }

        $team = TeamWorkspaceAccess::resolveTeam($user);
        $message = trim((string) ($validated['message'] ?? ''));

        CreditRequest::query()->create([
            'requester_user_id' => (int) $user->id,
            'workspace_owner_user_id' => $ownerUserId,
            'team_id' => $team?->id,
            'amount' => (int) $validated['amount'],
            'message' => $message !== '' ? $message : null,
            'status' => CreditRequest::STATUS_PENDING,
        ]);

        if (function_exists('log_activity')) {
            log_activity('credits.request', 'Requested more workspace credits.', [
                'amount' => (int) $validated['amount'],
                'workspace_owner_user_id' => $ownerUserId,
                'team_id' => $team?->id,
            ]);
        }

        $amount = (int) $validated['amount'];

        return redirect()
            ->back()
            ->with('status', __('Your request for :amount credits was sent to your agency owner.', ['amount' => number_format($amount)]))
            ->with('credit_request_sent', $amount);
    }
}