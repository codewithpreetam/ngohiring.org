<?php
declare(strict_types=1);

namespace App\Services\Scraper;

use App\Core\DB;
use App\Core\Http;
use App\Core\Mailer;
use App\Services\Scraper\Adapters\AdapterInterface;
use App\Services\Scraper\Adapters\AshbyAdapter;
use App\Services\Scraper\Adapters\BambooHrAdapter;
use App\Services\Scraper\Adapters\GreenhouseAdapter;
use App\Services\Scraper\Adapters\JsonLdAdapter;
use App\Services\Scraper\Adapters\LeverAdapter;
use App\Services\Scraper\Adapters\OracleAdapter;
use App\Services\Scraper\Adapters\PersonioAdapter;
use App\Services\Scraper\Adapters\RecruiteeAdapter;
use App\Services\Scraper\Adapters\ReliefWebAdapter;
use App\Services\Scraper\Adapters\RssAdapter;
use App\Services\Scraper\Adapters\SitemapAdapter;
use App\Services\Scraper\Adapters\WorkableAdapter;

/**
 * Scheduled collection pipeline:
 * lock -> run record -> sources (oldest first, bounded by time budget) -> fetch -> raw store
 * -> validate (Google JobPosting required fields) -> normalise -> dedupe -> classify -> publish
 * -> lifecycle (closure of jobs no longer listed) -> expiry -> release lock.
 * Idempotent: re-running the same batch updates records instead of duplicating them.
 */
final class Pipeline
{
    public ?Http $httpOverride = null;
    private int $runId = 0;
    private array $stats = [];
    private bool $verbose = false;
    /** Organisations without a logo whose websites are looked at after a full run (time-limited). */
    public int $logoBudget = 20;

    public static function adapter(string $method): AdapterInterface
    {
        return match ($method) {
            'jsonld' => new JsonLdAdapter(),
            'sitemap' => new SitemapAdapter(),
            'greenhouse' => new GreenhouseAdapter(),
            'lever' => new LeverAdapter(),
            'ashby' => new AshbyAdapter(),
            'rss' => new RssAdapter(),
            'reliefweb' => new ReliefWebAdapter(),
            'oracle' => new OracleAdapter(),
            'workable' => new WorkableAdapter(),
            'bamboohr' => new BambooHrAdapter(),
            'recruitee' => new RecruiteeAdapter(),
            'personio' => new PersonioAdapter(),
            default => throw new \InvalidArgumentException('Unknown method ' . $method),
        };
    }

    public function setVerbose(bool $v): void
    {
        $this->verbose = $v;
    }

    /** Full run. Returns the run summary. */
    public function run(string $trigger = 'cron', ?int $sourceId = null, ?int $adminId = null): array
    {
        $lock = (int) DB::val("SELECT GET_LOCK('ngohiring_scraper', 0)");
        if ($lock !== 1) {
            $this->out('Another scraper run is in progress; exiting.');
            return ['status' => 'skipped', 'message' => 'Another run is in progress'];
        }
        $started = microtime(true);
        $budget = max(30, (int) setting('scraper_time_budget', 240));
        // The scheduled command-line run has no web time limit: give it long enough to read every source and look up logos.
        if (PHP_SAPI === 'cli' && $trigger === 'cron') {
            $budget = max($budget, (int) setting('scraper_cron_time_budget', 1200));
            $this->logoBudget = max($this->logoBudget, 60);
        }
        $logoSeconds = PHP_SAPI === 'cli' ? 400 : 150;
        // A run started from the admin panel happens inside a browser request. Hostinger's CDN gives up on a request after
        // about 100 seconds and the PHP process can then be stopped, so keep it short and finish even if the browser leaves.
        // The scheduled cron run (command line, 20 minutes) does the bulk of the work.
        if (PHP_SAPI !== 'cli') {
            ignore_user_abort(true);
            if ($trigger === 'manual') {
                $budget = min($budget, max(30, (int) setting('scraper_web_time_budget', 85)));
            }
        }
        $this->stats = ['sources_processed' => 0, 'items_found' => 0, 'items_valid' => 0, 'items_invalid' => 0, 'items_published' => 0,
            'items_updated' => 0, 'items_duplicate' => 0, 'items_skipped' => 0, 'errors' => 0, 'expired' => 0];
        $this->runId = DB::insert('scraper_runs', ['trigger_type' => $trigger, 'source_id' => $sourceId, 'status' => 'running', 'started_at' => now_utc(), 'triggered_by' => $adminId]);
        $status = 'success';
        $remaining = [];
        try {
            $sql = 'SELECT * FROM sources WHERE ' . ($sourceId ? 'id = :id' : 'enabled = 1') . ' ORDER BY (last_run_at IS NOT NULL), last_run_at ASC';
            $sources = DB::all($sql, $sourceId ? ['id' => $sourceId] : []);
            foreach ($sources as $i => $source) {
                if (microtime(true) - $started > $budget * 0.85) {
                    $remaining = array_column(array_slice($sources, $i), 'id');
                    $this->log('warning', 'Time budget reached; remaining sources will run first next time.', null, ['remaining' => $remaining]);
                    $status = 'partial';
                    break;
                }
                if (!$this->processSource($source, $started, $budget)) {
                    $status = 'partial';
                }
                $this->stats['sources_processed']++;
            }
            if (!$sourceId && microtime(true) - $started < $budget * 0.8) {
                try {
                    $left = (int) ($budget * 0.9 - (microtime(true) - $started));
                    $logos = $this->logoBudget > 0 && $left > 20 ? LogoFinder::backfill($this->logoBudget, $this->httpOverride, false, min($logoSeconds, $left - 10)) : ['checked' => 0, 'found' => 0];
                    if ($logos['found']) {
                        $this->log('info', 'Found logos for ' . $logos['found'] . ' of ' . $logos['checked'] . ' organisations without one.');
                    }
                    // Wikidata and official websites for employers and for the organisations behind opportunities; local WebP copies.
                    $left = (int) ($budget * 0.9 - (microtime(true) - $started));
                    if ($this->logoBudget > 0 && $left > 30 && !$this->httpOverride) {
                        $more = \App\Services\Logos\Logos::run(max(20, $this->logoBudget * 2), min(180, $left - 20));
                        if ($more['found'] || $more['stored']) {
                            $this->log('info', sprintf('Logo coverage: %d new logos (Wikidata / official websites), %d stored as fast local copies.', $more['found'], $more['stored']));
                        }
                    }
                } catch (\Throwable $e) {
                    $this->log('warning', 'Logo lookup stopped: ' . $e->getMessage());
                }
            }
            // Fellowships, grants, tenders and events from the opportunity sources that are due.
            $left = (int) ($budget - (microtime(true) - $started));
            if (!$sourceId && $left > 40) {
                try {
                    $o = \App\Services\Opportunities\Importer::runDue(fn ($l, $m) => $this->log($l, $m), PHP_SAPI === 'cli' ? 600 : max(20, $left - 30));
                    if ($o['sources']) {
                        $this->log('info', sprintf('Opportunities: %d source(s) read, %d found, %d new, %d refreshed.', $o['sources'], $o['found'], $o['added'], $o['updated']));
                    }
                } catch (\Throwable $e) {
                    $this->log('warning', 'Opportunity import stopped: ' . $e->getMessage());
                }
            }
            if (!$sourceId) {
                $this->stats['expired'] += Expiry::run(max(20, (int) ($budget - (microtime(true) - $started))), fn ($l, $m, $c = []) => $this->log($l, $m, null, $c));
            }
            if ($sources && $this->stats['errors'] > 0 && $this->stats['items_found'] === 0) {
                $status = 'failed';
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $this->stats['errors']++;
            $this->log('error', 'Run aborted: ' . $e->getMessage());
        } finally {
            DB::update('scraper_runs', $this->stats + [
                'status' => $status, 'finished_at' => now_utc(),
                'checkpoint' => $remaining ? json_encode(['remaining_sources' => $remaining]) : null,
            ], 'id = :id', ['id' => $this->runId]);
            DB::val("SELECT RELEASE_LOCK('ngohiring_scraper')");
            @file_put_contents(BASE_PATH . '/storage/cache/sitemap-stale', (string) time());
            @file_put_contents(BASE_PATH . '/storage/cache/last-scrape-finished', gmdate('c'));
            // New jobs → menus, category lists, counts and cached pages refresh straight away.
            \App\Core\Cache::flush();
        }
        $this->out(sprintf('Run #%d %s in %.1fs: %s', $this->runId, $status, microtime(true) - $started, json_encode($this->stats)));
        return ['run_id' => $this->runId, 'status' => $status] + $this->stats;
    }

    private function http(array $source, AdapterInterface $adapter): Http
    {
        if ($this->httpOverride) {
            return $this->httpOverride;
        }
        $http = new Http();
        $hosts = array_filter(array_map('trim', explode(',', (string) $source['allowed_hosts'])));
        $http->allowedHosts = array_values(array_unique(array_merge($hosts, $adapter->hosts($source))));
        $http->minIntervalMs = max(500, (int) $source['rate_limit_ms']);
        return $http;
    }

    public static function decode(array $source): array
    {
        $source['cfg'] = json_decode((string) ($source['config'] ?? ''), true) ?: [];
        return $source;
    }

    private function processSource(array $source, float $started, int $budget): bool
    {
        $source = self::decode($source);
        $sid = (int) $source['id'];
        $this->out("→ Source #{$sid} {$source['name']} ({$source['method']})");
        // Move this source to the back of the queue now: if the process is stopped part-way, the next run starts with
        // the other sources instead of getting stuck on this one every time.
        DB::update('sources', ['last_run_at' => now_utc()], 'id = :id', ['id' => $sid]);
        $runStart = now_utc();
        $count = 0;
        $seenJobIds = [];
        try {
            $adapter = self::adapter($source['method']);
            $http = $this->http($source, $adapter);
            $log = fn (string $level, string $msg, array $ctx = []) => $this->log($level, $msg, $sid, $ctx);
            $limit = max(1, (int) $source['max_items']);
            foreach ($adapter->fetch($source, $http, $log, $limit) as $item) {
                $count++;
                $this->stats['items_found']++;
                try {
                    $jobId = $this->processItem($source, $item);
                    if ($jobId) {
                        $seenJobIds[] = $jobId;
                    }
                } catch (\Throwable $e) {
                    $this->stats['errors']++;
                    $this->log('error', 'Item failed: ' . $e->getMessage(), $sid, ['url' => $item['url'] ?? '']);
                }
                if (microtime(true) - $started > $budget * 0.9) {
                    $this->log('warning', 'Time budget reached mid-source; will resume next run.', $sid);
                    break;
                }
            }
            $complete = $adapter->isCompleteListing() && $count < $limit;
            if ($complete) {
                $this->markUnlisted($sid, $seenJobIds);
            }
            DB::update('sources', ['last_run_at' => now_utc(), 'last_success_at' => now_utc(), 'last_status' => 'success', 'last_error' => null, 'consecutive_failures' => 0], 'id = :id', ['id' => $sid]);
            $this->log('info', "Fetched {$count} items", $sid);
            return true;
        } catch (\Throwable $e) {
            $this->stats['errors']++;
            $fails = (int) $source['consecutive_failures'] + 1;
            DB::update('sources', ['last_run_at' => now_utc(), 'last_status' => 'failed', 'last_error' => mb_substr($e->getMessage(), 0, 1000), 'consecutive_failures' => $fails], 'id = :id', ['id' => $sid]);
            $this->log('error', 'Source failed: ' . $e->getMessage(), $sid);
            $this->notifyFailure($source, $fails, $e->getMessage());
            return false;
        }
    }

    /** @return int|null job id the item maps to */
    public function processItem(array $source, array $item): ?int
    {
        $sid = (int) $source['id'];
        $posting = $item['posting'];
        $url = (string) ($item['url'] ?: ($posting['url'] ?? ''));
        if ($url === '') {
            $this->stats['items_skipped']++;
            return null;
        }
        $urlHash = Deduplicator::urlHash($url);
        $posting = self::withSourceEmployer($posting, $source);
        $check = JobPostingValidator::validate($posting);
        $payload = json_encode($posting, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if (strlen((string) $payload) > 400000) {
            $payload = substr((string) $payload, 0, 400000);
        }
        $vstatus = $check['valid'] ? 'valid' : ($check['expired'] ? 'expired' : 'invalid');
        DB::run('INSERT INTO raw_jobs (source_id, run_id, external_id, source_url, url_hash, payload, payload_hash, validation_status, validation_errors, fetched_at, updated_at)
                 VALUES (:s, :r, :e, :u, :h, :p, :ph, :vs, :ve, UTC_TIMESTAMP(), UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE run_id = VALUES(run_id), external_id = VALUES(external_id), payload = VALUES(payload), payload_hash = VALUES(payload_hash),
                 validation_status = VALUES(validation_status), validation_errors = VALUES(validation_errors), updated_at = UTC_TIMESTAMP()', [
            's' => $sid, 'r' => $this->runId ?: null, 'e' => $item['external_id'] ?? null, 'u' => mb_substr($url, 0, 1000), 'h' => $urlHash,
            'p' => $payload, 'ph' => sha1((string) $payload), 'vs' => $vstatus,
            've' => ($check['errors'] || $check['warnings']) ? json_encode(['errors' => $check['errors'], 'warnings' => $check['warnings']]) : null,
        ]);
        $rawId = (int) DB::val('SELECT id FROM raw_jobs WHERE source_id = ? AND url_hash = ?', [$sid, $urlHash]);
        $linkedJob = DB::val('SELECT job_id FROM job_sources WHERE source_id = ? AND url_hash = ?', [$sid, $urlHash]);

        if (!$check['valid']) {
            $this->stats['items_invalid']++;
            if ($check['expired'] && $linkedJob) {
                DB::run("UPDATE jobs SET status = 'expired', closed_reason = 'Deadline passed (source)', updated_at = UTC_TIMESTAMP() WHERE id = ? AND status IN ('published','review','scheduled')", [$linkedJob]);
                $this->stats['expired']++;
                return (int) $linkedJob;
            }
            $this->log('debug', 'Rejected: ' . implode('; ', $check['errors']), $sid, ['url' => $url]);
            return $linkedJob ? (int) $linkedJob : null;
        }
        $this->stats['items_valid']++;
        $data = Normalizer::toJob($posting, $source, $url, $item['external_id'] ?? null);
        $locations = $data['_locations'];
        $plain = $data['_plain'];
        unset($data['_locations'], $data['_plain']);
        $data['organisation_id'] = self::organisationId($data['org_name'], $posting['hiringOrganization']['sameAs'] ?? ($source['cfg']['org_website'] ?? null));
        $this->logo($data['organisation_id'], $posting, $source, $url);
        $data['fingerprint'] = Deduplicator::fingerprint($data['org_name'], $data['title'], $data['city'], $data['country_code']);

        return DB::tx(function () use ($data, $locations, $plain, $sid, $rawId, $url, $urlHash, $linkedJob, $item, $source) {
            if ($linkedJob) {
                $this->updateJob((int) $linkedJob, $data, $locations, $plain);
                $this->touchSource((int) $linkedJob, $sid, $rawId, $url, $urlHash, $item['external_id'] ?? null);
                return (int) $linkedJob;
            }
            $existing = Deduplicator::findExisting($data);
            if ($existing['job_id']) {
                $this->touchSource($existing['job_id'], $sid, $rawId, $url, $urlHash, $item['external_id'] ?? null);
                $this->stats['items_duplicate']++;
                $this->log('info', 'Duplicate attached to job #' . $existing['job_id'] . ' (' . $existing['reason'] . ')', $sid, ['url' => $url]);
                return $existing['job_id'];
            }
            $autoPublish = (int) $source['auto_publish'] === 1 && setting('scraper_auto_publish', '1') === '1';
            $now = now_utc();
            $insert = $data + [
                'slug' => 'tmp-' . bin2hex(random_bytes(8)),
                'posting_type' => 'automated',
                'status' => $autoPublish ? 'published' : 'review',
                'publish_at' => $now,
                'last_checked_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $jobId = DB::insert('jobs', $insert);
            DB::update('jobs', ['slug' => self::jobSlug($data, $jobId)], 'id = :id', ['id' => $jobId]);
            $this->saveLocations($jobId, $locations);
            Classifier::apply($jobId, $data['title'], $plain);
            $this->touchSource($jobId, $sid, $rawId, $url, $urlHash, $item['external_id'] ?? null);
            foreach (Deduplicator::similar($jobId, $data['organisation_id'], $data['title']) as $otherId => $score) {
                DB::run('INSERT IGNORE INTO duplicate_candidates (job_id, candidate_job_id, score, reasons, created_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())',
                    [$jobId, $otherId, $score, 'Same organisation, similar title (' . $score . '%)']);
            }
            $this->stats['items_published'] += $autoPublish ? 1 : 0;
            $this->stats['items_skipped'] += $autoPublish ? 0 : 1;
            return $jobId;
        });
    }

    private function updateJob(int $jobId, array $data, array $locations, string $plain): void
    {
        $job = DB::one('SELECT * FROM jobs WHERE id = ?', [$jobId]);
        if (!$job) {
            return;
        }
        $overrides = json_decode((string) $job['admin_overrides'], true) ?: [];
        $changes = [];
        foreach ($data as $k => $v) {
            if (in_array($k, $overrides, true) || in_array($k, ['organisation_id'], true) && !empty($job['organisation_id'])) {
                continue;
            }
            if ((string) $job[$k] !== (string) $v) {
                $changes[$k] = $v;
            }
        }
        $changes['last_checked_at'] = now_utc();
        $changes['check_failures'] = 0;
        // Re-open a job that was closed only because it disappeared from the listing.
        if (in_array($job['status'], ['closed', 'expired'], true) && ($job['closed_reason'] ?? '') !== 'Closed by admin'
            && (!$data['valid_through'] || strtotime($data['valid_through'] . ' UTC') > time())) {
            $changes['status'] = 'published';
            $changes['closed_reason'] = null;
        }
        if (count($changes) > 2) {
            $changes['updated_at'] = now_utc();
            $this->stats['items_updated']++;
        }
        DB::update('jobs', $changes, 'id = :id', ['id' => $jobId]);
        if (!in_array('city', $overrides, true)) {
            $this->saveLocations($jobId, $locations);
        }
        if (isset($changes['title']) || isset($changes['summary'])) {
            Classifier::apply($jobId, $data['title'], $plain);
        }
    }

    private function touchSource(int $jobId, int $sid, int $rawId, string $url, string $urlHash, ?string $extId): void
    {
        DB::run('INSERT INTO job_sources (job_id, source_id, raw_job_id, source_url, url_hash, external_id, first_seen_at, last_seen_at)
                 VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE job_id = VALUES(job_id), raw_job_id = VALUES(raw_job_id), last_seen_at = UTC_TIMESTAMP()',
            [$jobId, $sid, $rawId, mb_substr($url, 0, 1000), $urlHash, $extId]);
        DB::run('UPDATE raw_jobs SET job_id = ? WHERE id = ?', [$jobId, $rawId]);
    }

    private function saveLocations(int $jobId, array $locs): void
    {
        DB::run('DELETE FROM job_locations WHERE job_id = ?', [$jobId]);
        foreach (array_slice($locs, 0, 20) as $l) {
            DB::insert('job_locations', ['job_id' => $jobId, 'city' => $l['city'], 'city_slug' => $l['city'] ? slugify($l['city']) : null, 'state' => $l['state'], 'country_code' => $l['country_code']]);
        }
    }

    /**
     * After a complete listing fetch, jobs from this source that were not seen are counted;
     * after two consecutive complete runs without them they are closed (conservative, never on one miss).
     */
    private function markUnlisted(int $sid, array $seenJobIds): void
    {
        $params = ['sid' => $sid];
        $notIn = $seenJobIds ? ' AND j.id NOT IN ' . DB::in('s', array_unique($seenJobIds), $params) : '';
        $rows = DB::all("SELECT j.id, j.check_failures FROM jobs j JOIN job_sources js ON js.job_id = j.id
                         WHERE js.source_id = :sid AND j.posting_type = 'automated' AND j.status IN ('published','review'){$notIn}
                         AND NOT EXISTS (SELECT 1 FROM job_sources o WHERE o.job_id = j.id AND o.source_id <> :sid2)", $params + ['sid2' => $sid]);
        foreach ($rows as $r) {
            if ((int) $r['check_failures'] + 1 >= 2) {
                DB::run("UPDATE jobs SET status = 'closed', closed_reason = 'No longer listed at source', check_failures = 0, updated_at = UTC_TIMESTAMP() WHERE id = ?", [$r['id']]);
                $this->stats['expired']++;
                $this->log('info', 'Closed job #' . $r['id'] . ' (no longer listed at source)', $sid);
            } else {
                DB::run('UPDATE jobs SET check_failures = check_failures + 1 WHERE id = ?', [$r['id']]);
            }
        }
        if ($seenJobIds) {
            $p = [];
            DB::run('UPDATE jobs SET check_failures = 0 WHERE id IN ' . DB::in('k', array_unique($seenJobIds), $p), $p);
        }
    }

    /**
     * A single-employer source (its own career site, e.g. Workday) is the employer, so when a page leaves
     * hiringOrganization out, use the organisation named in the source settings. Never for aggregators.
     */
    public static function withSourceEmployer(array $posting, array $source): array
    {
        if (($source['source_type'] ?? '') !== 'employer' && empty($source['cfg']['use_org_name'])) {
            return $posting;
        }
        $name = trim((string) ($source['cfg']['org_name'] ?? $source['organisation'] ?? ''));
        $org = $posting['hiringOrganization'] ?? null;
        $has = is_array($org) ? trim((string) ($org['name'] ?? '')) !== '' : trim((string) $org) !== '';
        // "use_org_name": the source's own name always wins (for careers sites that write the employer as "icrc").
        if ($name !== '' && (!$has || !empty($source['cfg']['use_org_name']))) {
            $posting['hiringOrganization'] = array_filter(['@type' => 'Organization', 'name' => $name, 'sameAs' => $source['cfg']['org_website'] ?? (is_array($org) ? ($org['sameAs'] ?? null) : null)]);
        }
        return $posting;
    }

    /**
     * Store the employer's logo URL (never the image itself) if the organisation has none yet and the
     * job data or source settings give one. Website lookups happen after the run (LogoFinder::backfill),
     * so they never slow down importing jobs.
     */
    private function logo(?int $orgId, array $posting, array $source, string $url): void
    {
        try {
            $org = is_array($posting['hiringOrganization'] ?? null) ? $posting['hiringOrganization'] : [];
            $known = LogoFinder::fromOrganization($org, $url);
            if (!$known && ($source['source_type'] ?? '') === 'employer') {
                $known = LogoFinder::clean($source['cfg']['org_logo'] ?? null);
            }
            if ($known) {
                $none = 0;
                LogoFinder::ensure($orgId, $known, [], null, $none);
            }
        } catch (\Throwable $e) {
            $this->log('debug', 'Logo lookup skipped: ' . $e->getMessage(), (int) $source['id']);
        }
    }

    public static function organisationId(string $name, ?string $website): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        $slug = slugify($name, 150);
        $row = DB::one('SELECT id, website FROM organisations WHERE slug = ?', [$slug]);
        if ($row) {
            // An organisation first seen without its website gets it from a later job (used for its logo).
            if (empty($row['website']) && is_string($website) && ($site = \App\Core\Sanitizer::url($website))) {
                DB::run('UPDATE organisations SET website = ?, logo_checked_at = NULL, updated_at = ? WHERE id = ? AND (website IS NULL OR website = \'\')', [$site, now_utc(), $row['id']]);
            }
            return (int) $row['id'];
        }
        $now = now_utc();
        return DB::insert('organisations', [
            'name' => mb_substr($name, 0, 200), 'slug' => $slug,
            'website' => is_string($website) ? \App\Core\Sanitizer::url($website) : null,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public static function jobSlug(array $job, int $id): string
    {
        $parts = $job['title'] . ' ' . $job['org_name'] . (!empty($job['city']) ? ' ' . $job['city'] : '');
        return slugify($parts, 150) . '-' . $id;
    }

    /** Dry run used by Admin > Sources > Test: fetch a few items and validate without saving. */
    public function test(array $source, int $limit = 5): array
    {
        $source = self::decode($source);
        $adapter = self::adapter($source['method']);
        $http = $this->http($source, $adapter);
        $logs = [];
        $items = [];
        $log = function (string $level, string $msg, array $ctx = []) use (&$logs) {
            $logs[] = strtoupper($level) . ': ' . $msg . ($ctx ? ' ' . json_encode($ctx, JSON_UNESCAPED_SLASHES) : '');
        };
        try {
            foreach ($adapter->fetch($source, $http, $log, $limit) as $item) {
                $check = JobPostingValidator::validate($item['posting']);
                $norm = $check['valid'] ? Normalizer::toJob($item['posting'], $source, $item['url'], $item['external_id'] ?? null) : null;
                $items[] = ['url' => $item['url'], 'title' => $item['posting']['title'] ?? '', 'check' => $check,
                    'location' => $norm ? trim(implode(', ', array_filter([$norm['city'], $norm['state'], $norm['country_code']]))) . ($norm['work_mode'] ? ' · ' . $norm['work_mode'] : '') : null,
                    'org' => JobPostingValidator::orgName($item['posting']), 'posted' => $item['posting']['datePosted'] ?? null];
            }
        } catch (\Throwable $e) {
            $logs[] = 'ERROR: ' . $e->getMessage();
        }
        return ['items' => $items, 'logs' => $logs];
    }

    private function log(string $level, string $message, ?int $sourceId = null, array $ctx = []): void
    {
        if ($level !== 'debug' || $this->verbose) {
            $this->out('  [' . $level . '] ' . $message . ($ctx ? ' ' . json_encode($ctx, JSON_UNESCAPED_SLASHES) : ''));
        }
        try {
            DB::insert('scraper_logs', [
                'run_id' => $this->runId ?: null, 'source_id' => $sourceId, 'level' => $level,
                'message' => mb_substr($message, 0, 1000), 'context' => $ctx ? json_encode($ctx, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                'created_at' => now_utc(),
            ]);
        } catch (\Throwable) {
        }
    }

    private function out(string $m): void
    {
        if (PHP_SAPI === 'cli' && $this->verbose !== null) {
            echo $m . PHP_EOL;
        }
    }

    private function notifyFailure(array $source, int $fails, string $error): void
    {
        $threshold = max(1, (int) setting('scraper_alert_after_failures', 3));
        $to = (string) setting('notification_email', '');
        if ($fails !== $threshold || $to === '') {
            return;
        }
        Mailer::send($to, 'Scraper source failing: ' . $source['name'],
            Mailer::template('Source needs attention', '<p>The source <strong>' . e($source['name']) . '</strong> has failed ' . $fails . ' runs in a row.</p><p>Last error: <code>' . e($error) . '</code></p><p><a href="' . e(admin_url('sources/' . $source['id'] . '/edit')) . '">Review the source</a></p>'));
    }
}
