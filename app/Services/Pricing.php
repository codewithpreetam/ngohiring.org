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
        'SN' => 'XOF', 'CI' => 'XOF', 'ML' => 'XOF', 'BF' => 'XOF', 'NE' => 'XOF', 'BJ' => 'XOF', 'TG' => 'XOF', 'GW' => 'XOF',
        'CM' => 'XAF', 'TD' => 'XAF', 'CF' => 'XAF', 'CG' => 'XAF', 'GA' => 'XAF', 'GQ' => 'XAF', 'CD' => 'CDF', 'SL' => 'SLE', 'LR' => 'LRD', 'SD' => 'SDG', 'SO' => 'SOS',
        'AF' => 'AFN', 'SK' => 'EUR', 'SI' => 'EUR', 'EE' => 'EUR', 'LV' => 'EUR', 'LT' => 'EUR', 'CY' => 'EUR', 'MT' => 'EUR', 'HR' => 'EUR',
        'JP' => 'JPY', 'CN' => 'CNY', 'HK' => 'HKD', 'TW' => 'TWD', 'KR' => 'KRW', 'MY' => 'MYR', 'VN' => 'VND', 'MM' => 'MMK', 'KH' => 'KHR',
        'BR' => 'BRL', 'MX' => 'MXN', 'CO' => 'COP', 'AR' => 'ARS', 'CL' => 'CLP', 'PE' => 'PEN', 'EG' => 'EGP', 'MA' => 'MAD', 'TN' => 'TND',
        'TR' => 'TRY', 'SA' => 'SAR', 'QA' => 'QAR', 'KW' => 'KWD', 'OM' => 'OMR', 'BH' => 'BHD', 'JO' => 'JOD', 'IL' => 'ILS', 'PL' => 'PLN', 'CZ' => 'CZK',
        'HU' => 'HUF', 'RO' => 'RON', 'BT' => 'BTN', 'MV' => 'MVR', 'MG' => 'MGA', 'BI' => 'BIF', 'UA' => 'UAH', 'BA' => 'BAM', 'RS' => 'RSD', 'MD' => 'MDL',
        'GE' => 'GEL', 'AM' => 'AMD', 'KZ' => 'KZT', 'UZ' => 'UZS', 'KG' => 'KGS', 'TJ' => 'TJS', 'LB' => 'LBP', 'IQ' => 'IQD', 'YE' => 'YER', 'PS' => 'ILS',
        'GT' => 'GTQ', 'HT' => 'HTG', 'HN' => 'HNL', 'BO' => 'BOB', 'LA' => 'LAK', 'FJ' => 'FJD', 'PG' => 'PGK', 'MN' => 'MNT', 'BG' => 'BGN', 'IS' => 'ISK',
        'NA' => 'NAD', 'BW' => 'BWP', 'AO' => 'AOA', 'GM' => 'GMD', 'GN' => 'GNF', 'MR' => 'MRU', 'DJ' => 'DJF', 'ER' => 'ERN', 'LS' => 'LSL', 'SZ' => 'SZL',
        'UY' => 'UYU', 'PY' => 'PYG', 'DO' => 'DOP', 'NI' => 'NIO', 'CR' => 'CRC', 'JM' => 'JMD', 'AL' => 'ALL', 'MK' => 'MKD', 'AZ' => 'AZN', 'SB' => 'SBD', 'WS' => 'WST', 'VU' => 'VUV',
    ];
    private const SYMBOL = ['GBP' => '£', 'EUR' => '€', 'JPY' => '¥', 'CNY' => 'CN¥', 'KRW' => '₩', 'ILS' => '₪', 'PHP' => '₱', 'NGN' => '₦', 'VND' => '₫', 'TRY' => '₺',
        'CAD' => 'CA$', 'AUD' => 'A$', 'NZD' => 'NZ$', 'SGD' => 'S$', 'HKD' => 'HK$', 'BRL' => 'R$', 'MXN' => 'MX$', 'ZAR' => 'R ', 'CHF' => 'CHF ',
        'USD' => '$', 'INR' => '₹', 'BDT' => '৳', 'THB' => '฿', 'UAH' => '₴', 'KZT' => '₸', 'MNT' => '₮', 'LAK' => '₭', 'GEL' => '₾', 'KHR' => '៛',
        'KES' => 'KSh ', 'NPR' => 'Rs ', 'PKR' => 'Rs ', 'LKR' => 'Rs ', 'IDR' => 'Rp ', 'MYR' => 'RM ', 'GHS' => 'GH₵', 'UGX' => 'USh ', 'TZS' => 'TSh '];

    /** The official currency of a country (ISO code), or null where prices stay in US dollars (US, Worldwide, dollarised countries). */
    public static function localCurrency(?string $cc = null): ?string
    {
        $cc ??= Region::country();
        if ($cc === 'IN') {
            return 'INR';
        }
        $cur = self::LOCAL[$cc] ?? null;
        return $cur !== null && Fx::usdPer($cur) !== null ? $cur : null;
    }

    /** "£", "€", "KSh", or the ISO code when a currency has no common symbol. */
    public static function symbol(string $cur): string
    {
        return trim(self::SYMBOL[strtoupper($cur)] ?? strtoupper($cur));
    }

    /** "£2.36" style amount in a given currency (symbol before, no space for one-character symbols). */
    public static function format(float $amount, string $cur): string
    {
        $cur = strtoupper($cur);
        $txt = $amount >= 100 ? number_format(round($amount)) : number_format($amount, floor($amount) == $amount ? 0 : 2);
        return isset(self::SYMBOL[$cur]) ? self::SYMBOL[$cur] . $txt : $cur . ' ' . $txt;
    }

    /** "≈ £2.36" for a dollar amount in the visitor's local currency, or '' (India, US, Worldwide, unknown). */
    public static function localHint(float $usd, ?string $cc = null): string
    {
        $cc ??= Region::country();
        $cur = self::LOCAL[$cc] ?? null;
        if ($cur === null || $usd <= 0) {
            return '';
        }
        $txt = self::localText($usd, $cc);
        return $txt === '' ? '' : '≈ ' . $txt;
    }

    /** "£2.36", "KES 387" for a dollar amount in the visitor's local currency, or '' when there is none. */
    public static function localText(float $usd, ?string $cc = null): string
    {
        $cc ??= Region::country();
        $cur = self::LOCAL[$cc] ?? null;
        $v = $cur === null || $usd <= 0 ? null : Fx::convert($usd, 'USD', $cur);
        if ($v === null) {
            return '';
        }
        // Rounded so it reads like a real local price: 2.36, 387, 1,290, 25,800.
        $txt = $v >= 100 ? number_format(round($v, $v >= 10000 ? -2 : ($v >= 1000 ? -1 : 0))) : number_format($v, 2);
        return isset(self::SYMBOL[$cur]) ? self::SYMBOL[$cur] . $txt : $cur . ' ' . $txt;
    }

    /**
     * Price to show for an item: [headline, note]. In India it is the rupee price. Where we know the visitor's
     * currency, the headline is the approximate local amount and the note says what is actually charged in US dollars.
     */
    public static function display(string $item): array
    {
        $charged = self::text($item);
        if (self::tier() === 'IN') {
            return [$charged, ''];
        }
        $local = self::localText(self::amount($item));
        return $local === '' ? [$charged, ''] : ['≈ ' . $local, 'You pay ' . $charged . ' (US dollars)'];
    }

    /** Hint for an item at the visitor's tier ('' in India). */
    public static function hint(string $item): string
    {
        return self::tier() === 'IN' ? '' : self::localHint(self::amount($item));
    }
}
