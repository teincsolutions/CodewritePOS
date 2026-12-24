<?php

namespace App\Libraries;

use DateTimeImmutable;

/**
 * Resolves report/dashboard period presets into concrete date ranges
 * plus the equivalent previous period for trend comparisons.
 */
class ReportPeriod
{
    public const PRESETS = [
        'today'      => 'Today',
        'yesterday'  => 'Yesterday',
        '7d'         => 'Last 7 Days',
        '30d'        => 'Last 30 Days',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'this_year'  => 'This Year',
        'custom'     => 'Custom Range',
    ];

    /**
     * @return array{period:string,label:string,from:string,to:string,prev_from:string,prev_to:string,from_display:string,to_display:string}
     */
    public static function resolve(?string $period, ?string $from = null, ?string $to = null, string $default = 'this_month'): array
    {
        $period = ($period !== null && isset(self::PRESETS[$period])) ? $period : $default;
        $today  = new DateTimeImmutable('today');

        switch ($period) {
            case 'today':
                $start     = $today;
                $end       = $today;
                $prevStart = $today->modify('-1 day');
                $prevEnd   = $prevStart;
                break;

            case 'yesterday':
                $start     = $today->modify('-1 day');
                $end       = $start;
                $prevStart = $start->modify('-1 day');
                $prevEnd   = $prevStart;
                break;

            case '7d':
                $start     = $today->modify('-6 days');
                $end       = $today;
                $prevEnd   = $start->modify('-1 day');
                $prevStart = $prevEnd->modify('-6 days');
                break;

            case '30d':
                $start     = $today->modify('-29 days');
                $end       = $today;
                $prevEnd   = $start->modify('-1 day');
                $prevStart = $prevEnd->modify('-29 days');
                break;

            case 'last_month':
                $start     = $today->modify('first day of last month');
                $end       = $today->modify('last day of last month');
                $prevStart = $start->modify('-1 month')->modify('first day of this month');
                $prevEnd   = $prevStart->modify('last day of this month');
                break;

            case 'this_year':
                $start     = new DateTimeImmutable($today->format('Y') . '-01-01');
                $end       = $today;
                $prevStart = new DateTimeImmutable(($today->format('Y') - 1) . '-01-01');
                $prevEnd   = new DateTimeImmutable(($today->format('Y') - 1) . '-12-31');
                break;

            case 'custom':
                $start = self::parse($from, $today->modify('first day of this month'));
                $end   = self::parse($to, $today);

                if ($start > $end) {
                    [$start, $end] = [$end, $start];
                }

                $days      = (int) $start->diff($end)->days + 1;
                $prevEnd   = $start->modify('-1 day');
                $prevStart = $prevEnd->modify('-' . ($days - 1) . ' days');
                break;

            case 'this_month':
            default:
                $period    = 'this_month';
                $start     = $today->modify('first day of this month');
                $end       = $today;
                $prevStart = $today->modify('first day of last month');
                $prevEnd   = $today->modify('last day of last month');
                break;
        }

        return [
            'period'       => $period,
            'label'        => self::PRESETS[$period] ?? 'Custom Range',
            'from'         => $start->format('Y-m-d'),
            'to'           => $end->format('Y-m-d'),
            'prev_from'    => $prevStart->format('Y-m-d'),
            'prev_to'      => $prevEnd->format('Y-m-d'),
            'from_display' => $start->format('d-m-Y'),
            'to_display'   => $end->format('d-m-Y'),
        ];
    }

    public static function parse(?string $value, DateTimeImmutable $fallback): DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return $fallback;
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return $fallback;
        }

        return new DateTimeImmutable(date('Y-m-d', $timestamp));
    }

    /**
     * Percentage change between two values. Returns null when there is no
     * meaningful percentage (e.g. previous value was zero but current is not).
     */
    public static function change(?float $current, ?float $previous): ?float
    {
        $current  = (float) $current;
        $previous = (float) $previous;

        if (abs($previous) < 0.0000001) {
            return abs($current) < 0.0000001 ? 0.0 : null;
        }

        return (($current - $previous) / abs($previous)) * 100;
    }
}
