<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Nomor dokumen berurutan per bulan: TG-2612-0001 */
class Numbering
{
    public static function next(string $prefix, $date = null): string
    {
        $date = $date ? Carbon::parse($date) : now();
        $key = $prefix.'-'.$date->format('ym');

        return DB::transaction(function () use ($key) {
            $row = DB::table('sequences')->where('key', $key)->lockForUpdate()->first();
            if ($row) {
                $n = $row->last + 1;
                DB::table('sequences')->where('key', $key)->update(['last' => $n]);
            } else {
                $n = 1;
                DB::table('sequences')->insert(['key' => $key, 'last' => $n]);
            }

            return $key.'-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        });
    }
}
