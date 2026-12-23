<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * ERP list date filters work on the day the row was entered (created_at), counted as a
 * Bangladesh day. Timestamps are stored in UTC, so each day is converted before comparing.
 */
class EntryDate
{
    public const TIMEZONE = 'Asia/Dhaka';

    public static function apply(Builder $query, ?string $from, ?string $to): Builder
    {
        $column = $query->getModel()->qualifyColumn('created_at');

        return $query
            ->when(self::start($from), fn ($q, $day) => $q->where($column, '>=', $day->utc()))
            ->when(self::start($to), fn ($q, $day) => $q->where($column, '<', $day->addDay()->utc()));
    }

    /** The ?month / ?from / ?to of this request; a chosen month wins over the two dates. */
    public static function range(): array
    {
        $month = (string) request()->query('month', '');
        if ($bounds = MonthRange::bounds($month)) {
            return ['month' => $month, 'from' => $bounds[0], 'to' => $bounds[1]];
        }
        $date = fn (string $key) => self::start((string) request()->query($key, '')) ? (string) request()->query($key) : '';

        return ['month' => '', 'from' => $date('from'), 'to' => $date('to')];
    }

    /** Midnight in Bangladesh for a valid Y-m-d value, otherwise null. */
    private static function start(?string $day): ?CarbonImmutable
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $day, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $day, self::TIMEZONE);
    }
}
