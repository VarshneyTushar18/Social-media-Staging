<?php

namespace Modules\AdminUser\Support;

use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\AuditLog;
use Modules\AdminUser\Models\User;
use Modules\AppCredits\Models\CreditRequest;

class PortalActivityDescription
{
    public static function forLog(AuditLog $log): string
    {
        $base = trim((string) ($log->description ?? ''));
        $metadata = self::normalizeMetadata($log->metadata);

        return match ((string) $log->event) {
            'credits.request.approve' => self::creditRequestApprove($log, $base, $metadata),
            'credits.request.reject' => self::creditRequestReject($log, $base, $metadata),
            default => $base !== '' ? $base : __('No description provided.'),
        };
    }

    protected static function creditRequestApprove(AuditLog $log, string $base, array $metadata): string
    {
        $memberName = self::memberName($metadata, $log);
        if ($memberName === '') {
            return self::isGenericCreditRequestDescription($base, 'approve')
                ? __('Approved a member credit request.')
                : ($base !== '' ? $base : __('Approved a member credit request.'));
        }

        $amount = (int) ($metadata['amount'] ?? 0);
        if ($amount < 1) {
            $amount = self::creditRequestAmount($metadata, $log);
        }

        return __('Approved :member\'s credit request for :amount credits.', [
            'member' => $memberName,
            'amount' => number_format(max(0, $amount)),
        ]);
    }

    protected static function creditRequestReject(AuditLog $log, string $base, array $metadata): string
    {
        $memberName = self::memberName($metadata, $log);
        if ($memberName === '') {
            return self::isGenericCreditRequestDescription($base, 'reject')
                ? __('Rejected a member credit request.')
                : ($base !== '' ? $base : __('Rejected a member credit request.'));
        }

        return __('Rejected :member\'s credit request.', [
            'member' => $memberName,
        ]);
    }

    protected static function memberName(array $metadata, ?AuditLog $log = null): string
    {
        $name = trim((string) ($metadata['requester_name'] ?? ''));
        if ($name !== '') {
            return $name;
        }

        $userId = (int) ($metadata['requester_user_id'] ?? 0);
        if ($userId > 0) {
            return self::displayName(User::query()->find($userId));
        }

        $requestId = (int) ($metadata['credit_request_id'] ?? 0);
        if ($requestId > 0 && Schema::hasTable('credit_requests')) {
            $request = CreditRequest::query()->with('requester')->find($requestId);

            return self::displayName($request?->requester);
        }

        if ($log !== null) {
            return self::memberNameFromNearbyCreditRequest($log);
        }

        return '';
    }

    protected static function memberNameFromNearbyCreditRequest(AuditLog $log): string
    {
        if (! Schema::hasTable('credit_requests') || ! $log->created_at) {
            return '';
        }

        $ownerId = (int) ($log->causer_user_id ?? 0);
        if ($ownerId < 1) {
            return '';
        }

        $status = (string) $log->event === 'credits.request.reject'
            ? CreditRequest::STATUS_REJECTED
            : CreditRequest::STATUS_APPROVED;

        $logAt = $log->created_at;

        $request = CreditRequest::query()
            ->with('requester')
            ->where('workspace_owner_user_id', $ownerId)
            ->where('status', $status)
            ->whereBetween('updated_at', [
                $logAt->copy()->subMinutes(5),
                $logAt->copy()->addMinutes(5),
            ])
            ->get()
            ->sortBy(fn (CreditRequest $row) => abs($row->updated_at?->diffInSeconds($logAt) ?? PHP_INT_MAX))
            ->first();

        return self::displayName($request instanceof CreditRequest ? $request->requester : null);
    }

    protected static function creditRequestAmount(array $metadata, ?AuditLog $log = null): int
    {
        $requestId = (int) ($metadata['credit_request_id'] ?? 0);
        if ($requestId > 0 && Schema::hasTable('credit_requests')) {
            return max(0, (int) CreditRequest::query()->whereKey($requestId)->value('amount'));
        }

        if ($log === null || ! Schema::hasTable('credit_requests') || ! $log->created_at) {
            return 0;
        }

        $ownerId = (int) ($log->causer_user_id ?? 0);
        if ($ownerId < 1) {
            return 0;
        }

        $status = (string) $log->event === 'credits.request.reject'
            ? CreditRequest::STATUS_REJECTED
            : CreditRequest::STATUS_APPROVED;

        $logAt = $log->created_at;

        $request = CreditRequest::query()
            ->where('workspace_owner_user_id', $ownerId)
            ->where('status', $status)
            ->whereBetween('updated_at', [
                $logAt->copy()->subMinutes(5),
                $logAt->copy()->addMinutes(5),
            ])
            ->get()
            ->sortBy(fn (CreditRequest $row) => abs($row->updated_at?->diffInSeconds($logAt) ?? PHP_INT_MAX))
            ->first();

        return $request instanceof CreditRequest ? max(0, (int) $request->amount) : 0;
    }

    protected static function displayName(?User $user): string
    {
        if ($user === null) {
            return '';
        }

        return trim((string) ($user->name ?: $user->username ?: ''));
    }

    /**
     * @return array<string, mixed>
     */
    protected static function normalizeMetadata(mixed $metadata): array
    {
        if (! is_array($metadata)) {
            return [];
        }

        if ($metadata === []) {
            return [];
        }

        if (
            count($metadata) === 1
            && is_array($metadata['metadata'] ?? null)
        ) {
            return $metadata['metadata'];
        }

        return $metadata;
    }

    protected static function isGenericCreditRequestDescription(string $description, string $action): bool
    {
        $description = trim($description);
        if ($description === '') {
            return true;
        }

        $generic = match ($action) {
            'reject' => __('Rejected a member credit request.'),
            default => __('Approved a member credit request.'),
        };

        return $description === $generic || $description === 'Approved a member credit request.' || $description === 'Rejected a member credit request.';
    }
}