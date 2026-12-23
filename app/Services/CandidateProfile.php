<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Core\Sanitizer;

/**
 * The structured job-seeker profile that stands in for an uploaded CV: employment, education, training, volunteering,
 * awards, languages and job preferences, stored as small JSON lists on the candidates row. No files are kept.
 */
final class CandidateProfile
{
    public const MAX_ITEMS = 10;

    public const JOB_TYPES = ['full_time' => 'Full-time', 'part_time' => 'Part-time', 'contract' => 'Contract / fixed term', 'consultancy' => 'Consultancy',
        'internship' => 'Internship', 'fellowship' => 'Fellowship', 'volunteer' => 'Volunteering'];
    public const ORG_TYPES = ['ngo' => 'NGOs & non-profits', 'foundation' => 'Foundations & trusts', 'csr' => 'CSR teams', 'un' => 'UN & multilateral agencies',
        'intl_ngo' => 'International NGOs', 'government' => 'Government & PMUs', 'social_enterprise' => 'Social enterprises', 'research' => 'Research & think tanks', 'consulting' => 'Development consulting'];
    public const LEVELS = ['entry' => 'Entry level / fresher', 'associate' => 'Associate / officer', 'mid' => 'Manager', 'senior' => 'Senior manager / lead', 'head' => 'Head / director', 'executive' => 'CEO / executive director'];
    public const NOTICE = ['now' => 'Can join immediately', '15' => '15 days', '30' => '1 month', '60' => '2 months', '90' => '3 months or more'];
    public const LANG_LEVELS = ['basic' => 'Basic', 'conversational' => 'Conversational', 'professional' => 'Professional', 'fluent' => 'Fluent / native'];
    public const SALARY_PERIODS = ['year' => 'per year', 'month' => 'per month'];
    public const CURRENCIES = ['INR', 'USD', 'EUR', 'GBP', 'KES', 'NGN', 'ZAR', 'UGX', 'BDT', 'NPR', 'PKR', 'LKR', 'PHP', 'IDR', 'AED'];
    /** Hosts a CV link may point to: the candidate keeps the file in their own cloud drive. */
    public const CV_HOSTS = ['drive.google.com', 'docs.google.com', 'onedrive.live.com', '1drv.ms', 'dropbox.com', 'www.dropbox.com', 'sharepoint.com', 'icloud.com', 'www.icloud.com', 'box.com', 'app.box.com'];

    /** The repeatable sections: field => [label, input type, max length]. */
    public const SECTIONS = [
        'employment' => ['title' => 'Employment', 'add' => 'Add a job', 'fields' => [
            'role' => ['Job title', 'text', 120, true], 'org' => ['Organisation', 'text', 160, true], 'location' => ['Location', 'text', 100, false],
            'type' => ['Type', 'select', 20, false], 'start' => ['From', 'month', 7, false], 'end' => ['To', 'month', 7, false], 'current' => ['I work here now', 'check', 1, false],
            'summary' => ['What you did and achieved', 'textarea', 1200, false]]],
        'education_list' => ['title' => 'Education', 'add' => 'Add a qualification', 'fields' => [
            'degree' => ['Degree / qualification', 'text', 120, true], 'field' => ['Subject / specialisation', 'text', 120, false], 'institution' => ['College / university', 'text', 160, true],
            'year' => ['Year completed', 'year', 4, false], 'grade' => ['Grade / percentage', 'text', 30, false]]],
        'certifications' => ['title' => 'Training & certifications', 'add' => 'Add a course or certificate', 'fields' => [
            'name' => ['Course / certificate', 'text', 160, true], 'issuer' => ['Offered by', 'text', 120, false], 'year' => ['Year', 'year', 4, false]]],
        'volunteering' => ['title' => 'Volunteering & fieldwork', 'add' => 'Add volunteering', 'fields' => [
            'role' => ['Role', 'text', 120, true], 'org' => ['Organisation / community', 'text', 160, true], 'start' => ['From', 'month', 7, false], 'end' => ['To', 'month', 7, false],
            'summary' => ['What you did', 'textarea', 600, false]]],
        'awards' => ['title' => 'Awards, publications & achievements', 'add' => 'Add an achievement', 'fields' => [
            'title' => ['Title', 'text', 160, true], 'by' => ['Awarded by / published in', 'text', 120, false], 'year' => ['Year', 'year', 4, false]]],
    ];

    /** A stored JSON list, or []. */
    public static function list(array $c, string $key): array
    {
        $v = json_decode((string) ($c[$key] ?? ''), true);
        return is_array($v) ? array_values(array_filter($v, 'is_array')) : [];
    }

    public static function prefs(array $c): array
    {
        $v = json_decode((string) ($c['job_prefs'] ?? ''), true);
        return is_array($v) ? $v : [];
    }

    /** Clean one repeatable section from the posted form (rows whose required fields are empty are dropped). */
    public static function sectionFromRequest(string $key): ?string
    {
        $def = self::SECTIONS[$key]['fields'];
        $rows = $_POST[$key] ?? [];
        $out = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $item = [];
                foreach ($def as $f => [, $type, $max, $required]) {
                    $raw = is_string($row[$f] ?? null) ? trim(strip_tags($row[$f])) : '';
                    $val = match ($type) {
                        'month' => preg_match('/^(19|20)\d\d-(0[1-9]|1[0-2])$/', $raw) ? $raw : '',
                        'year' => preg_match('/^(19|20)\d\d$/', $raw) ? $raw : '',
                        'check' => $raw !== '' ? '1' : '',
                        'select' => isset(self::JOB_TYPES[$raw]) ? $raw : '',
                        default => mb_substr(preg_replace('/[ \t]+/', ' ', $raw) ?? '', 0, $max),
                    };
                    if ($required && $val === '') {
                        continue 2;
                    }
                    if ($val !== '') {
                        $item[$f] = $val;
                    }
                }
                if (!empty($item['current'])) {
                    unset($item['end']);
                }
                $out[] = $item;
                if (count($out) >= self::MAX_ITEMS) {
                    break;
                }
            }
        }
        if (isset($def['start'])) {
            usort($out, static fn ($a, $b) => [!empty($b['current']), $b['start'] ?? ''] <=> [!empty($a['current']), $a['start'] ?? '']);
        } elseif (isset($def['year'])) {
            usort($out, static fn ($a, $b) => ($b['year'] ?? '') <=> ($a['year'] ?? ''));
        }
        return $out ? json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    }

    /** Languages with a level: [{name, level}]. */
    public static function languagesFromRequest(): ?string
    {
        $out = [];
        foreach ((array) ($_POST['lang'] ?? []) as $row) {
            $name = is_array($row) && is_string($row['name'] ?? null) ? trim(preg_replace('/[^\p{L} ()-]/u', '', $row['name']) ?? '') : '';
            if ($name === '') {
                continue;
            }
            $lvl = is_string($row['level'] ?? null) && isset(self::LANG_LEVELS[$row['level']]) ? $row['level'] : 'professional';
            $out[mb_strtolower($name)] = ['name' => mb_substr($name, 0, 40), 'level' => $lvl];
            if (count($out) >= 8) {
                break;
            }
        }
        return $out ? json_encode(array_values($out), JSON_UNESCAPED_UNICODE) : null;
    }

    /** Job preferences: roles, job types, organisation types, level, salary, notice period, availability, relocation. */
    public static function prefsFromRequest(): ?string
    {
        $pick = static fn (string $k, array $opts) => array_values(array_intersect(Request::arr($k), array_keys($opts)));
        $roles = array_slice(array_values(array_unique(array_filter(array_map(static fn ($s) => mb_substr(trim(preg_replace('/[^\p{L}\p{N} &+.\/()-]/u', '', $s) ?? ''), 0, 60), explode(',', Request::str('desired_roles', 400)))))), 0, 8);
        $cur = strtoupper(Request::str('salary_currency', 3));
        $p = array_filter([
            'roles' => $roles,
            'job_types' => $pick('job_types', self::JOB_TYPES),
            'org_types' => $pick('org_types', self::ORG_TYPES),
            'level' => isset(self::LEVELS[$l = Request::str('level', 20)]) ? $l : null,
            'salary' => ($s = (int) preg_replace('/\D/', '', Request::str('salary_min', 12))) > 0 ? $s : null,
            'currency' => in_array($cur, self::CURRENCIES, true) ? $cur : null,
            'period' => isset(self::SALARY_PERIODS[$pp = Request::str('salary_period', 10)]) ? $pp : null,
            'notice' => isset(self::NOTICE[$n = Request::str('notice', 5)]) ? $n : null,
            'available' => preg_match('/^20\d\d-\d\d-\d\d$/', $d = Request::str('available_from', 10)) ? $d : null,
            'relocate' => Request::int('relocate') ? 1 : null,
            'travel' => Request::int('travel') ? 1 : null,
        ], static fn ($v) => $v !== null && $v !== []);
        if (isset($p['salary']) && !isset($p['currency'])) {
            $p['currency'] = Region::isIndia() ? 'INR' : 'USD';
        }
        return $p ? json_encode($p, JSON_UNESCAPED_UNICODE) : null;
    }

    /** A CV kept in the candidate's own cloud drive (Google Drive, OneDrive, Dropbox…): only the link is stored. */
    public static function cvUrl(string $raw): ?string
    {
        $u = Sanitizer::url($raw);
        if (!$u || !str_starts_with($u, 'https://')) {
            return null;
        }
        $host = strtolower((string) parse_url($u, PHP_URL_HOST));
        foreach (self::CV_HOSTS as $h) {
            if ($host === $h || str_ends_with($host, '.' . $h)) {
                return $u;
            }
        }
        return null;
    }

    /** "Mar 2021 – Present". */
    public static function period(array $i): string
    {
        $f = static fn (?string $m) => $m ? date('M Y', strtotime($m . '-01')) : '';
        $a = $f($i['start'] ?? null);
        $b = !empty($i['current']) ? 'Present' : $f($i['end'] ?? null);
        return trim($a . ($a !== '' && $b !== '' ? ' – ' : '') . $b);
    }

    public static function salaryText(array $p): string
    {
        if (empty($p['salary'])) {
            return '';
        }
        $n = (int) $p['salary'];
        $num = ($p['currency'] ?? '') === 'INR' ? self::indian($n) : number_format($n);
        return trim(($p['currency'] ?? '') . ' ' . $num . ' ' . (self::SALARY_PERIODS[$p['period'] ?? 'year'] ?? ''));
    }

    private static function indian(int $n): string
    {
        $s = (string) $n;
        if (strlen($s) <= 3) {
            return $s;
        }
        $last = substr($s, -3);
        $rest = substr($s, 0, -3);
        return preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $last;
    }
}
