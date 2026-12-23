<?php
declare(strict_types=1);

namespace App\Services\Scraper;

use App\Data\Geo;

/**
 * Turns free-text locations ("Bengaluru, Karnataka", "Remote - India", "Goma, DRC")
 * into schema.org JobPosting location properties. Never guesses a country it cannot see,
 * except the source-level default_country configured by an admin.
 */
final class LocationParser
{
    private const GENERIC = ['global', 'remote', 'anywhere', 'worldwide', 'multiple locations', 'multiple', 'various', 'hybrid',
        'home based', 'home-based', 'tbd', 'flexible', 'work from home', 'wfh', 'field', 'on-site', 'onsite', 'office', 'hq', 'headquarters', 'n/a', 'na', 'virtual'];

    public static function parse(string $text, ?string $defaultCountry): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        $low = mb_strtolower($text);
        $remote = (bool) preg_match('/\b(remote|work from home|wfh|anywhere|home[- ]based|virtual)\b/', $low);
        $hybrid = str_contains($low, 'hybrid');
        $out = [];
        if ($text === '') {
            return $out;
        }
        $tokens = preg_split('/\s*(?:,|;|\||\/|\(|\)|\s-\s|\s–\s|\band\b|&)\s*/u', $text) ?: [];
        $cities = [];
        $states = [];
        $countries = [];
        $unknown = [];
        foreach ($tokens as $tok) {
            $tok = self::cleanToken($tok);
            if ($tok === '' || in_array(mb_strtolower($tok), self::GENERIC, true) || self::placeholder($tok)) {
                continue;
            }
            if (strlen($tok) === 2 && $tok !== 'IN' && in_array(strtoupper($tok), Geo::US_STATES, true) && ($cities || $unknown)) {
                $countries['US'] = true;
                continue;
            }
            if ($cc = Geo::countryCode($tok)) {
                $countries[$cc] = true;
                continue;
            }
            if ($wc = Geo::worldCityCountry($tok)) {
                $unknown[] = Geo::normaliseCity($tok);
                $countries[$wc] = true;
                continue;
            }
            $state = Geo::normaliseState($tok);
            // Names that are both a state/UT and a city (Delhi, New Delhi, Chandigarh) are treated as cities.
            if ($state && Geo::isIndianState($state) && !Geo::stateForCity((string) Geo::normaliseCity($tok))) {
                $states[] = $state;
                $countries['IN'] = true;
                continue;
            }
            $city = Geo::normaliseCity($tok);
            if ($city && Geo::stateForCity($city)) {
                $cities[] = $city;
                $countries['IN'] = true;
                continue;
            }
            // Look for a country word inside a longer token ("DRC Kongo Central").
            $found = false;
            foreach (preg_split('/\s+/', $tok) ?: [] as $w) {
                if (mb_strlen($w) >= 3 && ($cc = Geo::countryCode($w)) && (mb_strlen($w) > 3 || ctype_upper($w))) {
                    $countries[$cc] = true;
                    $found = true;
                }
            }
            $words = preg_replace('/\b(remote|hybrid|office|based|onsite|on-site)\b/i', '', $tok) ?? '';
            if (!$found && trim($words) !== '' && preg_match('/^[\p{L} .\'-]{2,60}$/u', trim($words))) {
                $unknown[] = Geo::normaliseCity(trim($words));
            }
        }
        $countryCodes = array_keys($countries);
        if (!$countryCodes && $defaultCountry && ($cities || $states || $unknown || $remote)) {
            $countryCodes = [strtoupper($defaultCountry)];
        }
        $places = [];
        foreach (array_unique($cities) as $c) {
            $places[] = self::place($c, Geo::stateForCity($c), 'IN');
        }
        if (!$places && $states) {
            foreach (array_unique($states) as $s) {
                $places[] = self::place(null, $s, 'IN');
            }
        }
        if (!$places && $unknown && count($countryCodes) <= 1) {
            $places[] = self::place($unknown[0], null, $countryCodes[0] ?? null);
        }
        if (!$places && $countryCodes && !$remote) {
            foreach ($countryCodes as $cc) {
                $places[] = self::place(null, null, $cc);
            }
        }
        if ($places) {
            $out['jobLocation'] = $places;
        }
        if ($remote) {
            $out['jobLocationType'] = 'TELECOMMUTE';
            if ($countryCodes) {
                $out['applicantLocationRequirements'] = array_map(static fn ($cc) => ['@type' => 'Country', 'name' => Geo::COUNTRIES[$cc][0] ?? $cc], $countryCodes);
            }
        }
        if ($hybrid) {
            $out['_work_mode'] = 'hybrid';
        }
        return $out;
    }

    /**
     * "In the U.S." → "US", "based in Nairobi" → "Nairobi", "U.K." → "UK": drops the little words job boards put before a
     * place, and the dots in abbreviations, so they are not stored as a city called "In The U.s".
     */
    public static function cleanToken(string $tok): string
    {
        $tok = trim($tok, " .-");
        $tok = preg_replace('/^(?:(?:remote|hybrid|on-?site|office|work|working|must be|candidates?|applicants?)\s+)?(?:(?:based|located|living|residing)\s+)?(?:in|within|from|inside)\s+(?:the\s+)?/iu', '', $tok) ?? $tok;
        $tok = preg_replace('/^the\s+/iu', '', $tok) ?? $tok;
        if (preg_match('/^(?:[a-z]\.){1,3}[a-z]?\.?$/i', $tok)) {
            $tok = strtoupper(str_replace('.', '', $tok));
        }
        return trim($tok, " .-");
    }

    /** Placeholder text from job boards that is not a place: "City", "Country", "Countries of Operations", "Any European country…". */
    public static function placeholder(string $tok): bool
    {
        $t = mb_strtolower(trim($tok));
        return in_array($t, ['city', 'country', 'state', 'location', 'locations', 'tbc', 'tba', 'various locations', 'multiple countries', 'several countries'], true)
            || (bool) preg_match('/\bcountries of operations?\b|^(any|all|multiple|various|several)\b|\bsubject to\b|\bability to employ\b/u', $t);
    }

    private static function place(?string $city, ?string $state, ?string $country): array
    {
        return ['@type' => 'Place', 'address' => array_filter([
            '@type' => 'PostalAddress',
            'addressLocality' => $city,
            'addressRegion' => $state,
            'addressCountry' => $country,
        ])];
    }
}
