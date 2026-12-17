<?php
declare(strict_types=1);

namespace App\Services\Scraper;

use App\Core\Sanitizer;
use App\Data\Geo;

/** Maps a validated JobPosting array to the canonical `jobs` columns. Never invents missing values. */
final class Normalizer
{
    public static function toJob(array $p, array $source, string $itemUrl, ?string $externalId): array
    {
        $title = self::cleanLine((string) ($p['title'] ?? ''), 250);
        $org = self::cleanLine(JobPostingValidator::orgName($p), 200);
        $rawDesc = is_string($p['description'] ?? null) ? $p['description'] : '';
        // Some sources double-encode HTML (&lt;p&gt;); decode once in that case.
        if (preg_match('#&lt;/?[a-z]#i', $rawDesc)) {
            $rawDesc = html_entity_decode($rawDesc, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $descHtml = Sanitizer::html($rawDesc);
        $plain = plain_text($descHtml);
        $full = ($source['republish_permission'] ?? 'summary_only') === 'full';

        $places = JobPostingValidator::places($p);
        $locs = [];
        foreach ($places as $pl) {
            $a = $pl['address'] ?? [];
            if (is_string($a)) {
                $parsed = LocationParser::parse($a, null)['jobLocation'][0]['address'] ?? ['addressLocality' => $a];
                $a = $parsed;
            }
            $country = $a['addressCountry'] ?? null;
            if (is_array($country)) {
                $country = $country['name'] ?? ($country['@id'] ?? null);
            }
            $cc = Geo::countryCode((string) $country);
            // Career sites (e.g. Workday) often put several parts in addressLocality: "India - Bihar",
            // "Kenya - Nairobi", "Pune, Maharashtra". Read those parts so the state and city land in the right fields.
            $loc = trim((string) ($a['addressLocality'] ?? ''));
            if ($loc !== '' && preg_match('/\s[-–]\s|[,;|\/]/u', $loc)) {
                $parsedLoc = LocationParser::parse($loc . (!empty($a['addressRegion']) && is_string($a['addressRegion']) ? ', ' . $a['addressRegion'] : ''), $cc ?: null);
                $re = $parsedLoc['jobLocation'][0]['address'] ?? null;
                if (!$re && isset($parsedLoc['jobLocationType'])) {
                    // "Remote - India": no city at all, only the country.
                    $a['addressLocality'] = null;
                    $cc = $cc ?: Geo::countryCode((string) ($parsedLoc['applicantLocationRequirements'][0]['name'] ?? ''));
                } elseif ($re && (!$cc || empty($re['addressCountry']) || Geo::countryCode((string) $re['addressCountry']) === $cc)) {
                    $a['addressLocality'] = $re['addressLocality'] ?? null;
                    $a['addressRegion'] = $re['addressRegion'] ?? ($a['addressRegion'] ?? null);
                    $cc = $cc ?: Geo::countryCode((string) ($re['addressCountry'] ?? ''));
                }
            }
            $city = Geo::normaliseCity((string) ($a['addressLocality'] ?? ''));
            $state = Geo::normaliseState((string) ($a['addressRegion'] ?? '')) ?: Geo::stateForCity($city);
            if (!$cc && $city && Geo::stateForCity($city)) {
                $cc = 'IN';
            }
            $locs[] = [
                'city' => $city, 'state' => $state, 'country_code' => $cc,
                'postal_code' => self::cleanLine((string) ($a['postalCode'] ?? ''), 20) ?: null,
                'street_address' => self::cleanLine((string) ($a['streetAddress'] ?? ''), 255) ?: null,
            ];
        }
        $remote = strtoupper((string) ($p['jobLocationType'] ?? '')) === 'TELECOMMUTE';
        if (!$locs && $remote) {
            foreach ((array) ($p['applicantLocationRequirements'] ?? []) as $req) {
                $name = is_array($req) ? ($req['name'] ?? '') : (string) $req;
                if ($cc = Geo::countryCode((string) $name)) {
                    $locs[] = ['city' => null, 'state' => null, 'country_code' => $cc, 'postal_code' => null, 'street_address' => null];
                }
            }
        }
        $primary = $locs[0] ?? ['city' => null, 'state' => null, 'country_code' => null, 'postal_code' => null, 'street_address' => null];
        $workMode = $p['_work_mode'] ?? null;
        if ($remote) {
            $workMode = $workMode === 'hybrid' ? 'hybrid' : 'remote';
        } elseif ($workMode === null && preg_match('/\bhybrid\b/i', $title)) {
            $workMode = 'hybrid';
        } elseif ($workMode === null && $places) {
            $workMode = 'onsite';
        }

        [$sMin, $sMax, $sCur, $sUnit] = self::salary($p['baseSalary'] ?? null);
        [$eMin, $eMax, $eText] = self::experience($p, $plain);

        $posted = JobPostingValidator::date($p['datePosted'] ?? null);
        $valid = JobPostingValidator::date($p['validThrough'] ?? null);
        $applyUrl = Sanitizer::url((string) ($p['_apply_url'] ?? '')) ?? Sanitizer::url((string) ($p['url'] ?? '')) ?? Sanitizer::url($itemUrl);
        $edu = $p['educationRequirements'] ?? null;
        if (is_array($edu)) {
            $edu = $edu['credentialCategory'] ?? ($edu[0]['credentialCategory'] ?? null);
        }

        return [
            'title' => $title,
            'org_name' => $org,
            'description' => $full ? $descHtml : null,
            'summary' => str_limit($plain, 420),
            'responsibilities' => $full && is_string($p['responsibilities'] ?? null) ? Sanitizer::html($p['responsibilities']) : null,
            'qualifications' => $full && is_string($p['qualifications'] ?? null) ? Sanitizer::html($p['qualifications']) : null,
            'experience_min' => $eMin,
            'experience_max' => $eMax,
            'experience_text' => $eText,
            'education' => is_string($edu) ? self::cleanLine($edu, 200) : null,
            'city' => $primary['city'],
            'city_slug' => $primary['city'] ? slugify($primary['city']) : null,
            'state' => $primary['state'],
            'state_slug' => $primary['state'] ? slugify($primary['state']) : null,
            'country_code' => $primary['country_code'],
            'region' => self::region($primary['country_code'], $remote, count(array_unique(array_filter(array_column($locs, 'country_code'))))),
            'postal_code' => $primary['postal_code'],
            'street_address' => $primary['street_address'],
            'work_mode' => $workMode,
            'employment_type' => self::employmentType($p['employmentType'] ?? null) ?? self::statedEmploymentType((string) ($p['description'] ?? ''))
                ?? self::titleEmploymentType((string) ($p['title'] ?? '')) ?? self::sentenceEmploymentType((string) ($p['description'] ?? '')),
            'salary_min' => $sMin,
            'salary_max' => $sMax,
            'salary_currency' => $sCur,
            'salary_unit' => $sUnit,
            'date_posted' => $posted ? gmdate('Y-m-d H:i:s', $posted) : null,
            'valid_through' => $valid ? gmdate('Y-m-d H:i:s', $valid) : null,
            'apply_url' => $applyUrl,
            'source_url' => Sanitizer::url($itemUrl),
            'external_id' => $externalId,
            'full_description_allowed' => $full ? 1 : 0,
            '_locations' => $locs,
            '_plain' => $plain,
        ];
    }

    public static function cleanLine(string $s, int $max): string
    {
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
        return mb_substr($s, 0, $max);
    }

    public static function region(?string $cc, bool $remote, int $locCount): ?string
    {
        if ($locCount > 1) {
            return 'Global/Multiple Countries';
        }
        if ($cc && isset(Geo::COUNTRIES[$cc])) {
            return Geo::COUNTRIES[$cc][1];
        }
        return $remote ? 'Remote' : null;
    }

    public static function employmentType(mixed $t): ?string
    {
        if (is_array($t)) {
            $t = $t[0] ?? null;
        }
        $t = strtoupper(str_replace([' ', '-'], '_', trim((string) $t)));
        $map = ['FULLTIME' => 'FULL_TIME', 'PARTTIME' => 'PART_TIME', 'CONTRACT' => 'CONTRACTOR', 'INTERNSHIP' => 'INTERN', 'TEMP' => 'TEMPORARY', 'CONSULTANCY' => 'CONTRACTOR'];
        $t = $map[$t] ?? $t;
        return in_array($t, ['FULL_TIME', 'PART_TIME', 'CONTRACTOR', 'TEMPORARY', 'INTERN', 'VOLUNTEER', 'PER_DIEM', 'OTHER'], true) ? $t : null;
    }

    /**
     * Employment type only when the description states it under an explicit label
     * ("Employment type: Full-time"). Guesses ("inferred", "not specified") are ignored.
     */
    public static function statedEmploymentType(string $html): ?string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br', '</p>', '</li>'], ["\n<br", "</p>\n", "</li>\n"], $html)), ENT_QUOTES, 'UTF-8');
        if (!preg_match('/(?:employment|job|position|engagement|contract)\s+type\s*[:\-–]\s*([^\n]{2,80})/iu', $text, $m)) {
            return null;
        }
        $v = mb_strtolower($m[1]);
        if (preg_match('/infer|not specified|not mentioned|n\/a|to be confirmed/', $v)) {
            return null;
        }
        return match (true) {
            (bool) preg_match('/\bintern/', $v) => 'INTERN',
            (bool) preg_match('/volunteer/', $v) => 'VOLUNTEER',
            (bool) preg_match('/part[\s\-]?time/', $v) => 'PART_TIME',
            (bool) preg_match('/consult|contract|freelance/', $v) => 'CONTRACTOR',
            (bool) preg_match('/full[\s\-]?time|permanent|regular/', $v) => 'FULL_TIME',
            (bool) preg_match('/temporary|fixed[\s\-]?term/', $v) => 'TEMPORARY',
            default => null,
        };
    }

    /** Employment type named in the job title itself ("Programme Intern", "M&E Consultant", "Part-time Accountant"). */
    public static function titleEmploymentType(string $title): ?string
    {
        $t = mb_strtolower($title);
        return match (true) {
            (bool) preg_match('/\bintern(ship)?s?\b/', $t) => 'INTERN',
            (bool) preg_match('/\bvolunteers?\b/', $t) => 'VOLUNTEER',
            (bool) preg_match('/\bpart[\s\-]?time\b/', $t) => 'PART_TIME',
            (bool) preg_match('/\b(consultants?|consultancy|freelance|freelancer)\b/', $t) => 'CONTRACTOR',
            (bool) preg_match('/\bfull[\s\-]?time\b/', $t) => 'FULL_TIME',
            default => null,
        };
    }

    /** Only an explicit sentence such as "This is a full-time position" or "a 12-month contract role" counts. */
    public static function sentenceEmploymentType(string $html): ?string
    {
        $text = mb_strtolower(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
        $noun = '(position|role|job|post|opportunity|assignment|engagement)';
        return match (true) {
            (bool) preg_match('/\b(is|be) an? (paid |unpaid )?internship\b|\bthis internship\b/', $text) => 'INTERN',
            (bool) preg_match('/\b(is|be) an? (\d+[\s\-]?(month|year)s?[\s\-]?)?part[\s\-]?time ' . $noun . '/', $text) => 'PART_TIME',
            (bool) preg_match('/\b(is|be) an? (\d+[\s\-]?(month|year)s?[\s\-]?)?(consultancy|consulting|contract|contractual|fixed[\s\-]?term) ' . $noun . '/', $text) => 'CONTRACTOR',
            (bool) preg_match('/\b(is|be) an? (\d+[\s\-]?(month|year)s?[\s\-]?)?(full[\s\-]?time|permanent) ' . $noun . '/', $text) => 'FULL_TIME',
            default => null,
        };
    }

    /** @return array{0:?float,1:?float,2:?string,3:?string} */
    public static function salary(mixed $bs): array
    {
        if (!is_array($bs)) {
            return [null, null, null, null];
        }
        $cur = strtoupper((string) ($bs['currency'] ?? ''));
        $v = $bs['value'] ?? null;
        $min = $max = null;
        $unit = null;
        if (is_array($v)) {
            $min = is_numeric($v['minValue'] ?? null) ? (float) $v['minValue'] : (is_numeric($v['value'] ?? null) ? (float) $v['value'] : null);
            $max = is_numeric($v['maxValue'] ?? null) ? (float) $v['maxValue'] : (is_numeric($v['value'] ?? null) ? (float) $v['value'] : null);
            $unit = strtoupper((string) ($v['unitText'] ?? ''));
        } elseif (is_numeric($v)) {
            $min = $max = (float) $v;
        }
        if ($min === null && $max === null) {
            return [null, null, null, null];
        }
        if (!preg_match('/^[A-Z]{3}$/', $cur)) {
            $cur = null;
        }
        $unit = in_array($unit, ['HOUR', 'DAY', 'WEEK', 'MONTH', 'YEAR'], true) ? $unit : null;
        return [$min, $max, $cur, $unit];
    }

    /** @return array{0:?int,1:?int,2:?string} */
    public static function experience(array $p, string $plain): array
    {
        $er = $p['experienceRequirements'] ?? null;
        if (is_array($er) && is_numeric($er['monthsOfExperience'] ?? null)) {
            $y = (int) round(((float) $er['monthsOfExperience']) / 12);
            return [$y, null, $y . '+ years'];
        }
        $text = is_string($er) ? $er . ' ' . $plain : $plain;
        if (preg_match('/(\d{1,2})\s*(?:\+|plus)?\s*(?:(?:-|–|to)\s*(\d{1,2}))?\s*(?:\+\s*)?years?\s*(?:of\s*)?(?:relevant\s*|professional\s*|work\s*|progressive\s*)*experience/i', $text, $m)) {
            $min = (int) $m[1];
            $max = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : null;
            if ($min <= 40 && ($max === null || ($max >= $min && $max <= 45))) {
                return [$min, $max, $max ? "{$min}–{$max} years" : "{$min}+ years"];
            }
        }
        if (is_string($er) && trim($er) !== '') {
            return [null, null, mb_substr(trim($er), 0, 200)];
        }
        return [null, null, null];
    }
}
