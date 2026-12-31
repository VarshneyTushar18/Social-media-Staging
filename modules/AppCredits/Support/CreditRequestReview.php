<?php

namespace Modules\AppCredits\Support;

use Illuminate\Validation\ValidationException;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;
use Modules\AppCredits\Models\CreditRequest;

class CreditRequestReview
{
    public function __construct(
        protected CreditTopupService $topups,
        protected CreditService $credits,
    ) {}

    public function agencyOwnerCanReview(User $owner, CreditRequest $request): bool
    {
        if (! AgencyWorkspaceDashboard::usesOwnerLayout($owner)) {
            return false;
        }

        return (int) $request->workspace_owner_user_id === (int) $owner->id
            && $request->status === CreditRequest::STATUS_PENDING;
    }

    public function approve(User $owner, CreditRequest $request): CreditRequest
    {
        abort_unless($this->agencyOwnerCanReview($owner, $request), 403);

        $request->loadMissing('requester');
        $requester = $request->requester;
        abort_unless($requester instanceof User, 404);

        $amount = max(0, (int) $request->amount);
        if ($amount < 1) {
            throw ValidationException::withMessages([
                'credit_request' => [__('This credit request is invalid.')],
            ]);
        }

        $ownerSummary = $this->credits->summary($owner);
        if (! ($ownerSummary['unlimited'] ?? false)) {
            $remaining = (int) ($ownerSummary['total_remaining'] ?? $ownerSummary['remaining'] ?? 0);
            if ($remaining < $amount) {
                throw ValidationException::withMessages([
                    'credit_request' => [__('You do not have enough credits available to approve this request.')],
                ]);
            }
        }

        $this->topups->grantAdjustment($requester, $amount, [
            'source' => 'member_credit_request',
            'credit_request_id' => (int) $request->id,
            'approved_by_user_id' => (int) $owner->id,
        ]);

        $request->update(['status' => CreditRequest::STATUS_APPROVED]);

        if (function_exists('log_activity')) {
            $memberName = (string) ($requester->name ?: $requester->username ?: __('Member'));

            log_activity('credits.request.approve', __('Approved :member\'s credit request for :amount credits.', [
                'member' => $memberName,
                'amount' => number_format($amount),
            ]), [
                'metadata' => [
                    'credit_request_id' => (int) $request->id,
                    'requester_user_id' => (int) $requester->id,
                    'requester_name' => $memberName,
                    'amount' => $amount,
                ],
            ]);
        }

        return $request->fresh();
    }

    public function reject(User $owner, CreditRequest $request): CreditRequest
    {
        abort_unless($this->agencyOwnerCanReview($owner, $request), 403);

        $request->loadMissing('requester');
        $requester = $request->requester;

        $request->update(['status' => CreditRequest::STATUS_REJECTED]);

        if (function_exists('log_activity')) {
            $memberName = $requester instanceof User
                ? (string) ($requester->name ?: $requester->username ?: __('Member'))
                : __('Member');

            log_activity('credits.request.reject', __('Rejected :member\'s credit request.', [
                'member' => $memberName,
            ]), [
                'metadata' => [
                    'credit_request_id' => (int) $request->id,
                    'requester_user_id' => (int) $request->requester_user_id,
                    'requester_name' => $memberName,
                ],
            ]);
        }

        return $request->fresh();
    }
}