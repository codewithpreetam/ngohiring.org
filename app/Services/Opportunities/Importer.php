<?php
declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Core\DB;
use App\Core\Http;
use App\Data\Geo;
use App\Services\Tenders;

/**
 * Collects fellowships, scholarships, grants, tenders and events from official, open sources
 * (Admin → Job sources → Opportunity sources), like the job scraper does for jobs. Each source has
 * an adapter that yields normalised rows; rows are matched on external_id, so a re-run refreshes
 * deadlines and text. Items an admin set to draft or archived are left alone.
 */
final class Importer
{
    public const ADAPTERS = [
        'developmentwala' => DevelopmentWalaAdapter::class,
        'eu_funding' => EuFundingAdapter::class,
        'grants_gov' => GrantsGovAdapter::class,
        'worldbank' => WorldBankAdapter::class,
        'reliefweb_training' => ReliefWebTrainingAdapter::class,
    ];
    public const METHOD_LABELS = [
        'developmentwala' => 'Development Wala (sitemap + page data)',
        'eu_funding' => 'EU Funding & Tenders portal API',
        'grants_gov' => 'Grants.gov API (US federal grants)',
        'worldbank' => 'World Bank procurement notices API',
        'reliefweb_training' => 'ReliefWeb trainings & events API',
    ];
    private const KEEP_CLOSED_DAYS = 30;
    private const UNSEEN_DAYS = 21;

    /** Run every enabled source that is due, within a time budget (seconds). */
    public static function runDue(callable $log, int $budget = 120): array
    {
        $started = time();
        $totals = ['sources' => 0, 'found' => 0, 'added' => 0, 'updated' => 0];
        try {
            $due = DB::all('SELECT * FROM opportunity_sources WHERE enabled = 1 AND (last_run_at IS NULL OR last_run_at < UTC_TIMESTAMP() - INTERVAL every_hours HOUR) ORDER BY last_run_at IS NOT NULL, last_run_at');
        } catch (\Throwable) {
            return $totals; // table not created yet (run the installer)
        }
        foreach ($due as $s) {
            if (time() - $started > $budget) {
                $log('info', 'Opportunity sources: time budget used; the rest run next time.');
                break;
            }
            $r = self::runSource($s, $log);
            $totals['sources']++;
            foreach (['found', 'added', 'updated'] as $k) {
                $totals[$k] += $r[$k];
            }
        }
        self::cleanup();
        return $totals;
    }

    /** @return array{found:int,added:int,updated:int,status:string,message:string} */
    public static function runSource(array $s, callable $log): array
    {
        $out = ['found' => 0, 'added' => 0, 'updated' => 0, 'status' => 'success', 'message' => ''];
        $class = self::ADAPTERS[$s['method']] ?? null;
        $cfg = json_decode((string) $s['config'], true) ?: [];
        $msgs = [];
        $logger = static function (string $level, string $msg) use ($log, &$msgs, $s): void {
            $msgs[] = $msg;
            $log($level, $s['name'] . ': ' . $msg);
        };
        try {
            if (!$class) {
                throw new \RuntimeException('Unknown method ' . $s['method']);
            }
            $http = new Http();
            $http->minIntervalMs = max(500, (int) ($cfg['rate_ms'] ?? 1200));
            /** @var AdapterInterface $adapter */
            $adapter = new $class();
            $http->allowedHosts = $adapter->hosts($cfg);
            foreach ($adapter->fetch($cfg, $http, $logger, max(10, (int) $s['max_items'])) as $row) {
                $row = self::normalise($row);
                if ($row === null) {
                    continue;
                }
                $out['found']++;
                $res = self::save($row, (int) $s['id']);
                if ($res !== null) {
                    $out[$res ? 'added' : 'updated']++;
                }
            }
            $out['message'] = $out['found'] === 0 && $msgs ? (string) end($msgs) : sprintf('%d found, %d new, %d refreshed', $out['found'], $out['added'], $out['updated']);
            if ($out['found'] === 0 && $msgs) {
                $out['status'] = 'skipped';
            }
        } catch (\Throwable $e) {
            $out['status'] = 'failed';
            $out['message'] = mb_substr($e->getMessage(), 0, 400);
            $logger('error', $e->getMessage());
        }
        DB::update('opportunity_sources', [
            'last_run_at' => now_utc(), 'last_status' => $out['status'], 'last_message' => mb_substr($out['message'] ?: implode(' ', array_slice($msgs, -2)), 0, 500),
            'last_found' => $out['found'], 'last_added' => $out['added'], 'updated_at' => now_utc(),
        ], 'id = :id', ['id' => $s['id']]);
        if ($out['status'] === 'success') {
            $log('info', $s['name'] . ': ' . $out['message']);
        }
        return $out;
    }

    /** Fill in country, region and lengths; drop rows without a title or already closed. */
    public static function normalise(array $r): ?array
    {
        if (empty($r['type']) || empty($r['external_id']) || trim((string) ($r['title'] ?? '')) === '') {
            return null;
        }
        if (!empty($r['deadline']) && strtotime($r['deadline'] . ' UTC') < time()) {
            return null;
        }
        $r['title'] = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $r['title']) ?? ''), 0, 250);
        if (empty($r['country_code']) && !empty($r['location'])) {
            $r['country_code'] = Geo::countryCode(Tenders::countryName(trim((string) preg_replace('/^.*,\s*/', '', (string) $r['location']))));
        }
        if (empty($r['region'])) {
            $r['region'] = Tenders::regionSlug('', $r['country_code'] ?? null);
        }
        foreach (['provider' => 200, 'location' => 200, 'notice_type' => 60, 'reference_no' => 150, 'procurement_method' => 150, 'external_id' => 80, 'event_mode' => 20] as $k => $len) {
            if (isset($r[$k]) && $r[$k] !== null) {
                $r[$k] = mb_substr(trim((string) $r[$k]), 0, $len) ?: null;
            }
        }
        foreach (['apply_url', 'source_url'] as $k) {
            if (!empty($r[$k]) && !preg_match('#^https?://#i', (string) $r[$k])) {
                $r[$k] = null;
            }
        }
        if (isset($r['description']) && mb_strlen((string) $r['description']) > 60000) {
            $r['description'] = mb_substr((string) $r['description'], 0, 60000);
        }
        return $r;
    }

    private const COLUMNS = ['type', 'external_id', 'title', 'provider', 'overview', 'description', 'eligibility', 'benefits', 'location', 'country_code', 'region',
        'deadline', 'opening_date', 'apply_url', 'source_url', 'funding_amount', 'currency', 'notice_type', 'reference_no', 'procurement_method',
        'event_start', 'event_end', 'event_mode'];

    /** Insert or refresh. true = new, false = refreshed, null = left alone (an admin hid it). */
    public static function save(array $row, ?int $sourceId = null): ?bool
    {
        $now = now_utc();
        $data = array_intersect_key($row, array_flip(self::COLUMNS));
        // The organisation behind it is saved once (with its logo) and reused for every later listing.
        $orgId = !empty($row['provider']) ? \App\Services\Scraper\Pipeline::organisationId((string) $row['provider'], null) : null;
        $existing = DB::one('SELECT id, status, type, organisation_id FROM opportunities WHERE external_id = ? LIMIT 1', [$row['external_id']]);
        if ($existing) {
            if (in_array($existing['status'], ['draft', 'archived'], true)) {
                return null;
            }
            unset($data['type'], $data['external_id']);
            if (empty($existing['organisation_id']) && $orgId) {
                $data['organisation_id'] = $orgId; // an organisation an admin chose is kept
            }
            DB::update('opportunities', $data + ['status' => 'published', 'source_id' => $sourceId, 'last_seen_at' => $now, 'review_date' => gmdate('Y-m-d'), 'updated_at' => $now], 'id = :id', ['id' => $existing['id']]);
            return false;
        }
        // The same call listed by another source (or added by an admin) is not added twice.
        if (DB::val("SELECT 1 FROM opportunities WHERE type = ? AND title = ? AND (external_id IS NULL OR external_id <> ?) AND status IN ('published','scheduled','draft') LIMIT 1", [$row['type'], $row['title'], $row['external_id']])) {
            return null;
        }
        $base = slugify((string) $row['title'], 110) ?: $row['type'];
        $slug = $base;
        $i = 2;
        while (DB::val('SELECT 1 FROM opportunities WHERE type = ? AND slug = ?', [$row['type'], $slug])) {
            $slug = $base . '-' . $i++;
        }
        DB::insert('opportunities', $data + ['organisation_id' => $orgId, 'slug' => $slug, 'status' => 'published', 'publish_at' => $now, 'source_id' => $sourceId, 'last_seen_at' => $now,
            'review_date' => gmdate('Y-m-d'), 'created_at' => $now, 'updated_at' => $now]);
        return true;
    }

    /** Imported items: closed ones go after 30 days; ones with no deadline that a source stopped listing are closed. */
    public static function cleanup(): void
    {
        DB::run('DELETE FROM opportunities WHERE external_id IS NOT NULL AND deadline < UTC_TIMESTAMP() - INTERVAL ' . self::KEEP_CLOSED_DAYS . ' DAY');
        DB::run("UPDATE opportunities SET status = 'expired', updated_at = UTC_TIMESTAMP() WHERE external_id IS NOT NULL AND deadline IS NULL AND status = 'published'
            AND last_seen_at < UTC_TIMESTAMP() - INTERVAL " . self::UNSEEN_DAYS . ' DAY');
    }

    /** "28 December 2026", "28 Dec 2026", "2026-12-28" → "2026-12-28 23:59:00", or null. */
    public static function dateFrom(?string $s, string $time = '23:59:00'): ?string
    {
        $s = trim((string) $s);
        if ($s === '') {
            return null;
        }
        $s = preg_replace('/(\d)(st|nd|rd|th)\b/i', '$1', $s) ?? $s;
        $ts = strtotime($s);
        if (!$ts || (int) gmdate('Y', $ts) < 2000) {
            return null;
        }
        return preg_match('/\d{1,2}:\d{2}/', $s) ? gmdate('Y-m-d H:i:s', $ts) : gmdate('Y-m-d', $ts) . ' ' . $time;
    }

    /** First country named in a text, as a code (for titles like "Support to Civil Society in Uzbekistan"). */
    public static function countryIn(string $text): ?string
    {
        foreach (Geo::COUNTRIES as $code => [$name]) {
            if (preg_match('/\b' . preg_quote($name, '/') . '\b/i', $text)) {
                return $code;
            }
        }
        return null;
    }
}
