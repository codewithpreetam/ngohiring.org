<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Approximate exchange rates, only to compare and filter salaries in one currency and to show an
 * "≈" figure next to a salary in another currency. Never used to charge anyone. The rupee rate can be
 * changed in Settings → Payments & alerts (fx_inr_per_usd).
 */
final class Fx
{
    /** US dollars per one unit of each currency (December 2026, rounded). */
    private const USD_PER = [
        'USD' => 1.0, 'INR' => 0.0117, 'EUR' => 1.08, 'GBP' => 1.27, 'CHF' => 1.13, 'CAD' => 0.73, 'AUD' => 0.65, 'NZD' => 0.6,
        'SGD' => 0.74, 'AED' => 0.272, 'KES' => 0.0077, 'NGN' => 0.00065, 'ZAR' => 0.055, 'UGX' => 0.00027, 'TZS' => 0.00038,
        'RWF' => 0.00072, 'ETB' => 0.0075, 'GHS' => 0.065, 'NPR' => 0.0073, 'BDT' => 0.0083, 'PKR' => 0.0036, 'LKR' => 0.0033,
        'PHP' => 0.017, 'IDR' => 0.000062, 'THB' => 0.029, 'MWK' => 0.00058, 'ZMW' => 0.037, 'XOF' => 0.0016, 'MZN' => 0.0157, 'SEK' => 0.095, 'NOK' => 0.093, 'DKK' => 0.145,
    ];

    public static function usdPer(string $cur): ?float
    {
        $cur = strtoupper($cur);
        if ($cur === 'INR') {
            $r = (float) setting('fx_inr_per_usd', '85.5');
            return $r > 10 ? 1 / $r : self::USD_PER['INR'];
        }
        return self::USD_PER[$cur] ?? null;
    }

    /** Convert, or null when a rate is unknown. */
    public static function convert(float $amount, string $from, string $to): ?float
    {
        $a = self::usdPer($from);
        $b = self::usdPer($to);
        return $a === null || $b === null ? null : $amount * $a / $b;
    }

    /** SQL for a job's yearly salary (upper end) in US dollars; NULL when not stated or the currency is unknown. */
    public static function sqlAnnualUsd(string $t = 'j'): string
    {
        $cases = '';
        foreach (array_keys(self::USD_PER) as $c) {
            $cases .= " WHEN '{$c}' THEN " . sprintf('%.8F', self::usdPer($c));
        }
        return "(CASE {$t}.salary_unit WHEN 'MONTH' THEN COALESCE({$t}.salary_max, {$t}.salary_min) * 12 WHEN 'WEEK' THEN COALESCE({$t}.salary_max, {$t}.salary_min) * 52"
            . " WHEN 'DAY' THEN COALESCE({$t}.salary_max, {$t}.salary_min) * 230 WHEN 'HOUR' THEN COALESCE({$t}.salary_max, {$t}.salary_min) * 1840 ELSE COALESCE({$t}.salary_max, {$t}.salary_min) END)"
            . " * (CASE COALESCE({$t}.salary_currency, 'INR'){$cases} ELSE NULL END)";
    }
}
