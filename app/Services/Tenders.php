<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;
use App\Core\Sanitizer;
use App\Data\Geo;

/**
 * Tenders, RFPs and expressions of interest from the World Bank's public procurement notices API
 * (search.worldbank.org/api/v2/procnotices, open data under CC BY 4.0). Only notices still open for
 * submissions are imported; each links to the official notice. Runs with the scraper every few hours.
 */
final class Tenders
{
    public const API = 'https://search.worldbank.org/api/v2/procnotices';
    /** World Bank notice type => our label (contract awards and other notices are skipped). */
    public const NOTICE_TYPES = [
        'Request for Expression of Interest' => 'Expression of interest',
        'Invitation for Bids' => 'Invitation for bids',
        'Invitation for Prequalification' => 'Prequalification',
    ];
    /** Filter slugs used on /tenders. */
    public const KINDS = ['eoi' => 'Expression of interest', 'bids' => 'Invitation for bids', 'prequalification' => 'Prequalification'];
    public const FIELDS = 'id,notice_type,noticedate,submission_deadline_date,submission_deadline_time,project_ctry_name,project_id,project_name,bid_reference_no,bid_description,procurement_group,procurement_method_name,contact_organization,regionname,notice_text';
    private const EVERY = 6 * 3600;
    private const KEEP_CLOSED_DAYS = 30;

    public static function due(): bool
    {
        return setting('tenders_import', '1') === '1' && (int) @filemtime(self::stamp()) < time() - self::EVERY;
    }

    private static function stamp(): string
    {
        return BASE_PATH . '/storage/cache/last-tenders-import';
    }

    public static function noticeUrl(string $id): string
    {
        return 'https://projects.worldbank.org/en/projects-operations/procurement-detail/' . rawurlencode($id);
    }

    /**
     * Fetch the newest open notices of each kind and add or refresh them.
     * @param callable(string,string):void $log
     * @return array{found:int,added:int,updated:int,removed:int}
     */
    public static function import(callable $log, int $rows = 100, ?Http $http = null): array
    {
        $http ??= new Http();
        $http->allowedHosts = ['search.worldbank.org'];
        $http->minIntervalMs = 1500;
        $stats = ['found' => 0, 'added' => 0, 'updated' => 0, 'removed' => 0];
        foreach (array_keys(self::NOTICE_TYPES) as $type) {
            $url = self::API . '?' . http_build_query(['format' => 'json', 'rows' => min(500, $rows), 'srt' => 'noticedate', 'order' => 'desc',
                'notice_type_exact' => $type, 'notice_status' => 'Published', 'fl' => self::FIELDS]);
            $res = $http->get($url, ['Accept' => 'application/json']);
            if ($res['status'] !== 200) {
                $log('warning', 'World Bank tenders: HTTP ' . $res['status'] . ' for ' . $type);
                continue;
            }
            $data = json_decode((string) $res['body'], true);
            foreach ((array) ($data['procnotices'] ?? []) as $n) {
                $row = self::map((array) $n);
                if ($row === null) {
                    continue;
                }
                $stats['found']++;
                $stats[self::save($row) ? 'added' : 'updated']++;
            }
        }
        // Closed notices stay visible (marked closed) for a month, then are removed to keep the database small.
        $stats['removed'] = DB::run("DELETE FROM opportunities WHERE type = 'tender' AND external_id IS NOT NULL AND deadline < UTC_TIMESTAMP() - INTERVAL " . self::KEEP_CLOSED_DAYS . ' DAY')->rowCount();
        @touch(self::stamp());
        $log('info', sprintf('World Bank tenders: %d open notices read, %d new, %d refreshed, %d old ones removed', $stats['found'], $stats['added'], $stats['updated'], $stats['removed']));
        return $stats;
    }

    /** One API notice → an opportunities row, or null when it is closed, not a tender or unusable. */
    public static function map(array $n): ?array
    {
        $kind = self::NOTICE_TYPES[(string) ($n['notice_type'] ?? '')] ?? null;
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($n['id'] ?? ''));
        $dateRaw = (string) ($n['submission_deadline_date'] ?? '');
        if ($kind === null || $id === '' || $dateRaw === '') {
            return null;
        }
        $time = preg_match('/^\d{1,2}:\d{2}$/', (string) ($n['submission_deadline_time'] ?? '')) ? $n['submission_deadline_time'] : '23:59';
        $ts = strtotime(substr($dateRaw, 0, 10) . ' ' . $time . ' UTC');
        if (!$ts || $ts < time()) {
            return null;
        }
        $desc = trim(preg_replace('/\s+/u', ' ', (string) ($n['bid_description'] ?? '')) ?? '');
        $project = trim((string) ($n['project_name'] ?? ''));
        $title = mb_strlen($desc) >= 8 ? $desc : ($project !== '' ? $kind . ': ' . $project : '');
        if ($title === '') {
            return null;
        }
        $title = mb_strlen($title) > 240 ? rtrim(mb_substr($title, 0, 237)) . '…' : $title;
        $country = trim((string) ($n['project_ctry_name'] ?? ''));
        $cc = Geo::countryCode(self::countryName($country));
        $buyer = trim((string) ($n['contact_organization'] ?? ''));
        $method = trim(preg_replace('/\s+/', ' ', (string) ($n['procurement_method_name'] ?? '')) ?? '');
        $text = Sanitizer::html((string) ($n['notice_text'] ?? ''), false);
        if (mb_strlen($text) > 30000) {
            $text = '';
        }
        $overview = $kind . ($country !== '' ? ' in ' . $country : '') . ' under the World Bank-financed project "' . ($project ?: 'see notice') . '".'
            . ($method !== '' ? ' Selection method: ' . $method . '.' : '');
        $url = self::noticeUrl($id);
        return [
            'type' => 'tender',
            'external_id' => 'wb-' . $id,
            'title' => $title,
            'provider' => mb_substr($buyer !== '' ? $buyer : 'World Bank-financed project', 0, 200),
            'overview' => $overview,
            'description' => $text !== '' ? $text : '<p>' . e($overview) . ' Read the full notice and documents on the World Bank website.</p>',
            'location' => mb_substr($country, 0, 200) ?: null,
            'country_code' => $cc,
            'region' => self::regionSlug((string) ($n['regionname'] ?? ''), $cc),
            'notice_type' => $kind,
            'reference_no' => mb_substr(trim((string) ($n['bid_reference_no'] ?? '')), 0, 150) ?: null,
            'procurement_method' => mb_substr($method, 0, 150) ?: null,
            'deadline' => gmdate('Y-m-d H:i:s', $ts),
            'apply_url' => $url,
            'source_url' => $url,
        ];
    }

    /** "Congo, Democratic Republic of" → "Democratic Republic of the Congo", "Yemen, Republic of" → "Yemen". */
    public static function countryName(string $name): string
    {
        $fixed = ['Congo, Democratic Republic of' => 'Democratic Republic of the Congo', 'Congo, Republic of' => 'Republic of the Congo', 'Gambia, The' => 'Gambia',
            'Kyrgyz Republic' => 'Kyrgyzstan', 'Lao People\'s Democratic Republic' => 'Laos', 'Viet Nam' => 'Vietnam', 'Turkiye' => 'Turkey', 'West Bank and Gaza' => 'Palestine',
            'Slovak Republic' => 'Slovakia', 'Syrian Arab Republic' => 'Syria', 'Korea, Republic of' => 'South Korea', "Cote d'Ivoire" => 'Ivory Coast'];
        return $fixed[$name] ?? preg_replace('/,\s*(Republic of|Arab Republic of|Islamic Republic of|Republica Bolivariana de|Federated States of|The)$/i', '', $name) ?? $name;
    }

    /** Our region slug (JobQuery::REGIONS) from the country, else from the World Bank region name. */
    public static function regionSlug(string $wbRegion, ?string $cc): ?string
    {
        $geo = $cc ? (Geo::COUNTRIES[$cc][1] ?? '') : '';
        $byGeo = ['India' => 'south-asia', 'South Asia' => 'south-asia', 'Asia-Pacific' => 'asia-pacific', 'Africa' => 'africa', 'Middle East' => 'middle-east',
            'Europe' => 'europe', 'Latin America' => 'latin-america', 'North America' => 'north-america'];
        if (isset($byGeo[$geo])) {
            return $byGeo[$geo];
        }
        $r = strtolower($wbRegion);
        return match (true) {
            str_contains($r, 'south asia') => 'south-asia',
            str_contains($r, 'east asia') || str_contains($r, 'pacific') => 'asia-pacific',
            str_contains($r, 'mid east') || str_contains($r, 'middle east') => 'middle-east',
            str_contains($r, 'africa') => 'africa',
            str_contains($r, 'europe') || str_contains($r, 'central asia') || str_contains($r, 'balkans') => 'europe',
            str_contains($r, 'latin america') || str_contains($r, 'caribbean') => 'latin-america',
            default => null,
        };
    }

    /** SQL condition for tenders in one of our regions (/tenders?region=asia), by country or, for regional notices, by region. */
    public static function regionSql(string $slug): string
    {
        $codes = \App\Services\JobQuery::regionCodes($slug);
        $slugs = match ($slug) {
            'asia' => ['south-asia', 'asia-pacific'],
            default => [$slug],
        };
        return "(country_code IN ('" . implode("','", $codes) . "') OR region IN ('" . implode("','", $slugs) . "'))";
    }

    /** Insert or refresh; true when new. */
    private static function save(array $row): bool
    {
        $now = now_utc();
        // The organisation behind the tender is saved once (with its logo) and reused for every later notice.
        $orgId = !empty($row['provider']) ? \App\Services\Scraper\Pipeline::organisationId((string) $row['provider'], null) : null;
        $cur = DB::one("SELECT id, organisation_id FROM opportunities WHERE type = 'tender' AND external_id = ?", [$row['external_id']]);
        $id = $cur['id'] ?? null;
        if ($id) {
            if (empty($cur['organisation_id']) && $orgId) {
                $row['organisation_id'] = $orgId;
            }
            DB::update('opportunities', array_diff_key($row, ['type' => 1, 'external_id' => 1]) + ['status' => 'published', 'review_date' => gmdate('Y-m-d'), 'updated_at' => $now], 'id = :id', ['id' => $id]);
            return false;
        }
        $base = slugify($row['title'], 120) ?: 'tender';
        $slug = $base . '-' . strtolower(substr($row['external_id'], -6));
        $i = 2;
        while (DB::val("SELECT 1 FROM opportunities WHERE type = 'tender' AND slug = ?", [$slug])) {
            $slug = $base . '-' . strtolower(substr($row['external_id'], -6)) . '-' . $i++;
        }
        DB::insert('opportunities', $row + ['organisation_id' => $orgId, 'slug' => $slug, 'status' => 'published', 'publish_at' => $now, 'review_date' => gmdate('Y-m-d'), 'created_at' => $now, 'updated_at' => $now]);
        return true;
    }
}
