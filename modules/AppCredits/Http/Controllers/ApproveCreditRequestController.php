<?php

namespace Modules\AppCredits\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppCredits\Models\CreditRequest;
use Modules\AppCredits\Support\CreditRequestReview;

class ApproveCreditRequestController
{
    public function __invoke(
        Request $request,
        CreditRequest $creditRequest,
        CreditRequestReview $review,
        AgencyOnboarding $onboarding,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $creditRequest->loadMissing('requester');
        $memberName = (string) ($creditRequest->requester?->name ?: $creditRequest->requester?->username ?: __('Member'));
        $amount = (int) $creditRequest->amount;

        $review->approve($user, $creditRequest);

        return redirect()
            ->to($onboarding->portalHomeRedirectPath($user))
            ->with('status', __('Approved :amount credits for :member.', [
                'amount' => number_format($amount),
                'member' => $memberName,
            ]))
            ->with('credit_request_reviewed', [
                'action' => 'approved',
                'amount' => $amount,
                'member_name' => $memberName,
            ]);
    }
}