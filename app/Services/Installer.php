<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Data\Geo;

/**
 * Installer / upgrader shared by cli/install.php and the one-time web installer (/install/<INSTALL_TOKEN>).
 * Idempotent: safe to run again after every code update.
 */
final class Installer
{
    /** @param array{admin-email?:string,admin-password?:string,admin-name?:string,demo?:bool,no-schema?:bool} $opts */
    public static function run(array $opts, callable $out): void
    {
        @set_time_limit(300);
        if (empty($opts['no-schema'])) {
            $out('Applying schema…');
            $sql = file_get_contents(BASE_PATH . '/database/schema.sql');
            // Split on semicolons at line end (schema has no procedures).
            foreach (preg_split('/;\s*\n/', (string) $sql) ?: [] as $stmt) {
                $stmt = trim(preg_replace('/^--.*$/m', '', $stmt) ?? '');
                if ($stmt !== '') {
                    DB::pdo()->exec($stmt);
                }
            }
            foreach (glob(BASE_PATH . '/database/migrations/*.sql') ?: [] as $mig) {
                $ver = basename($mig, '.sql');
                if (DB::val('SELECT 1 FROM schema_migrations WHERE version = ?', [$ver])) {
                    continue;
                }
                $out("Migration {$ver}");
                foreach (preg_split('/;\s*\n/', (string) file_get_contents($mig)) ?: [] as $stmt) {
                    $stmt = trim(preg_replace('/^--.*$/m', '', $stmt) ?? '');
                    if ($stmt !== '') {
                        DB::pdo()->exec($stmt);
                    }
                }
                DB::insert('schema_migrations', ['version' => $ver, 'applied_at' => now_utc()]);
            }
        }
        
        self::upgrade($out); // also runs with --no-schema (code updates)

        $seeds = require BASE_PATH . '/database/seeds.php';
        $now = now_utc();
        
        $out('Seeding countries…');
        foreach (Geo::COUNTRIES as $code => [$name, $region]) {
            DB::run('INSERT IGNORE INTO countries (code, name, slug, region) VALUES (?, ?, ?, ?)', [$code, $name, slugify($name), $region]);
        }
        
        $out('Seeding categories…');
        $i = 0;
        foreach ($seeds['categories'] as [$name, $slug, $icon, $kw]) {
            DB::run('INSERT IGNORE INTO categories (name, slug, kind, icon, keywords, sort_order, created_at, updated_at) VALUES (?, ?, "job", ?, ?, ?, ?, ?)', [$name, $slug, $icon, $kw, $i++, $now, $now]);
        }
        foreach ($seeds['content_categories'] as [$name, $slug]) {
            DB::run('INSERT IGNORE INTO categories (name, slug, kind, sort_order, created_at, updated_at) VALUES (?, ?, "content", ?, ?, ?)', [$name, $slug, $i++, $now, $now]);
        }
        
        $out('Seeding settings…');
        foreach ($seeds['settings'] as $k => $v) {
            DB::run('INSERT IGNORE INTO settings (k, v, updated_at) VALUES (?, ?, ?)', [$k, $v, $now]);
        }
        \App\Core\Settings::flush();
        
        $out('Seeding ad placements…');
        foreach ($seeds['ad_slots'] as [$placement, $name, $desc, $format, $pages]) {
            DB::run('INSERT IGNORE INTO ad_slots (placement, name, description, ad_format, pages, updated_at) VALUES (?, ?, ?, ?, ?, ?)', [$placement, $name, $desc, $format, $pages, $now]);
        }
        
        $out('Seeding pages…');
        foreach (require BASE_PATH . '/database/pages.php' as $slug => $p) {
            DB::run('INSERT IGNORE INTO pages (slug, title, body, seo_title, seo_description, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$slug, $p['title'], $p['body'], $p['seo_title'], $p['seo_description'], $now, $now]);
        }
        
        $out('Adding job sources that are not there yet (each keeps its on/off setting from database/sources.php)…');
        foreach (require BASE_PATH . '/database/sources.php' as $s) {
            if (!DB::val('SELECT 1 FROM sources WHERE name = ?', [$s['name']])) {
                DB::insert('sources', $s + ['created_at' => $now, 'updated_at' => $now]);
            }
        }
        
        if (!empty($opts['admin-email']) && !empty($opts['admin-password'])) {
            $email = strtolower(trim($opts['admin-email']));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('Invalid admin email.');
            }
            $hash = password_hash($opts['admin-password'], PASSWORD_DEFAULT);
            $existing = DB::val('SELECT id FROM admin_users WHERE email = ?', [$email]);
            if ($existing) {
                DB::update('admin_users', ['password_hash' => $hash, 'role' => 'super_admin', 'is_active' => 1, 'updated_at' => $now], 'id = :id', ['id' => $existing]);
                $out("Updated super admin {$email}");
            } else {
                DB::insert('admin_users', [
                    'name' => $opts['admin-name'] ?? 'Super Admin', 'email' => $email, 'password_hash' => $hash,
                    'role' => 'super_admin', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $out("Created super admin {$email}");
            }
        }
        
        if (!empty($opts['demo'])) {
            $out('Inserting demo content (flagged is_demo = 1)…');
            require BASE_PATH . '/database/demo.php';
        }
        
        DB::run('INSERT IGNORE INTO schema_migrations (version, applied_at) VALUES (?, ?)', ['000_base', $now]);
        \App\Core\Cache::flush();
        $out('Done.');
    }

    /** Raise this whenever upgrade() gains a step: the next admin visit or cron run applies it automatically. */
    public const REV = '2026-12-24-fast-logos';

    /**
     * Apply pending database upgrades once per code version, so a deploy never leaves pages failing on a
     * missing table or column (no need to remember `php cli/install.php --no-schema`). Safe to call often.
     */
    public static function ensureCurrent(): void
    {
        $marker = BASE_PATH . '/storage/locks/schema-rev';
        if (is_file($marker) && trim((string) @file_get_contents($marker)) === self::REV) {
            return;
        }
        $lock = @fopen(BASE_PATH . '/storage/locks/schema-upgrade.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return; // another request is upgrading right now
        }
        try {
            @set_time_limit(300);
            self::upgrade(static function (): void {});
            // Logos still linked from other sites are stored here (a short first pass; the cron finishes the rest).
            \App\Services\Logos\Logos::localiseRemote(microtime(true) + (PHP_SAPI === 'cli' ? 120 : 20));
            @file_put_contents($marker, self::REV, LOCK_EX);
        } catch (\Throwable $e) {
            error_log('Automatic database upgrade failed: ' . $e->getMessage());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Upgrades for databases created by an earlier version. Written in PHP (not SQL files) so they work on
     * both MySQL 8 and MariaDB, which differ on "ADD COLUMN IF NOT EXISTS".
     */
    public static function upgrade(callable $out): void
    {
        $changed = 0;
        $changed += self::addColumn('job_alerts', 'candidate_id', 'INT UNSIGNED NULL AFTER status');
        $changed += self::addColumn('admin_users', 'avatar_url', 'VARCHAR(500) NULL AFTER totp_secret'); // profile picture (the site icon when empty)
        $changed += self::addColumn('job_alerts', 'positions', 'VARCHAR(500) NULL AFTER keywords');
        $changed += self::addColumn('payments', 'candidate_id', 'INT UNSIGNED NULL AFTER alert_id');
        $changed += self::addColumn('payments', 'purpose', "VARCHAR(20) NOT NULL DEFAULT 'alert' AFTER candidate_id");
        $type = (string) DB::val("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'job_alerts' AND COLUMN_NAME = 'status'");
        if ($type !== '' && !str_contains($type, "'paused'")) {
            DB::pdo()->exec("ALTER TABLE job_alerts MODIFY status ENUM('pending_payment','active','paused','expired','cancelled') NOT NULL DEFAULT 'pending_payment'");
            $changed++;
        }
        $changed += self::addColumn('pages', 'blocks', 'MEDIUMTEXT NULL AFTER body');
        // Tenders, RFPs and expressions of interest (World Bank procurement notices).
        $otype = (string) DB::val("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'opportunities' AND COLUMN_NAME = 'type'");
        if ($otype !== '' && !str_contains($otype, "'event'")) {
            DB::pdo()->exec("ALTER TABLE opportunities MODIFY type ENUM('scheme','fellowship','scholarship','grant','tender','event') NOT NULL");
            $changed++;
        }
        foreach (['notice_type' => 'VARCHAR(60) NULL', 'reference_no' => 'VARCHAR(150) NULL', 'procurement_method' => 'VARCHAR(150) NULL',
            'country_code' => 'CHAR(2) NULL', 'region' => 'VARCHAR(60) NULL', 'external_id' => 'VARCHAR(80) NULL'] as $col => $ddl) {
            $changed += self::addColumn('opportunities', $col, $ddl . ' AFTER seo_description');
        }
        // Automatic opportunity sources (fellowships, grants, tenders, events).
        foreach (['source_id' => 'INT UNSIGNED NULL', 'last_seen_at' => 'DATETIME NULL', 'event_start' => 'DATETIME NULL', 'event_end' => 'DATETIME NULL', 'event_mode' => 'VARCHAR(20) NULL'] as $col => $ddl) {
            $changed += self::addColumn('opportunities', $col, $ddl . ' AFTER external_id');
        }
        if (!DB::val("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'opportunities' AND INDEX_NAME = 'idx_opp_ext'")) {
            DB::pdo()->exec('ALTER TABLE opportunities ADD KEY idx_opp_ext (external_id)');
            $changed++;
        }
        // Jobs saved before the title rule: "Programme Intern", "M&E Consultant" get their employment type (filters, Google job data).
        foreach (DB::all("SELECT id, title FROM jobs WHERE employment_type IS NULL OR employment_type = ''") as $jt) {
            if ($et = \App\Services\Scraper\Normalizer::titleEmploymentType((string) $jt['title'])) {
                DB::run('UPDATE jobs SET employment_type = ? WHERE id = ?', [$et, $jt['id']]);
                $changed++;
            }
        }
        // Every opportunity belongs to an organisation record, which keeps its logo for good (also without live listings).
        $changed += \App\Services\Logos\Logos::linkOpportunities(5000);
        // Logo coverage: where each logo came from, and when Wikidata was last asked.
        $changed += self::addColumn('organisations', 'logo_origin', 'VARCHAR(500) NULL AFTER logo_url');
        $changed += self::addColumn('organisations', 'logo_source', 'VARCHAR(20) NULL AFTER logo_origin');
        $changed += self::addColumn('organisations', 'wd_checked_at', 'DATETIME NULL AFTER logo_checked_at');
        // Structured job-seeker profiles (no uploaded CV files).
        $changed += self::addColumn('candidates', 'employment', 'MEDIUMTEXT NULL');
        $changed += self::addColumn('candidates', 'education_list', 'TEXT NULL');
        $changed += self::addColumn('candidates', 'certifications', 'TEXT NULL');
        $changed += self::addColumn('candidates', 'volunteering', 'TEXT NULL');
        $changed += self::addColumn('candidates', 'awards', 'TEXT NULL');
        $changed += self::addColumn('candidates', 'languages_list', 'VARCHAR(600) NULL');
        $changed += self::addColumn('candidates', 'job_prefs', 'TEXT NULL');
        $changed += self::addColumn('candidates', 'cv_url', 'VARCHAR(500) NULL');
        // Free weekly alerts (confirmed by email) beside the paid passes.
        $pt = (string) DB::val("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'job_alerts' AND COLUMN_NAME = 'plan'");
        if ($pt !== '' && !str_contains($pt, "'free'")) {
            DB::pdo()->exec("ALTER TABLE job_alerts MODIFY plan ENUM('free','weekly','monthly') NOT NULL");
            $changed++;
        }
        $st = (string) DB::val("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'job_alerts' AND COLUMN_NAME = 'status'");
        if ($st !== '' && !str_contains($st, "'unconfirmed'")) {
            DB::pdo()->exec("ALTER TABLE job_alerts MODIFY status ENUM('unconfirmed','pending_payment','active','paused','expired','cancelled') NOT NULL DEFAULT 'pending_payment'");
            $changed++;
        }
        foreach (array_filter(array_map('trim', explode(';', 'CREATE TABLE IF NOT EXISTS google_indexing (
  job_id INT UNSIGNED NOT NULL PRIMARY KEY,
  url VARCHAR(500) NOT NULL,
  notified_type ENUM(\'URL_UPDATED\',\'URL_DELETED\') NOT NULL,
  hash CHAR(32) NOT NULL DEFAULT \'\',
  ok TINYINT(1) NOT NULL DEFAULT 0,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status_code SMALLINT NULL,
  error VARCHAR(255) NULL,
  notified_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS google_indexing_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(500) NOT NULL,
  type VARCHAR(12) NOT NULL,
  status_code SMALLINT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_gil_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;'))) as $sql) {
            DB::pdo()->exec($sql);
        }
        $mt = (string) DB::val("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sources' AND COLUMN_NAME = 'method'");
        if ($mt !== '' && !str_contains($mt, "'personio'")) {
            DB::pdo()->exec("ALTER TABLE sources MODIFY method ENUM('jsonld','sitemap','greenhouse','lever','ashby','rss','reliefweb','oracle','workable','bamboohr','recruitee','personio') NOT NULL DEFAULT 'jsonld'");
            $changed++;
        }
        // SEO tables and submitted careers pages (taken from schema.sql, so both stay in step).
        foreach (preg_split('/;\s*\n/', (string) file_get_contents(BASE_PATH . '/database/schema.sql')) ?: [] as $stmt) {
            if (preg_match('/CREATE TABLE IF NOT EXISTS (seo_overrides|seo_audit|indexnow_queue|source_requests|opportunity_sources|providers)\b/', $stmt, $tm)
                && !DB::val('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$tm[1]])) {
                DB::pdo()->exec(trim(preg_replace('/^--.*$/m', '', $stmt) ?? $stmt));
                $changed++;
            }
        }
        $changed += \App\Services\Logos\Logos::migrateProviders(); // logos found for opportunity providers move onto their organisations
        $now = now_utc();
        foreach (require BASE_PATH . '/database/opportunity_sources.php' as $os) {
            if (!DB::val('SELECT 1 FROM opportunity_sources WHERE name = ?', [$os['name']])) {
                DB::insert('opportunity_sources', $os + ['created_at' => $now, 'updated_at' => $now]);
                $changed++;
            }
        }
        foreach (DB::all("SELECT id, config FROM sources WHERE method = 'sitemap' AND config LIKE '%developmentwala%' AND config LIKE '%fellowships%'") as $src) {
            $cfg = json_decode((string) $src['config'], true) ?: [];
            if (isset($cfg['url_pattern'])) {
                $cfg['url_pattern'] = str_replace('|fellowships', '', (string) $cfg['url_pattern']);
                DB::update('sources', ['config' => json_encode($cfg, JSON_UNESCAPED_SLASHES), 'updated_at' => $now], 'id = :id', ['id' => $src['id']]);
                DB::run("UPDATE jobs SET status = 'expired', updated_at = ? WHERE status = 'published' AND source_url LIKE 'https://developmentwala.org/fellowships/%'", [$now]);
                $changed++;
            }
        }
        // Global site: replace the old India-only default copy (left alone if an admin changed it).
        $changed += DB::run("UPDATE settings SET v = ? WHERE k = 'site_description' AND v = ?", ['The global job board for NGO, development and humanitarian careers: jobs, internships, fellowships, grants, tenders and events across Asia and worldwide. Updated twice daily.', "India's job board for NGO jobs, social sector careers, development sector vacancies, CSR jobs, fellowships, grants and scholarships. Updated twice daily."])->rowCount();
        $changed += DB::run("UPDATE pages SET seo_title = 'About NGO Hiring – Global Development Sector Job Board', seo_description = ?, body = REPLACE(body, ?, ?) WHERE slug = 'about' AND seo_title = ?",
            ['NGO Hiring connects people who want to build a career with purpose to NGO jobs, CSR roles, fellowships, grants, tenders and development sector opportunities across Asia and worldwide.',
             "platform built for India's social and development sector.", 'platform built for the social, development and humanitarian sector across Asia and the world.', "About NGO Hiring – India's Development Sector Job Board"])->rowCount();
        $changed += DB::run("UPDATE pages SET body = REPLACE(body, ?, ?) WHERE slug = 'terms' AND body LIKE ?",
            ['Prices are in Indian Rupees and include applicable taxes unless stated.', 'Prices are shown in Indian rupees for visitors in India and in US dollars elsewhere, and include applicable taxes unless stated.', '%Prices are in Indian Rupees%'])->rowCount();
        foreach ([['Terms of Use | NGO Hiring', 'Terms of Use for Job Seekers, Employers & Advertisers | NGO Hiring'], ['Disclaimer | NGO Hiring', 'Disclaimer: Job Listings, External Links & Ads | NGO Hiring'], ['Cookie Policy | NGO Hiring', 'Cookie Policy: Cookies We Use & Your Choices | NGO Hiring']] as [$old, $new]) {
            $changed += DB::run('UPDATE pages SET seo_title = ? WHERE seo_title = ?', [$new, $old])->rowCount();
        }
        $changed += DB::run('UPDATE pages SET seo_description = ? WHERE seo_description = ?', ['Which cookies NGO Hiring uses, why we use them, and how you can accept, refuse or delete them in your browser at any time.', 'Which cookies NGO Hiring uses and how to control them.'])->rowCount();
        // IndexNow remembers the last-modified date it announced for each URL.
        foreach (['lastmod' => 'DATETIME NULL AFTER url', 'in_sitemap' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER lastmod'] as $col => $def) {
            if (DB::val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'indexnow_queue'")
                && !DB::val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'indexnow_queue' AND COLUMN_NAME = ?", [$col])) {
                DB::pdo()->exec('ALTER TABLE indexnow_queue ADD COLUMN ' . $col . ' ' . $def);
                $changed++;
            }
        }
        // Organisation logos are found automatically; remember when each was last looked up.
        if (!DB::val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'organisations' AND COLUMN_NAME = 'logo_checked_at'")) {
            DB::pdo()->exec('ALTER TABLE organisations ADD COLUMN logo_checked_at DATETIME NULL AFTER logo_url');
            $changed++;
        }
        // Employment type stated in the description ("Employment type: Full-time") for jobs whose source data left it empty.
        foreach (DB::all("SELECT id, description FROM jobs WHERE employment_type IS NULL AND description IS NOT NULL AND status IN ('published','review','scheduled')") as $r) {
            if ($t = \App\Services\Scraper\Normalizer::statedEmploymentType((string) $r['description'])) {
                DB::run('UPDATE jobs SET employment_type = ? WHERE id = ?', [$t, $r['id']]);
                $changed++;
            }
        }
        // Fill in the social profiles and founder links once; an admin may clear them later.
        if ((string) DB::val("SELECT v FROM settings WHERE k = 'socials_seeded_v1'") !== '1') {
            $seedSet = (require BASE_PATH . '/database/seeds.php')['settings'];
            foreach (['social_whatsapp', 'social_linkedin', 'social_instagram', 'social_youtube', 'social_facebook', 'founder_linkedin_url', 'founder_profile_url'] as $k) {
                if (trim((string) DB::val('SELECT v FROM settings WHERE k = ?', [$k])) === '' && !empty($seedSet[$k])) {
                    DB::run('INSERT INTO settings (k, v, updated_at) VALUES (?, ?, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE v = VALUES(v), updated_at = VALUES(updated_at)', [$k, $seedSet[$k]]);
                    $changed++;
                }
            }
            DB::run("INSERT INTO settings (k, v, updated_at) VALUES ('socials_seeded_v1', '1', UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE v = '1'");
        }
        foreach ([
            'blocks' => 'MEDIUMTEXT NULL AFTER body_html', 'repeat_weeks' => 'TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER status', 'repeat_day' => 'TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER repeat_weeks',
            'repeat_time' => "CHAR(5) NOT NULL DEFAULT '09:00' AFTER repeat_day", 'skip_if_empty' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER repeat_time',
            'next_run_at' => 'DATETIME NULL AFTER skip_if_empty', 'last_run_at' => 'DATETIME NULL AFTER next_run_at', 'parent_id' => 'INT UNSIGNED NULL AFTER last_run_at',
        ] as $col => $ddl) {
            $changed += self::addColumn('newsletter_campaigns', $col, $ddl);
        }
        $type = (string) DB::val("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'newsletter_campaigns' AND COLUMN_NAME = 'status'");
        if ($type !== '' && !str_contains($type, "'recurring'")) {
            DB::pdo()->exec("ALTER TABLE newsletter_campaigns MODIFY status ENUM('draft','scheduled','recurring','queued','sending','sent','cancelled') NOT NULL DEFAULT 'draft'");
            $changed++;
        }
        // 23 Dec 2026: these Workday sources took India jobs only; they now take every job, worldwide. Only rows that still
        // have the original India filter are changed, so a filter an admin set by hand is kept.
        foreach ([
            'Room to Read India (Workday careers site)' => 'Room to Read (Workday careers site)',
            'PATH India (Workday careers site)' => 'PATH (Workday careers site)',
            'Gates Foundation India (Workday careers site)' => 'Gates Foundation (Workday careers site)',
            'World Vision International India (Workday careers site)' => 'World Vision International (Workday careers site)',
            'FHI 360 India (Workday careers site)' => 'FHI 360 (Workday careers site)',
        ] as $old => $new) {
            $row = DB::one('SELECT id, config FROM sources WHERE name = ?', [$old]);
            if (!$row || DB::val('SELECT 1 FROM sources WHERE name = ?', [$new])) {
                continue;
            }
            $cfg = json_decode((string) $row['config'], true) ?: [];
            if (($cfg['url_pattern'] ?? '') !== '/\/job\/[^\/]*India/') {
                continue;
            }
            unset($cfg['url_pattern']);
            DB::update('sources', ['name' => $new, 'config' => json_encode($cfg), 'updated_at' => now_utc()], 'id = :id', ['id' => $row['id']]);
            $changed++;
        }
        // 23 Dec 2026: locations such as "Remote - In the U.S." were saved as a city called "In The U.s". Re-read those cities.
        foreach (['jobs', 'job_locations'] as $tbl) {
            foreach (DB::all("SELECT id, city, country_code FROM {$tbl} WHERE city REGEXP '^(in|within|inside|from|based|located|the) '") as $r) {
                $clean = \App\Services\Scraper\LocationParser::cleanToken((string) $r['city']);
                $cc = $clean !== '' ? \App\Data\Geo::countryCode($clean) : null;
                $set = $cc ? ['city' => null, 'country_code' => $r['country_code'] ?: $cc] : ['city' => $clean !== '' ? \App\Data\Geo::normaliseCity($clean) : null];
                $set['city_slug'] = !empty($set['city']) ? slugify((string) $set['city']) : null;
                DB::update($tbl, $set, 'id = :id', ['id' => $r['id']]);
                $changed++;
            }
        }
        if ($changed) {
            $out("Upgraded {$changed} column(s) or source(s) for job seekers, spotlight, paused alerts, newsletter builder, page builder and job sources.");
        }
        DB::run('INSERT IGNORE INTO schema_migrations (version, applied_at) VALUES (?, ?)', ['002_candidates', now_utc()]);
    }

    private static function addColumn(string $table, string $column, string $ddl): int
    {
        $exists = DB::val('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column]);
        if ($exists) {
            return 0;
        }
        DB::pdo()->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$ddl}");
        return 1;
    }

    /** The web installer is available only while INSTALL_TOKEN is set in .env and the lock file is absent. */
    public static function webAllowed(string $token): bool
    {
        $t = (string) env('INSTALL_TOKEN', '');
        return strlen($t) >= 24 && hash_equals($t, $token) && !is_file(self::lockFile());
    }

    public static function lockFile(): string
    {
        return BASE_PATH . '/storage/installed.lock';
    }
}
