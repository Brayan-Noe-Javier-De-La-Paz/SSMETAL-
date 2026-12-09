<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Formato de datos para pantalla. Única fuente de verdad: las vistas NO usan number_format()
 * ni ->format() sueltos. Todo valor vacío o no numérico se muestra como EMPTY.
 */
final class Format
{
    public const EMPTY = '—';

    private const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    public static function number(float|int|string|null $value, int $decimals = 0): string
    {
        return is_numeric($value) ? number_format((float) $value, $decimals) : self::EMPTY;
    }

    public static function kg(float|int|string|null $value, int $decimals = 2): string
    {
        return is_numeric($value) ? self::number($value, $decimals).' kg' : self::EMPTY;
    }

    public static function pieces(int|string|null $value): string
    {
        if (! is_numeric($value)) {
            return self::EMPTY;
        }

        return self::number($value).((int) $value === 1 ? ' pza' : ' pzas');
    }

    public static function percent(float|int|string|null $value, int $decimals = 0): string
    {
        return is_numeric($value) ? self::number($value, $decimals).' %' : self::EMPTY;
    }

    public static function money(float|int|string|null $value, int $decimals = 2): string
    {
        return is_numeric($value) ? '$'.number_format((float) $value, $decimals) : self::EMPTY;
    }

    public static function date(DateTimeInterface|string|null $value): string
    {
        return self::toDate($value)?->format('d/m/Y') ?? self::EMPTY;
    }

    public static function dateTime(DateTimeInterface|string|null $value): string
    {
        return self::toDate($value)?->format('d/m/Y H:i') ?? self::EMPTY;
    }

    /** 45 → "45 min" · 120 → "2 h" · 150 → "2 h 30 min". */
    public static function minutes(int|float|string|null $value): string
    {
        if (! is_numeric($value) || (float) $value < 0) {
            return self::EMPTY;
        }

        $total = (int) round((float) $value);
        $hours = intdiv($total, 60);
        $rest = $total % 60;

        return match (true) {
            $hours === 0 => $rest.' min',
            $rest === 0 => $hours.' h',
            default => $hours.' h '.$rest.' min',
        };
    }

    /** Semana ISO como fechas: (2026, 5) → "26 ene – 01 feb 2026". Sin año o semana → EMPTY. */
    public static function isoWeek(?int $year, ?int $week): string
    {
        if (! $year || ! $week) {
            return self::EMPTY;
        }

        $start = Carbon::now()->setISODate($year, $week, 1)->startOfDay();
        $end = $start->copy()->addDays(6);
        $sameYear = $start->year === $end->year;

        return self::dayMonth($start, ! $sameYear).' – '.self::dayMonth($end, true);
    }

    private static function dayMonth(DateTimeInterface $date, bool $withYear): string
    {
        $text = $date->format('d').' '.self::MONTHS[(int) $date->format('n') - 1];

        return $withYear ? $text.' '.$date->format('Y') : $text;
    }

    private static function toDate(DateTimeInterface|string|null $value): ?DateTimeInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof DateTimeInterface ? $value : Carbon::parse($value);
    }
}
