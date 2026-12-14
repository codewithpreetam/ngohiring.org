<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Prices in three tiers, so a job seeker pays a fair amount for where they live:
 *  IN  — India, in rupees.
 *  LOW — low and lower-middle income countries (World Bank groups), in US dollars at a reduced price.
 *  STD — everywhere else and "Worldwide", in US dollars.
 * Every amount and the reduced-price country list can be changed in Settings → Payments & alerts.
 */
final class Pricing
{
    public const ITEMS = [
        // item => [India setting, India default, standard US$ setting, default, reduced US$ setting, default]
        'alerts_weekly' => ['alerts_price_weekly', 49, 'alerts_price_weekly_usd', 3, 'alerts_price_weekly_usd_low', 1.5],
        'alerts_monthly' => ['alerts_price_monthly', 149, 'alerts_price_monthly_usd', 9, 'alerts_price_monthly_usd_low', 5],
        'spotlight' => ['spotlight_price', 499, 'spotlight_price_usd', 15, 'spotlight_price_usd_low', 8],
    ];

    /** World Bank low income and lower-middle income economies (FY2026), India excluded (it has its own rupee prices). */
    public const LOW_DEFAULT = 'AF,AO,BD,BF,BI,BJ,BO,BT,CD,CF,CG,CI,CM,CV,DJ,EG,ER,ET,FM,GH,GM,GN,GW,HN,HT,IR,JO,KE,KG,KH,KI,KM,KP,LA,LB,LK,LR,LS,MA,MG,ML,MM,MR,MW,MZ,NE,NG,NI,NP,PG,PH,PK,RW,SB,SD,SL,SN,SO,SS,ST,SY,SZ,TD,TG,TJ,TL,TN,TZ,UG,UZ,VN,VU,WS,YE,ZM,ZW';

    /** @return string[] */
    public static function lowCountries(): array
    {
        $raw = strtoupper((string) setting('reduced_price_countries', self::LOW_DEFAULT));
        return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw) ?: []), static fn ($c) => preg_match('/^[A-Z]{2}$/', $c) && $c !== 'IN'));
    }

    /** Tier for a country (default: the visitor's). */
    public static function tier(?string $cc = null): string
    {
        $cc ??= Region::country();
        if ($cc === 'IN') {
            return 'IN';
        }
        return in_array($cc, self::lowCountries(), true) ? 'LOW' : 'STD';
    }

    public static function currency(?string $tier = null): string
    {
        return ($tier ?? self::tier()) === 'IN' ? 'INR' : 'USD';
    }

    /**
     * Accepts a tier (IN, LOW, STD) or, for older callers, a currency: INR means India; USD means the visitor's own
     * dollar tier (reduced or standard), or standard when the visitor is in India.
     */
    public static function resolve(?string $tierOrCurrency): string
    {
        return match ($tierOrCurrency) {
            null => self::tier(),
            'IN', 'LOW', 'STD' => $tierOrCurrency,
            'INR' => 'IN',
            default => self::tier() === 'IN' ? 'STD' : self::tier(),
        };
    }

    public static function amount(string $item, ?string $tierOrCurrency = null): float
    {
        $d = self::ITEMS[$item] ?? null;
        if (!$d) {
            return 0.0;
        }
        return match (self::resolve($tierOrCurrency)) {
            'IN' => (float) setting($d[0], (string) $d[1]),
            'LOW' => (float) setting($d[4], (string) $d[5]),
            default => (float) setting($d[2], (string) $d[3]),
        };
    }

    public static function text(string $item, ?string $tierOrCurrency = null): string
    {
        $t = self::resolve($tierOrCurrency);
        return money(self::amount($item, $t), self::currency($t));
    }

    /** Monthly pass saving against buying weekly passes for 30 days, in whole percent; 0 when the monthly pass is not cheaper. */
    public static function monthlySaving(?string $tierOrCurrency = null): int
    {
        $t = self::resolve($tierOrCurrency);
        $weekly = self::amount('alerts_weekly', $t);
        $monthly = self::amount('alerts_monthly', $t);
        if ($weekly <= 0 || $monthly <= 0) {
            return 0;
        }
        $pct = (int) floor((1 - $monthly / ($weekly * 30 / 7)) * 100);
        return $pct >= 5 ? $pct : 0;
    }

    /** Local currency of a country, for the "≈ £2.36" hint next to a dollar price. */
    private const LOCAL = [
        'GB' => 'GBP', 'IE' => 'EUR', 'DE' => 'EUR', 'FR' => 'EUR', 'NL' => 'EUR', 'BE' => 'EUR', 'IT' => 'EUR', 'ES' => 'EUR', 'PT' => 'EUR', 'AT' => 'EUR',
        'FI' => 'EUR', 'LU' => 'EUR', 'GR' => 'EUR', 'CH' => 'CHF', 'SE' => 'SEK', 'NO' => 'NOK', 'DK' => 'DKK', 'CA' => 'CAD', 'AU' => 'AUD', 'NZ' => 'NZD',
        'SG' => 'SGD', 'AE' => 'AED', 'KE' => 'KES', 'NG' => 'NGN', 'ZA' => 'ZAR', 'UG' => 'UGX', 'TZ' => 'TZS', 'RW' => 'RWF', 'ET' => 'ETB', 'GH' => 'GHS',
        'NP' => 'NPR', 'BD' => 'BDT', 'PK' => 'PKR', 'LK' => 'LKR', 'PH' => 'PHP', 'ID' => 'IDR', 'TH' => 'THB', 'MW' => 'MWK', 'ZM' => 'ZMW', 'MZ' => 'MZN',
        'SN' => 'XOF', 'CI' => 'XOF', 'ML' => 'XOF', 'BF' => 'XOF', 'NE' => 'XOF', 'BJ' => 'XOF', 'TG' => 'XOF',
    ];
    private const SYMBOL = ['GBP' => '£', 'EUR' => '€'];

    /** "≈ £2.36" for a dollar amount in the visitor's local currency, or '' (India, US, Worldwide, unknown). */
    public static function localHint(float $usd, ?string $cc = null): string
    {
        $cc ??= Region::country();
        $cur = self::LOCAL[$cc] ?? null;
        if ($cur === null || $usd <= 0) {
            return '';
        }
        $v = Fx::convert($usd, 'USD', $cur);
        if ($v === null) {
            return '';
        }
        $txt = $v >= 100 ? number_format(round($v, $v >= 1000 ? -1 : 0)) : number_format($v, 2);
        return '≈ ' . (isset(self::SYMBOL[$cur]) ? self::SYMBOL[$cur] . $txt : $cur . ' ' . $txt);
    }

    /** Hint for an item at the visitor's tier ('' in India). */
    public static function hint(string $item): string
    {
        return self::tier() === 'IN' ? '' : self::localHint(self::amount($item));
    }
}
