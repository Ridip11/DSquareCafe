<?php
/** NEW IN 2026 RESTORATION. Prices are handled in integer cents to avoid float rounding. */
declare(strict_types=1);

namespace DSquare;

final class Money
{
    /** "9.55" (DECIMAL from MySQL) -> 955 */
    public static function toCents(string|int|float $amount): int
    {
        $s = is_string($amount) ? trim($amount) : number_format((float) $amount, 2, '.', '');
        if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $s, $m)) {
            throw new \InvalidArgumentException('Invalid money amount: ' . $s);
        }
        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /** 955 -> "9.55" (for DECIMAL columns) */
    public static function toDecimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /** 955 -> "$ 9.55" (the original pages printed "&dollar; 9.55") */
    public static function format(int $cents): string
    {
        return '$ ' . number_format($cents / 100, 2);
    }
}
