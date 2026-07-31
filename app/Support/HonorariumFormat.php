<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Mise en forme commune aux etats d'honoraires (point 8 du CDC).
 */
class HonorariumFormat
{
    private const MONTHS = [
        1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
        'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre',
    ];

    private const MONTHS_SHORT = [
        1 => 'Janv', 'Févr', 'Mars', 'Avril', 'Mai', 'Juin',
        'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc',
    ];

    /** Duree en minutes vers "24h28min", "1h55min", "45min" ou "0". */
    public static function duration(?int $minutes): string
    {
        $minutes = (int) $minutes;

        if ($minutes <= 0) {
            return '0';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return $rest . 'min';
        }

        return $hours . 'h' . ($rest > 0 ? str_pad((string) $rest, 2, '0', STR_PAD_LEFT) . 'min' : '');
    }

    /** Montant en F CFA, separateur d'espace, sans decimale. */
    public static function money($amount): string
    {
        return number_format((float) $amount, 0, ',', ' ');
    }

    /** "01 Juin à 08h00", format des fiches du CDC. */
    public static function moment($value): string
    {
        if (!$value) {
            return '—';
        }

        $date = $value instanceof Carbon ? $value : Carbon::parse($value);

        return $date->format('d') . ' ' . (self::MONTHS_SHORT[$date->month] ?? '')
            . ' à ' . $date->format('H') . 'h' . $date->format('i');
    }

    /** "Juin 2026". */
    public static function period(int $year, int $month): string
    {
        return (self::MONTHS[$month] ?? $month) . ' ' . $year;
    }

    /** "01 au 30 Juin 2026". */
    public static function periodRange(int $year, int $month): string
    {
        $start = Carbon::create($year, $month, 1);

        return '01 au ' . $start->copy()->endOfMonth()->format('d') . ' '
            . (self::MONTHS[$month] ?? $month) . ' ' . $year;
    }
}
