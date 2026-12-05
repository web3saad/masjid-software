<?php

namespace App\Core\Support;

use App\Core\Settings\Settings;
use Carbon\CarbonImmutable;

/**
 * Named reporting periods used by dashboard and report filters.
 */
final class Period
{
    public const OPTIONS = ['this_month', 'last_month', 'this_financial_year', 'last_12_months', 'custom'];

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function range(string $period, ?string $from = null, ?string $to = null, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();

        return match ($period) {
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            'this_financial_year' => self::financialYear($today),
            'last_12_months' => [$today->subMonthsNoOverflow(11)->startOfMonth(), $today->endOfMonth()],
            'custom' => self::custom($from, $to) ?? [$today->startOfMonth(), $today->endOfMonth()],
            default => [$today->startOfMonth(), $today->endOfMonth()],
        };
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function financialYear(CarbonImmutable $date): array
    {
        $startMonth = (int) app(Settings::class)->get('accounts.fy_start_month', 4);
        $start = $date->month >= $startMonth
            ? $date->setDate($date->year, $startMonth, 1)
            : $date->setDate($date->year - 1, $startMonth, 1);

        return [$start->startOfDay(), $start->addYear()->subDay()->endOfDay()];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private static function custom(?string $from, ?string $to): ?array
    {
        try {
            $start = CarbonImmutable::createFromFormat('!Y-m-d', (string) $from);
            $end = CarbonImmutable::createFromFormat('!Y-m-d', (string) $to);
        } catch (\Throwable) {
            return null;
        }

        if (! $start || ! $end || $start->gt($end) || $start->diffInYears($end) > 5) {
            return null;
        }

        return [$start->startOfDay(), $end->endOfDay()];
    }
}
