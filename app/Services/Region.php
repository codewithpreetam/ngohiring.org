<?php
declare(strict_types=1);

namespace App\Services;

use App\Data\Geo;

/**
 * Visitor's country. The site is international (Asia first): the default is "Worldwide" in US dollars.
 * Chosen with the flag menu (cookie), else from a CDN country header (Cloudflare and similar), else Worldwide;
 * on a first visit the browser's time zone corrects it (public/assets/js/app.js). India sees rupees. Search
 * engine crawlers always get the Worldwide version, so the indexed page never depends on where a crawler runs.
 */
final class Region
{
    public const COOKIE = 'ngoh_cc';
    public const WORLD = 'XX';
    private const HEADERS = ['HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_GEO_COUNTRY', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY', 'GEOIP_COUNTRY_CODE', 'HTTP_X_APPENGINE_COUNTRY'];
    /** Shown first in the menu (common international audiences), after India and Worldwide. */
    private const POPULAR = ['BD', 'NP', 'LK', 'PK', 'AF', 'BT', 'MV', 'ID', 'PH', 'TH', 'VN', 'MM', 'KH', 'MY', 'SG', 'TL', 'JP', 'CN', 'AE', 'US', 'GB', 'CA', 'AU', 'KE', 'NG', 'ZA', 'UG', 'RW', 'ET', 'GH', 'DE', 'FR', 'NL', 'CH', 'BE'];

    private static ?string $cc = null;
    private static string $source = 'default';

    /** ISO country code of the visitor, or XX for "Worldwide". */
    public static function country(): string
    {
        if (self::$cc !== null) {
            return self::$cc;
        }
        $c = strtoupper((string) ($_COOKIE[self::COOKIE] ?? ''));
        if (self::valid($c)) {
            self::$source = 'cookie';
            return self::$cc = $c;
        }
        if (self::isBot()) {
            self::$source = 'bot';
            return self::$cc = self::WORLD;
        }
        foreach (self::HEADERS as $h) {
            $v = strtoupper(trim((string) ($_SERVER[$h] ?? '')));
            if ($v !== '' && self::valid($v) && $v !== self::WORLD) {
                self::$source = 'header';
                return self::$cc = $v;
            }
        }
        self::$source = 'default';
        return self::$cc = self::WORLD;
    }

    /** Where the country came from: cookie, header, bot or default. */
    public static function source(): string
    {
        self::country();
        return self::$source;
    }

    public static function isIndia(): bool
    {
        return self::country() === 'IN';
    }

    /** Currency for prices and the salary filter. */
    public static function currency(): string
    {
        return self::isIndia() ? 'INR' : 'USD';
    }

    /** The visitor's own currency for showing amounts (£ in the UK, € in Germany, ₹ in India); US dollars where there is none. Payments still use currency(). */
    public static function displayCurrency(?string $cc = null): string
    {
        return Pricing::localCurrency($cc ?? self::country()) ?? 'USD';
    }

    public static function name(?string $cc = null): string
    {
        $cc ??= self::country();
        return $cc === self::WORLD ? 'Worldwide' : (Geo::COUNTRIES[$cc][0] ?? $cc);
    }

    public static function valid(string $cc): bool
    {
        return $cc === self::WORLD || (strlen($cc) === 2 && isset(Geo::COUNTRIES[$cc]));
    }

    /** Small flag image (flagcdn.com, no referrer), or null for Worldwide (a globe icon is shown). */
    public static function flag(string $cc, int $w = 40): ?string
    {
        return $cc === self::WORLD ? null : 'https://flagcdn.com/w' . $w . '/' . strtolower($cc) . '.png';
    }

    /** Menu entries: India, Worldwide, popular countries, then every other country with live jobs. @return array<string,string> code => name */
    public static function choices(array $withJobs = []): array
    {
        $out = [self::WORLD => 'Worldwide', 'IN' => 'India'];
        foreach (array_merge(self::POPULAR, $withJobs) as $cc) {
            if (isset(Geo::COUNTRIES[$cc]) && !isset($out[$cc])) {
                $out[$cc] = Geo::COUNTRIES[$cc][0];
            }
        }
        return $out;
    }

    /** Country page for the visitor's own country, when it has one ("Jobs in Kenya"). */
    public static function countrySlug(): ?string
    {
        $cc = self::country();
        return $cc === 'IN' || $cc === self::WORLD ? null : slugify(Geo::COUNTRIES[$cc][0] ?? '');
    }

    /**
     * Key that separates cached copies of a page: the country (prices, flag) and how it was found, because the page
     * tells the browser whether to run the first-visit time-zone check (only for "default", never for crawlers).
     */
    public static function cacheKey(): string
    {
        return self::country() . '-' . self::source();
    }

    public static function isBot(): bool
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        return $ua === '' || (bool) preg_match('/bot|crawl|spider|slurp|bingpreview|mediapartners|google-|facebookexternalhit|linkedin|whatsapp|telegram|embedly|preview|lighthouse|headless|curl|wget|python|php|java\//i', $ua);
    }

    public static function reset(): void
    {
        self::$cc = null;
        self::$source = 'default';
    }
}
