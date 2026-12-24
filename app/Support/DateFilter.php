<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * ERP list Month / From / To filters. Each list filters on its own document's date
 * (MOFA date, visa issued date, EC date, …), never on the day the row was typed in.
 * A row without that date is left out once a filter is chosen.
 */
class DateFilter
{
    public static function apply(Builder $query, ?string $from, ?string $to, string $column): Builder
    {
        return $query
            ->when(self::valid($from), fn ($q) => $q->whereDate($column, '>=', $from))
            ->when(self::valid($to), fn ($q) => $q->whereDate($column, '<=', $to));
    }

    /** The ?month / ?from / ?to of this request; a chosen month wins over the two dates. */
    public static function range(): array
    {
        $month = (string) request()->query('month', '');
        if ($bounds = MonthRange::bounds($month)) {
            return ['month' => $month, 'from' => $bounds[0], 'to' => $bounds[1]];
        }
        $date = fn (string $key) => self::valid((string) request()->query($key, '')) ? (string) request()->query($key) : '';

        return ['month' => '', 'from' => $date('from'), 'to' => $date('to')];
    }

    private static function valid(?string $day): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $day, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
