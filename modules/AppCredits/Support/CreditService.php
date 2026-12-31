<?php

namespace Modules\AppCredits\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\AdminUser\Models\User;
use Modules\AppCredits\Models\CreditUsageLog;
use RuntimeException;

class CreditService
{
    public function __construct(
        protected CreditSettings $settings,
        protected CreditTopupService $topups,
    ) {}

    public function summary(?User $user): array
    {
        if (! $user) {
            return [
                'limit' => null,
                'used' => 0,
                'remaining' => null,
                'unlimited' => true,
                'started_at' => null,
                'expires_at' => null,
                'plan_limit' => null,
                'plan_used' => 0,
                'plan_remaining' => null,
                'topup_remaining' => 0,
                'total_remaining' => null,
                'low_balance' => false,
            ];
        }

        $limit = $this->planLimit($user);
        $startedAt = $this->startedAt($user);
        $used = $this->used($user);
        $unlimited = ! $user->plan || $limit === -1;
        $topupRemaining = $unlimited ? 0 : $this->topups->remaining($user);
        $planUsed = $unlimited ? 0 : $this->planUsed($user, $used);
        $planRemaining = $unlimited ? null : max(0, $limit - $planUsed);
        $totalRemaining = $unlimited ? null : ($planRemaining + $topupRemaining);

        $chargesBase = CreditUsageLog::query()
            ->charges()
            ->notRefunded()
            ->where('user_id', $user->id)
            ->when($user->plan_id, fn ($query) => $query->where('plan_id', $user->plan_id))
            ->when($startedAt, fn ($query, $periodStart) => $query->where('created_at', '>=', $periodStart));

        return [
            'limit' => $unlimited ? null : max(0, $limit),
            'used' => $used,
            'remaining' => $totalRemaining,
            'unlimited' => $unlimited,
            'started_at' => $startedAt,
            'expires_at' => $user->plan_expires_at,
            'plan_limit' => $unlimited ? null : max(0, $limit),
            'plan_used' => $unlimited ? $used : $planUsed,
            'plan_remaining' => $planRemaining,
            'topup_remaining' => $topupRemaining,
            'total_remaining' => $totalRemaining,
            'low_balance' => ! $unlimited && $totalRemaining !== null && $totalRemaining <= $this->settings->lowBalanceThreshold(),
            'charges_count' => (int) (clone $chargesBase)->count(),
            'last_consumed_at' => (clone $chargesBase)->latest('id')->value('created_at'),
        ];
    }

    /**
     * Team members under an unlimited owner only draw from credits the owner allocates (top-ups).
     */
    public function summaryForWorkspaceMember(User $member): array
    {
        $owner = CreditBillingUser::resolve($member);

        if ($owner === null || (int) $owner->id === (int) $member->id) {
            return $this->summary($member);
        }

        $ownerSummary = $this->summary($owner);
        $topupRemaining = max(0, $this->topups->remaining($member));
        $used = $this->used($member);
        $allocatedTotal = $used + $topupRemaining;

        if (($ownerSummary['unlimited'] ?? false) || $allocatedTotal > 0) {
            return $this->memberAllocatedSummary($member, $ownerSummary, $used, $topupRemaining, $allocatedTotal);
        }

        $limit = max(0, (int) ($ownerSummary['limit'] ?? 0));

        return array_merge($ownerSummary, [
            'used' => $used,
            'unlimited' => false,
            'limit' => $limit,
            'plan_limit' => $limit,
            'plan_used' => $used,
            'remaining' => $ownerSummary['total_remaining'] ?? $ownerSummary['remaining'],
            'total_remaining' => $ownerSummary['total_remaining'] ?? $ownerSummary['remaining'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $ownerSummary
     * @return array<string, mixed>
     */
    protected function memberAllocatedSummary(
        User $member,
        array $ownerSummary,
        int $used,
        int $topupRemaining,
        int $allocatedTotal,
    ): array {
        $chargesBase = CreditUsageLog::query()
            ->charges()
            ->notRefunded()
            ->where('user_id', $member->id)
            ->when($member->plan_id, fn ($query) => $query->where('plan_id', $member->plan_id))
            ->when($this->startedAt($member), fn ($query, $periodStart) => $query->where('created_at', '>=', $periodStart));

        return [
            'limit' => max(0, $allocatedTotal),
            'used' => $used,
            'remaining' => $topupRemaining,
            'unlimited' => false,
            'started_at' => $ownerSummary['started_at'] ?? null,
            'expires_at' => $ownerSummary['expires_at'] ?? null,
            'plan_limit' => max(0, $allocatedTotal),
            'plan_used' => $used,
            'plan_remaining' => $topupRemaining,
            'topup_remaining' => $topupRemaining,
            'total_remaining' => $topupRemaining,
            'low_balance' => $topupRemaining <= $this->settings->lowBalanceThreshold(),
            'charges_count' => (int) (clone $chargesBase)->count(),
            'last_consumed_at' => (clone $chargesBase)->latest('id')->value('created_at'),
        ];
    }

    protected function effectiveSummary(?User $user): array
    {
        if ($user !== null && CreditBillingUser::isWorkspaceMember($user)) {
            return $this->summaryForWorkspaceMember($user);
        }

        return $this->summary($user);
    }

    /**
     * @return list<array{action_key: string, label: string, total: int}>
     */
    public function usageBreakdown(?User $user, int $limit = 8): array
    {
        if (! $user) {
            return [];
        }

        $startedAt = $this->startedAt($user);
        $registry = collect(credit_actions());

        return CreditUsageLog::query()
            ->ledgerEntries()
            ->where('user_id', $user->id)
            ->when($user->plan_id, fn ($query) => $query->where('plan_id', $user->plan_id))
            ->when($startedAt, fn ($query, $periodStart) => $query->where('created_at', '>=', $periodStart))
            ->selectRaw('action_key, SUM(amount) as total_amount')
            ->groupBy('action_key')
            ->orderByDesc('total_amount')
            ->limit(max(1, $limit))
            ->get()
            ->map(function ($row) use ($registry): array {
                $key = (string) $row->action_key;

                return [
                    'action_key' => $key,
                    'label' => (string) ($registry->get($key)['label'] ?? str($key)->headline()),
                    'total' => max(0, (int) $row->total_amount),
                ];
            })
            ->values()
            ->all();
    }

    public function planLimit(?User $user, int $default = -1): int
    {
        if (! $user) {
            return $default;
        }

        $value = $user->planLimit('credits_usage_limit', $default);

        return is_numeric($value) ? (int) round((float) $value) : $default;
    }

    public function used(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return max(0, (int) CreditUsageLog::query()
            ->ledgerEntries()
            ->where('user_id', $user->id)
            ->when($user->plan_id, fn ($query) => $query->where('plan_id', $user->plan_id))
            ->when($this->startedAt($user), fn ($query, $startedAt) => $query->where('created_at', '>=', $startedAt))
            ->sum('amount'));
    }

    public function canConsume(?User $user, string $actionKey, int $quantity = 1, ?int $unitCost = null): bool
    {
        $quantity = max(1, $quantity);
        $summary = $this->effectiveSummary($user);

        if ($summary['unlimited']) {
            return true;
        }

        $cost = ($unitCost ?? $this->costFor($user, $actionKey)) * $quantity;

        if ($this->settings->negativeBalanceAllowed() || ! $this->settings->actionBlockOnEmpty()) {
            return true;
        }

        return (int) ($summary['remaining'] ?? 0) >= $cost;
    }

    public function ensureCanConsume(?User $user, string $actionKey, int $quantity = 1, ?int $unitCost = null): void
    {
        if (! $this->canConsume($user, $actionKey, $quantity, $unitCost)) {
            throw new InsufficientCreditsException($this->settings->actionEmptyMessage());
        }
    }

    public function costFor(?User $user, string $actionKey, ?int $default = null): int
    {
        $definition = credit_action_registry()->get($actionKey);
        $planKey = $definition['plan_key'] ?? credit_action_registry()->planKeyFor($actionKey);
        $fallback = $default ?? (int) ($definition['default_cost'] ?? 0);

        if (! $user) {
            return max(0, $fallback);
        }

        $value = $user->planLimit($planKey, $fallback);

        return max(0, is_numeric($value) ? (int) round((float) $value) : $fallback);
    }

    public function findChargeByIdempotency(?User $user, string $idempotencyKey): ?CreditUsageLog
    {
        if (! $user || trim($idempotencyKey) === '') {
            return null;
        }

        return CreditUsageLog::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->charges()
            ->first();
    }

    public function consume(?User $user, string $actionKey, array $attributes = []): CreditUsageLog
    {
        $quantity = max(1, (int) ($attributes['quantity'] ?? 1));
        $unitCost = max(0, (int) ($attributes['unit_cost'] ?? $this->costFor($user, $actionKey)));
        $amount = max(0, (int) ($attributes['amount'] ?? ($unitCost * $quantity)));
        $idempotencyKey = trim((string) ($attributes['idempotency_key'] ?? ''));

        if ($user && $idempotencyKey !== '') {
            $existing = $this->findChargeByIdempotency($user, $idempotencyKey);
            if ($existing !== null) {
                return $existing;
            }
        }

        $summary = $this->effectiveSummary($user);

        if (
            ! $summary['unlimited']
            && $this->settings->actionBlockOnEmpty()
            && ! $this->settings->negativeBalanceAllowed()
            && $amount > (int) ($summary['remaining'] ?? 0)
        ) {
            throw new InsufficientCreditsException($this->settings->actionEmptyMessage());
        }

        $before = $summary['unlimited'] ? null : (int) ($summary['remaining'] ?? 0);
        $after = $summary['unlimited'] ? null : ((int) ($summary['remaining'] ?? 0) - $amount);

        $topupAllocations = [];

        if (! $summary['unlimited'] && $user && $amount > 0) {
            $topupRemaining = (int) ($summary['topup_remaining'] ?? 0);
            $planRemaining = (int) ($summary['plan_remaining'] ?? 0);
            $topupSpend = $this->settings->spendPriority() === 'topup_first'
                ? min($amount, $topupRemaining)
                : min(max(0, $amount - $planRemaining), $topupRemaining);

            if ($topupSpend > 0) {
                $topupAllocations = $this->topups->consume($user, $topupSpend, [
                    'action_key' => $actionKey,
                    'feature' => $attributes['feature'] ?? null,
                    'quantity' => $attributes['quantity'] ?? 1,
                    'metadata' => $attributes['metadata'] ?? [],
                ]);
            }
        }

        $metadata = array_merge(
            is_array($attributes['metadata'] ?? null) ? $attributes['metadata'] : [],
            $topupAllocations !== [] ? ['topup_allocations' => $topupAllocations] : [],
        );

        $actorId = (int) (auth()->id() ?? 0);
        if ($actorId > 0 && $user && $actorId !== (int) $user->id && ! array_key_exists('actor_user_id', $metadata)) {
            $metadata['actor_user_id'] = $actorId;
        }

        return CreditUsageLog::query()->create([
            'user_id' => $user?->id,
            'plan_id' => $user?->plan_id,
            'action_key' => $actionKey,
            'entry_type' => CreditUsageLog::ENTRY_CHARGE,
            'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
            'feature' => $attributes['feature'] ?? null,
            'amount' => $amount,
            'unit_cost' => $unitCost,
            'quantity' => $quantity,
            'credits_before' => $before,
            'credits_after' => $summary['unlimited'] ? null : max(0, $after),
            'is_unlimited' => (bool) $summary['unlimited'],
            'metadata' => $metadata,
            'ai_provider' => $attributes['ai_provider'] ?? null,
            'ai_model' => $attributes['ai_model'] ?? null,
            'input_tokens' => $attributes['input_tokens'] ?? null,
            'output_tokens' => $attributes['output_tokens'] ?? null,
            'estimated_usd_cost' => $attributes['estimated_usd_cost'] ?? null,
        ]);
    }

    public function refund(CreditUsageLog $charge, string $reason = ''): CreditUsageLog
    {
        if (! $charge->isCharge()) {
            throw new InvalidArgumentException('Only charge rows can be refunded.');
        }

        if ($charge->isRefunded()) {
            return $charge->refunds()->first();
        }

        $user = $charge->user;
        if (! $user) {
            throw new RuntimeException('Charge has no user.');
        }

        return DB::transaction(function () use ($charge, $reason, $user): CreditUsageLog {
            $allocations = (array) data_get($charge->metadata, 'topup_allocations', []);
            if ($allocations !== []) {
                $this->topups->restoreAllocations($user, $allocations, [
                    'action_key' => $charge->action_key,
                    'refund_for' => $charge->id,
                ]);
            }

            $summary = $this->effectiveSummary($user);
            $before = $summary['unlimited'] ? null : (int) ($summary['remaining'] ?? 0);
            $refundAmount = -1 * abs((int) $charge->amount);
            $after = $summary['unlimited'] ? null : $before + abs((int) $charge->amount);

            return CreditUsageLog::query()->create([
                'user_id' => $charge->user_id,
                'plan_id' => $charge->plan_id,
                'action_key' => $charge->action_key,
                'entry_type' => CreditUsageLog::ENTRY_REFUND,
                'related_usage_log_id' => $charge->id,
                'feature' => $charge->feature,
                'amount' => $refundAmount,
                'unit_cost' => $charge->unit_cost,
                'quantity' => $charge->quantity,
                'credits_before' => $before,
                'credits_after' => $summary['unlimited'] ? null : $after,
                'is_unlimited' => (bool) $summary['unlimited'],
                'metadata' => array_filter([
                    'reason' => $reason !== '' ? $reason : null,
                ]),
            ]);
        });
    }

    protected function planUsed(User $user, ?int $used = null): int
    {
        $used ??= $this->used($user);

        if ($this->settings->spendPriority() === 'topup_first') {
            return max(0, $used - $this->topups->totalConsumed($user));
        }

        return min($this->planLimit($user), $used);
    }

    protected function startedAt(User $user): ?CarbonInterface
    {
        return $user->plan_started_at ?: $user->created_at;
    }
}