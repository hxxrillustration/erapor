<?php

namespace App\Support;

use Carbon\Carbon;

class Tanggal
{
    protected static array $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public static function format($date, bool $withDay = false): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return ($withDay ? $carbon->translatedFormat('j') : '')
            .($withDay ? ' ' : '')
            .self::$bulan[(int) $carbon->format('n')].' '.$carbon->format('Y');
    }
}
