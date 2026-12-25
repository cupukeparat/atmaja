<?php

namespace App\Http\Controllers\Finance;

/** Pilihan periode laporan: ytd | month | q1..q4 | year:YYYY */
class Period
{
    public static function resolve(string $p): array
    {
        $y = now()->year;
        if (str_starts_with($p, 'year:')) {
            $yy = (int) substr($p, 5);

            return ["{$yy}-01-01", "{$yy}-12-31", $p];
        }

        return match ($p) {
            'month' => [today()->startOfMonth()->toDateString(), today()->toDateString(), $p],
            'q1' => ["{$y}-01-01", "{$y}-03-31", $p],
            'q2' => ["{$y}-04-01", "{$y}-06-30", $p],
            'q3' => ["{$y}-07-01", "{$y}-09-30", $p],
            'q4' => ["{$y}-10-01", "{$y}-12-31", $p],
            default => ["{$y}-01-01", today()->toDateString(), 'ytd'],
        };
    }
}
