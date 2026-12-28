<?php

namespace Modules\AppCredits\Support;

final class CreditQuotaMeter
{
    public const COLOR_GREEN = '#34d399';

    public const COLOR_YELLOW = '#facc15';

    public const COLOR_ORANGE = '#fb923c';

    public const COLOR_RED = '#f87171';

    /**
     * @param  array{limit?: mixed, used?: mixed, remaining?: mixed, unlimited?: bool}  $summary
     * @return array{
     *     total: int,
     *     remaining: int,
     *     remaining_percent: int,
     *     bar_width_percent: int,
     *     color: string,
     *     unlimited: bool,
     *     show_meter: bool,
     * }
     */
    public static function fromSummary(array $summary): array
    {
        $unlimited = (bool) ($summary['unlimited'] ?? false);
        if ($unlimited) {
            return [
                'total' => 0,
                'remaining' => 0,
                'remaining_percent' => 100,
                'bar_width_percent' => 100,
                'color' => self::COLOR_GREEN,
                'unlimited' => true,
                'show_meter' => false,
            ];
        }

        $used = max(0, (int) ($summary['used'] ?? 0));
        $remainingRaw = $summary['remaining'] ?? null;
        $remaining = $remainingRaw !== null ? max(0, (int) $remainingRaw) : null;

        $limit = is_numeric($summary['limit'] ?? null) ? max(0, (int) $summary['limit']) : 0;
        $total = max($limit, $used + ($remaining ?? 0));

        if ($remaining === null) {
            $remaining = $total > 0 ? max(0, $total - $used) : 0;
        }

        $remainingPercent = $total > 0 ? (int) round(($remaining / $total) * 100) : 0;
        $remainingPercent = min(100, max(0, $remainingPercent));

        return [
            'total' => $total,
            'remaining' => $remaining,
            'remaining_percent' => $remainingPercent,
            'bar_width_percent' => $remainingPercent,
            'color' => self::colorForRemainingPercent($remainingPercent),
            'unlimited' => false,
            'show_meter' => $total > 0,
        ];
    }

    public static function colorForRemainingPercent(int|float $percent): string
    {
        $value = (float) $percent;

        if ($value < 10) {
            return self::COLOR_RED;
        }

        if ($value <= 25) {
            return self::COLOR_ORANGE;
        }

        if ($value <= 50) {
            return self::COLOR_YELLOW;
        }

        return self::COLOR_GREEN;
    }
}