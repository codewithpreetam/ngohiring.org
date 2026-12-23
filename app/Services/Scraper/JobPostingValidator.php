<?php
declare(strict_types=1);

namespace App\Services\Scraper;

/**
 * Enforces Google's required JobPosting properties before anything is published:
 *   title, description, datePosted, hiringOrganization, jobLocation
 *   (or, for fully remote roles, jobLocationType=TELECOMMUTE + applicantLocationRequirements).
 * Also rejects postings whose validThrough has passed.
 */
final class JobPostingValidator
{
    public const MIN_DESCRIPTION_CHARS = 80;

    /** @return array{valid:bool, expired:bool, errors:array<string>, warnings:array<string>} */
    public static function validate(array $p): array
    {
        $errors = [];
        $warnings = [];
        $expired = false;

        $title = trim(strip_tags(html_entity_decode((string) ($p['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if (mb_strlen($title) < 3) {
            $errors[] = 'Missing required property: title';
        } elseif (mb_strlen($title) > 250 || preg_match('#^https?://#i', $title)) {
            $errors[] = 'Invalid title';
        } elseif (preg_match('/^\W*test\b|\bdo(n\W?t| not) apply\b|\btest (job|posting|position|vacancy)\b/i', $title)) {
            // Employers sometimes leave a test posting live ("TEST (Don't Apply) – Lead People Operations Manager").
            $errors[] = 'Test posting, not a real vacancy';
        }

        $desc = plain_text(html_entity_decode((string) (is_string($p['description'] ?? null) ? $p['description'] : ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (mb_strlen($desc) < self::MIN_DESCRIPTION_CHARS) {
            $errors[] = 'Missing or too short required property: description (min ' . self::MIN_DESCRIPTION_CHARS . ' characters)';
        }

        $posted = self::date($p['datePosted'] ?? null);
        if ($posted === null) {
            $errors[] = 'Missing or invalid required property: datePosted';
        } elseif ($posted > time() + 86400) {
            $errors[] = 'datePosted is in the future';
        } elseif ($posted < strtotime('2000-01-01')) {
            $errors[] = 'datePosted is not plausible';
        }

        if (self::orgName($p) === '') {
            $errors[] = 'Missing required property: hiringOrganization.name';
        }

        $hasAddress = false;
        foreach (self::places($p) as $place) {
            $a = $place['address'] ?? [];
            if (is_string($a) && trim($a) !== '') {
                $hasAddress = true;
                break;
            }
            if (is_array($a)) {
                $country = $a['addressCountry'] ?? null;
                if (is_array($country)) {
                    $country = $country['name'] ?? null;
                }
                if (trim((string) $country) !== '' || trim((string) ($a['addressLocality'] ?? '')) !== '' || trim((string) ($a['addressRegion'] ?? '')) !== '') {
                    $hasAddress = true;
                    break;
                }
            }
        }
        $isRemote = strtoupper((string) ($p['jobLocationType'] ?? '')) === 'TELECOMMUTE';
        $hasApplicantReq = !empty($p['applicantLocationRequirements']);
        if (!$hasAddress) {
            if ($isRemote && !$hasApplicantReq) {
                $errors[] = 'Remote job is missing applicantLocationRequirements (country)';
            } elseif (!$isRemote) {
                $errors[] = 'Missing required property: jobLocation.address';
            }
        }

        if (!empty($p['validThrough'])) {
            $vt = self::date($p['validThrough']);
            if ($vt === null) {
                $warnings[] = 'validThrough could not be parsed and will be ignored';
            } elseif ($vt < time()) {
                $expired = true;
                $errors[] = 'Vacancy has expired (validThrough in the past)';
            }
        } else {
            $warnings[] = 'No validThrough (deadline) provided';
        }

        $url = (string) ($p['url'] ?? '');
        if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
            $warnings[] = 'url is not a valid URL';
        }
        if (empty($p['employmentType'])) {
            $warnings[] = 'No employmentType provided';
        }
        if (empty($p['baseSalary'])) {
            $warnings[] = 'No baseSalary provided';
        }

        return ['valid' => !$errors, 'expired' => $expired, 'errors' => $errors, 'warnings' => $warnings];
    }

    public static function date(mixed $v): ?int
    {
        if (!is_string($v) && !is_int($v)) {
            return null;
        }
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $ts = strtotime($v);
        return $ts === false ? null : $ts;
    }

    public static function orgName(array $p): string
    {
        $o = $p['hiringOrganization'] ?? null;
        if (is_string($o)) {
            return trim(strip_tags($o));
        }
        if (is_array($o)) {
            if (array_is_list($o)) {
                $o = $o[0] ?? [];
            }
            return trim(strip_tags(html_entity_decode((string) ($o['name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        }
        return '';
    }

    /** @return array<int,array> */
    public static function places(array $p): array
    {
        $jl = $p['jobLocation'] ?? [];
        if (!is_array($jl) || !$jl) {
            return [];
        }
        return array_is_list($jl) ? array_values(array_filter($jl, 'is_array')) : [$jl];
    }
}
