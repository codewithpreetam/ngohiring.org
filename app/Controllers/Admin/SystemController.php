<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Security;
use App\Core\Settings;
use App\Core\Totp;

/** Ads, team members, settings, audit log, health, profile and maintenance tools. */
final class SystemController extends Base
{
    /** Settings form definition: group => [key => [label, type, options/hint]]. */
    public const GROUPS = [
        'general' => ['General', [
            'site_name' => ['Site name', 'text'], 'site_tagline' => ['Tagline', 'text'], 'site_description' => ['Default meta description', 'textarea'],
            'announcement_text' => ['Announcement bar text (empty = hidden)', 'text'], 'announcement_url' => ['Announcement link', 'url'],
            'jobs_per_page' => ['Jobs per page', 'number'], 'maintenance_mode' => ['Maintenance mode (public site shows “back soon”; admins still see the site)', 'checkbox'], 'maintenance_message' => ['Maintenance message', 'text'],
        ]],
        'contact' => ['Contact & founder', [
            'contact_email' => ['Public contact email', 'email'], 'notification_email' => ['Admin notification email (new messages, alerts, failures)', 'email'],
            'contact_phone' => ['Phone / WhatsApp', 'text'], 'contact_address' => ['Address', 'textarea'],
            'founder_name' => ['Founder name', 'text'], 'founder_title' => ['Founder title', 'text'],
            'founder_topmate_url' => ['Founder Topmate booking link', 'url'], 'founder_linkedin_url' => ['Founder LinkedIn profile URL', 'url'], 'founder_profile_url' => ['Founder profile page (linked from his name)', 'url'],
        ]],
        'social' => ['Social links', [
            'social_linkedin' => ['LinkedIn page', 'url'], 'social_twitter' => ['X / Twitter', 'url'], 'social_instagram' => ['Instagram', 'url'], 'social_facebook' => ['Facebook', 'url'],
            'social_youtube' => ['YouTube', 'url'], 'social_whatsapp' => ['WhatsApp channel', 'url'], 'social_telegram' => ['Telegram channel', 'url'],
        ]],
        'seo' => ['SEO & analytics', [
            'default_og_image' => ['Default social share image URL', 'url'], 'gsc_verification' => ['Google Search Console verification code (content value only)', 'text'],
            'bing_verification' => ['Bing Webmaster verification code', 'text'], 'ga4_measurement_id' => ['Google Analytics 4 measurement ID (G-XXXX)', 'text'],
            'seo_brand' => ['Brand added to page titles (“… | NGOHiring”)', 'text'],
            'landing_min_jobs' => ['Minimum live jobs before a city, state, country, category or job-type page is indexed (default 3)', 'number'],
            'landing_min_jobs_combo' => ['Minimum live jobs before a combination page is indexed, e.g. “M&E jobs in Delhi” (default 5)', 'number'],
            'seo_index_pagination' => ['Let search engines index page 2, 3… of listings (normally off)', 'checkbox'],
            'seo_gone_after_days' => ['Closed jobs answer “410 Gone” after this many days (default 60; 0 = never)', 'number'],
            'seo_allow_ai_crawlers' => ['Let AI assistants read public pages (ChatGPT, Claude, Perplexity, Gemini, Copilot…)', 'checkbox'],
            'indexnow_enabled' => ['Tell Bing, Yandex and other IndexNow search engines instantly about new, changed and removed pages', 'checkbox'],
            'google_indexing_enabled' => ['Tell Google instantly when jobs are added, changed or closed (Google Indexing API)', 'checkbox'],
            'google_indexing_key' => ['Google service-account key (paste the whole .json file; stored encrypted)', 'secret'],
            'google_indexing_daily_quota' => ['Most notifications per 24 hours (Google allows 200 by default)', 'number'],
        ]],
        'email' => ['Email delivery', [
            'mail_provider' => ['Email provider', 'select', ['auto' => 'Automatic (Resend if a key is set, otherwise SMTP)', 'smtp' => 'SMTP (Hostinger mailbox)', 'resend' => 'Resend API', 'phpmail' => 'PHP mail()']],
            'mail_from_email' => ['From email (must be on a domain verified with your provider)', 'email'], 'mail_from_name' => ['From name', 'text'],
            'mail_reply_to' => ['Reply-to email (optional)', 'email'],
            'resend_api_key' => ['Resend API key (re_…, stored encrypted) — get one at resend.com and verify ngohiring.org', 'password'],
            'smtp_host' => ['SMTP host (e.g. smtp.hostinger.com)', 'text'], 'smtp_port' => ['SMTP port (465 SSL / 587 TLS)', 'number'],
            'smtp_encryption' => ['Encryption', 'select', ['ssl' => 'SSL', 'tls' => 'STARTTLS', 'none' => 'None']],
            'smtp_username' => ['SMTP username', 'text'], 'smtp_password' => ['SMTP password (stored encrypted)', 'password'],
        ]],
        'payments' => ['Payments & alerts', [
            'alerts_enabled' => ['Accept paid alert sign-ups', 'checkbox'], 'alerts_price_weekly' => ['Weekly pass price in India (₹)', 'number'], 'alerts_price_monthly' => ['Monthly pass price in India (₹)', 'number'],
            'alerts_price_weekly_usd' => ['Weekly pass price outside India (US$, default 3)', 'number'], 'alerts_price_monthly_usd' => ['Monthly pass price outside India (US$, default 9)', 'number'],
            'alerts_price_weekly_usd_low' => ['Weekly pass, reduced price for lower-income countries (US$, default 1.50)', 'number'], 'alerts_price_monthly_usd_low' => ['Monthly pass, reduced price for lower-income countries (US$, default 5)', 'number'],
            'reduced_price_countries' => ['Countries that get the reduced price (2-letter codes, comma-separated; default: World Bank low and lower-middle income countries)', 'textarea'],
            'fx_inr_per_usd' => ['Rupees per US dollar, used only to compare salaries in the job filter (default 85.5)', 'number'],
            'razorpay_key_id' => ['Razorpay Key ID (rzp_live_… or rzp_test_…)', 'text'], 'razorpay_key_secret' => ['Razorpay Key Secret (stored encrypted)', 'password'],
            'razorpay_webhook_secret' => ['Razorpay webhook secret (stored encrypted)', 'password'],
        ]],
        'sources' => ['Job sources', [
            'tenders_import' => ['Import open tenders, RFPs and EOIs from the World Bank every 6 hours', 'checkbox'],
            'reliefweb_appname' => ['ReliefWeb appname: free, request it at apidoc.reliefweb.int (one value switches on every ReliefWeb source: Asia, Africa, worldwide)', 'text'],
        ]],
        'accounts' => ['Job seekers & sign-in', [
            'auth_require_login_to_apply' => ['Require sign-in before “Apply” (job details stay public for Google)', 'checkbox'],
            'google_client_id' => ['Google OAuth Client ID (…apps.googleusercontent.com)', 'text'],
            'google_client_secret' => ['Google OAuth Client secret (stored encrypted)', 'password'],
            'spotlight_price' => ['Profile Spotlight price in India (₹)', 'number'], 'spotlight_price_usd' => ['Profile Spotlight price outside India (US$, default 15)', 'number'], 'spotlight_price_usd_low' => ['Profile Spotlight, reduced price for lower-income countries (US$, default 8)', 'number'], 'spotlight_days' => ['Profile Spotlight duration (days)', 'number'],
            'spotlight_indexable' => ['Let search engines index spotlight profile pages', 'checkbox'],
            'alerts_auto_send' => ['Send alert digests automatically (hourly cron)', 'checkbox'],
        ]],
        'newsletter' => ['Newsletter', [
            'newsletter_double_optin' => ['Require email confirmation (double opt-in)', 'checkbox'], 'newsletter_batch_size' => ['Emails per batch (per mail cron run)', 'number'],
        ]],
        'scraper' => ['Scraper & expiry', [
            'scraper_auto_publish' => ['Auto-publish valid jobs (sources can override)', 'checkbox'], 'scraper_time_budget' => ['Max seconds per run', 'number'],
            'scraper_alert_after_failures' => ['Email admin after N consecutive source failures', 'number'], 'expiry_no_deadline_days' => ['Expire jobs without a deadline after N days', 'number'],
        ]],
    ];

    /** Shown (and so saved) when a setting has never been set, so saving a tab never switches a default off. */
    private const DEFAULTS = [
        'seo_brand' => 'NGOHiring', 'landing_min_jobs' => '3', 'landing_min_jobs_combo' => '5', 'seo_gone_after_days' => '60',
        'seo_allow_ai_crawlers' => '1', 'google_indexing_daily_quota' => '190',
        'alerts_price_weekly' => '49', 'alerts_price_monthly' => '149', 'alerts_price_weekly_usd' => '3', 'alerts_price_monthly_usd' => '9',
        'spotlight_price' => '499', 'spotlight_price_usd' => '15', 'fx_inr_per_usd' => '85.5',
        'alerts_price_weekly_usd_low' => '1.5', 'alerts_price_monthly_usd_low' => '5', 'spotlight_price_usd_low' => '8',
        'reduced_price_countries' => \App\Services\Pricing::LOW_DEFAULT,
    ];

    /* ---------- Ads ---------- */

    public function ads(): void
    {
        $this->auth('ads');
        $this->view('ads', ['slots' => DB::all('SELECT * FROM ad_slots ORDER BY id'), 'pageTypes' => ['all' => 'All pages', 'home' => 'Home', 'listing' => 'Listings', 'detail' => 'Job/opportunity detail', 'article' => 'Blog/news articles', 'page' => 'Other pages']], 'Ads & AdSense');
    }

    public function adsSave(): void
    {
        $this->auth('ads');
        $client = Request::str('adsense_client', 40);
        if ($client !== '' && !preg_match('/^ca-pub-\d{10,20}$/', $client)) {
            $this->done('AdSense publisher ID must look like ca-pub-1234567890123456.', admin_url('ads'), 'error');
        }
        Settings::set('ads_enabled', Request::int('ads_enabled') ? '1' : '0');
        Settings::set('adsense_client', $client);
        Settings::set('adsense_auto_ads', Request::int('adsense_auto_ads') ? '1' : '0');
        Settings::set('ads_infeed_every', (string) max(3, min(20, Request::int('ads_infeed_every', 6))));
        Settings::set('ads_label', Request::str('ads_label', 40) ?: 'Advertisement');
        Settings::set('ads_excluded_paths', Request::text('ads_excluded_paths', 2000));
        Settings::set('ads_txt_extra', Request::text('ads_txt_extra', 5000));
        foreach ((array) ($_POST['slot'] ?? []) as $id => $s) {
            if (!is_array($s)) {
                continue;
            }
            $pages = array_values(array_intersect((array) ($s['pages'] ?? ['all']), ['all', 'home', 'listing', 'detail', 'article', 'page']));
            DB::update('ad_slots', [
                'enabled' => !empty($s['enabled']) ? 1 : 0,
                'ad_type' => ($s['ad_type'] ?? '') === 'custom' ? 'custom' : 'adsense',
                'adsense_slot' => preg_replace('/\D/', '', (string) ($s['adsense_slot'] ?? '')) ?: null,
                'ad_format' => in_array($s['ad_format'] ?? '', ['auto', 'fluid', 'rectangle', 'horizontal', 'vertical', 'in-article'], true) ? $s['ad_format'] : 'auto',
                'custom_html' => mb_substr((string) ($s['custom_html'] ?? ''), 0, 20000) ?: null,
                'pages' => implode(',', $pages ?: ['all']),
                'device' => in_array($s['device'] ?? '', ['all', 'desktop', 'mobile'], true) ? $s['device'] : 'all',
                'updated_at' => now_utc(),
            ], 'id = :id', ['id' => (int) $id]);
        }
        Settings::flush();
        Audit::log('ads.update');
        $this->done('Ad settings saved.', admin_url('ads'));
    }

    /* ---------- Users ---------- */

    public function users(): void
    {
        $this->auth('users');
        $this->view('users/index', ['users' => DB::all('SELECT id, name, email, role, is_active, last_login_at, totp_secret IS NOT NULL has2fa, locked_until, created_at FROM admin_users ORDER BY is_active DESC, name')], 'Team members');
    }

    public function userEdit(array $p): void
    {
        $this->auth('users');
        $u = ($p['id'] ?? 'new') === 'new' ? ['id' => 0, 'name' => '', 'email' => '', 'role' => 'editor', 'is_active' => 1] : DB::one('SELECT id, name, email, role, is_active, totp_secret IS NOT NULL has2fa FROM admin_users WHERE id = ?', [(int) $p['id']]);
        if (!$u) {
            abort(404);
        }
        $this->view('users/form', ['u' => $u], $u['id'] ? 'Edit team member' : 'Add team member');
    }

    public function userSave(): void
    {
        $me = $this->auth('users');
        $id = Request::int('id');
        $email = strtolower(Request::str('email', 190));
        $role = Request::str('role', 20);
        $back = $id ? admin_url('users/' . $id . '/edit') : admin_url('users/new');
        if (!Security::validEmail($email) || Request::str('name', 120) === '' || !isset(Auth::ROLES[$role])) {
            $this->done('Name, a valid email and role are required.', $back, 'error');
        }
        if (DB::val('SELECT 1 FROM admin_users WHERE email = ? AND id <> ?', [$email, $id])) {
            $this->done('Another team member already uses that email.', $back, 'error');
        }
        $pw = (string) ($_POST['password'] ?? '');
        if ((!$id || $pw !== '') && !self::strongEnough($pw)) {
            $this->done('Password must be at least 10 characters and include letters and numbers.', $back, 'error');
        }
        if ($id === (int) $me['id'] && ($role !== 'super_admin' || !Request::int('is_active'))) {
            $this->done('You cannot remove your own Super Administrator access.', $back, 'error');
        }
        $data = ['name' => Request::str('name', 120), 'email' => $email, 'role' => $role, 'is_active' => Request::int('is_active') ? 1 : 0, 'updated_at' => now_utc()];
        if ($pw !== '') {
            $data['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        if ($id) {
            $old = DB::one('SELECT * FROM admin_users WHERE id = ?', [$id]);
            if ($pw !== '' || $old['role'] !== $role || !$data['is_active']) {
                $data['session_version'] = (int) $old['session_version'] + 1; // sign out existing sessions
            }
            DB::update('admin_users', $data, 'id = :id', ['id' => $id]);
        } else {
            $id = DB::insert('admin_users', $data + ['created_by' => $me['id'], 'created_at' => now_utc()]);
            if (Request::int('send_invite')) {
                Mailer::send($email, 'You have been added to ' . setting('site_name', 'NGO Hiring') . ' admin', Mailer::template('Welcome, ' . $data['name'] . '!',
                    '<p>' . e($me['name']) . ' added you as <strong>' . e(Auth::ROLES[$role]) . '</strong>.</p><p>Sign in at <a href="' . e(admin_url()) . '">' . e(admin_url()) . '</a> with this email. Your temporary password will be shared with you separately — please change it after signing in.</p>'));
            }
        }
        Audit::log('user.save', 'admin_user', $id, ['role' => $role, 'active' => $data['is_active']]);
        $this->done('Team member saved.', admin_url('users'));
    }

    public function userAction(array $p): void
    {
        $me = $this->auth('users');
        $id = (int) $p['id'];
        $action = Request::str('action', 20);
        if ($id === (int) $me['id'] && $action !== 'reset_2fa') {
            $this->done('Use your profile page to manage your own account.', admin_url('users'), 'error');
        }
        match ($action) {
            'reset_2fa' => DB::run('UPDATE admin_users SET totp_secret = NULL, session_version = session_version + 1 WHERE id = ?', [$id]),
            'unlock' => DB::run('UPDATE admin_users SET locked_until = NULL, failed_attempts = 0 WHERE id = ?', [$id]),
            'logout' => DB::run('UPDATE admin_users SET session_version = session_version + 1 WHERE id = ?', [$id]),
            'delete' => DB::run('UPDATE admin_users SET is_active = 0, session_version = session_version + 1 WHERE id = ?', [$id]),
            default => null,
        };
        Audit::log('user.' . $action, 'admin_user', $id);
        $this->done('Done.', admin_url('users'));
    }

    public static function strongEnough(string $pw): bool
    {
        return strlen($pw) >= 10 && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw) && !in_array(strtolower($pw), ['password123', '1234567890', 'qwerty12345'], true);
    }

    /* ---------- Settings ---------- */

    public function settings(): void
    {
        $this->auth('settings');
        $tab = $this->q('tab', array_keys(self::GROUPS)) ?: 'general';
        $values = [];
        foreach (self::GROUPS[$tab][1] as $k => $_) {
            $values[$k] = Settings::isSecret($k) ? (setting($k, '') !== '' ? '••••••••' : '') : (string) setting($k, self::DEFAULTS[$k] ?? '');
        }
        $this->view('settings', ['tab' => $tab, 'groups' => self::GROUPS, 'values' => $values], 'Settings');
    }

    public function settingsSave(): void
    {
        $this->auth('settings');
        $tab = Request::str('tab', 20);
        if (!isset(self::GROUPS[$tab])) {
            abort(404);
        }
        foreach (self::GROUPS[$tab][1] as $k => [$label, $type]) {
            $v = $_POST[$k] ?? '';
            $v = is_string($v) ? trim($v) : '';
            if ($type === 'secret') {
                $v = is_string($_POST[$k] ?? null) ? trim((string) $_POST[$k]) : '';
                if ($v === '') {
                    if (!empty($_POST[$k . '_clear'])) {
                        Settings::set($k, '');
                    }
                    continue;
                }
                if ($k === 'google_indexing_key' && ($err = \App\Services\GoogleIndexing::checkKey($v)) !== null) {
                    $this->done($err, admin_url('settings?tab=' . $tab), 'error');
                }
                Settings::set($k, mb_substr($v, 0, 20000));
                continue;
            }
            if ($type === 'password') {
                if ($v === '' || $v === '••••••••') {
                    if (!empty($_POST[$k . '_clear'])) {
                        Settings::set($k, '');
                    }
                    continue;
                }
            } elseif ($type === 'checkbox') {
                $v = $v === '1' ? '1' : '0';
            } elseif ($type === 'number') {
                $v = is_numeric($v) ? (string) (0 + $v) : '';
            } elseif ($type === 'url') {
                $v = $v === '' ? '' : (string) \App\Core\Sanitizer::url($v);
            } elseif ($type === 'email') {
                $v = $v === '' || Security::validEmail($v) ? $v : '';
            } else {
                $v = mb_substr(strip_tags($v), 0, 2000);
            }
            Settings::set($k, $v);
        }
        if ($tab === 'seo' && setting('indexnow_enabled', '0') === '1' && \App\Services\IndexNow::key() === '') {
            Settings::set('indexnow_key', \App\Services\IndexNow::newKey()); // public by design: served at /indexnow-key.txt
        }
        Settings::flush();
        \App\Core\Cache::flush();
        Audit::log('settings.update', null, null, ['group' => $tab]);
        $this->done('Settings saved.', admin_url('settings?tab=' . $tab));
    }

    public function testEmail(): void
    {
        $me = $this->auth('settings');
        $to = Security::validEmail(Request::str('to', 190)) ? Request::str('to', 190) : $me['email'];
        $ok = Mailer::send($to, 'Test email from ' . setting('site_name', 'NGO Hiring'), Mailer::template('It works!', '<p>Your email settings are working. Sent ' . e(format_date(now_utc(), 'j M Y H:i')) . ' IST.</p>'));
        $this->done($ok ? 'Test email sent to ' . $to . '.' : 'Sending failed: ' . (Mailer::$lastError ?: 'unknown error') . (env('MAIL_DRIVER') === 'log' ? ' (MAIL_DRIVER=log writes to storage/logs/mail.log)' : ''), admin_url('settings?tab=email'), $ok ? 'success' : 'error');
    }

    public function indexingTest(): void
    {
        $this->auth('settings');
        $err = \App\Services\GoogleIndexing::test();
        $this->done($err === null ? 'Connected: Google accepted the service-account key.' : 'Google sign-in failed: ' . $err, admin_url('settings?tab=seo'), $err === null ? 'success' : 'error');
    }

    public function indexingRun(): void
    {
        $this->auth('settings');
        $r = \App\Services\GoogleIndexing::sync(100);
        if ($r['skipped']) {
            $this->done('Nothing sent: ' . $r['skipped'] . '.', admin_url('settings?tab=seo'), 'error');
        }
        \App\Core\Audit::log('seo.indexing_run', null, null, $r);
        $this->done("Sent to Google: {$r['updated']} new/updated, {$r['deleted']} removed" . ($r['failed'] ? ", {$r['failed']} failed" : '') . ($r['waiting'] ? ", {$r['waiting']} waiting for tomorrow's quota" : '') . '.', admin_url('settings?tab=seo'), $r['failed'] ? 'error' : 'success');
    }

    /* ---------- Audit / health ---------- */

    public function audit(): void
    {
        $this->auth('logs');
        $q = $this->q('q');
        $admin = (int) $this->q('admin');
        $w = ['1=1'];
        $p = [];
        if ($q !== '') {
            $w[] = '(l.action LIKE :q OR l.entity_type LIKE :q2)';
            $p += ['q' => "%{$q}%", 'q2' => "%{$q}%"];
        }
        if ($admin) {
            $w[] = 'l.admin_id = :a';
            $p['a'] = $admin;
        }
        $where = implode(' AND ', $w);
        $pg = $this->paginate("SELECT COUNT(*) FROM admin_activity_logs l WHERE {$where}", $p, 50);
        $rows = DB::all("SELECT l.*, a.name FROM admin_activity_logs l LEFT JOIN admin_users a ON a.id = l.admin_id WHERE {$where} ORDER BY l.id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $this->view('audit', ['rows' => $rows, 'pg' => $pg, 'q' => $q, 'admin' => $admin, 'admins' => DB::all('SELECT id, name FROM admin_users ORDER BY name')], 'Audit log');
    }

    public function health(): void
    {
        $this->auth('logs');
        $checks = [];
        $checks[] = ['PHP version ≥ 8.3', version_compare(PHP_VERSION, '8.3.0', '>='), PHP_VERSION];
        foreach (['pdo_mysql', 'curl', 'mbstring', 'openssl', 'sodium', 'fileinfo', 'gd', 'intl', 'dom', 'json'] as $ext) {
            $checks[] = ['Extension: ' . $ext, extension_loaded($ext), extension_loaded($ext) ? 'loaded' : 'missing'];
        }
        $checks[] = ['GD WebP support', function_exists('imagewebp'), function_exists('imagewebp') ? 'yes' : 'no'];
        foreach (['storage/cache', 'storage/logs', 'storage/sessions', 'public/uploads'] as $d) {
            $checks[] = ['Writable: ' . $d, is_writable(BASE_PATH . '/' . $d), is_writable(BASE_PATH . '/' . $d) ? 'ok' : 'not writable'];
        }
        $checks[] = ['APP_ENV is production', env('APP_ENV') === 'production', (string) env('APP_ENV')];
        $checks[] = ['APP_DEBUG is off', !filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN), filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN) ? 'on' : 'off'];
        $checks[] = ['APP_KEY set (32+ bytes)', strlen((string) env('APP_KEY', '')) >= 40, strlen((string) env('APP_KEY', '')) >= 40 ? 'ok' : 'missing/short'];
        $checks[] = ['HTTPS', \App\Core\Request::isHttps(), \App\Core\Request::isHttps() ? 'yes' : 'no (enable SSL on Hostinger)'];
        $checks[] = ['.env not publicly readable', !is_file(BASE_PATH . '/public/.env'), 'outside web root'];
        $cron = is_file(BASE_PATH . '/storage/cache/last-cron-run') ? (string) file_get_contents(BASE_PATH . '/storage/cache/last-cron-run') : '';
        $cronAge = $cron ? time() - (int) strtotime(trim($cron) . ' UTC') : null;
        $checks[] = ['Scraper cron ran in last 13 hours', $cronAge !== null && $cronAge < 13 * 3600, $cron ? 'last ' . format_date(trim($cron), 'j M H:i') . ' IST' : 'never'];
        $mail = is_file(BASE_PATH . '/storage/cache/last-mail-run') ? (string) file_get_contents(BASE_PATH . '/storage/cache/last-mail-run') : '';
        $checks[] = ['Mail cron ran in last 2 hours', $mail && time() - (int) strtotime(trim($mail) . ' UTC') < 7200, $mail ? 'last ' . format_date(trim($mail), 'j M H:i') . ' IST' : 'never'];
        $checks[] = ['SMTP configured', setting('smtp_host', '') !== '' || env('MAIL_DRIVER') === 'log', setting('smtp_host', '') ?: (env('MAIL_DRIVER') === 'log' ? 'log driver' : 'using PHP mail()')];
        $checks[] = ['Razorpay configured', \App\Services\Razorpay::configured(), \App\Services\Razorpay::configured() ? 'yes' : 'manual payments only'];
        $checks[] = ['No super admin uses a weak password', empty($_SESSION['weak_password']), empty($_SESSION['weak_password']) ? 'ok' : 'change your password'];
        $checks[] = ['Two-factor enabled for you', !empty($this->me['totp_secret']), !empty($this->me['totp_secret']) ? 'yes' : 'no'];
        $db = DB::one('SELECT VERSION() v');
        $sizes = DB::all("SELECT table_name t, table_rows r, ROUND((data_length + index_length)/1024/1024, 2) mb FROM information_schema.tables WHERE table_schema = DATABASE() ORDER BY (data_length + index_length) DESC LIMIT 12");
        $errors = is_file(BASE_PATH . '/storage/logs/php-error.log') ? array_slice(file(BASE_PATH . '/storage/logs/php-error.log', FILE_IGNORE_NEW_LINES) ?: [], -30) : [];
        $this->view('health', ['checks' => $checks, 'db' => $db['v'] ?? '', 'sizes' => $sizes, 'errors' => $errors], 'System health');
    }

    /* ---------- Profile ---------- */

    public function profile(): void
    {
        $me = $this->auth();
        $secret = $_SESSION['new_totp'] ?? null;
        if (isset($_GET['setup2fa']) && empty($me['totp_secret'])) {
            $secret = $_SESSION['new_totp'] = Totp::secret();
        }
        $this->view('profile', ['secret' => $secret, 'uri' => $secret ? Totp::uri($secret, $me['email']) : null, 'weak' => !empty($_SESSION['weak_password'])], 'My profile');
    }

    public function profileSave(): void
    {
        $me = $this->auth();
        $action = Request::str('action', 20);
        if ($action === 'password') {
            $cur = (string) ($_POST['current'] ?? '');
            $new = (string) ($_POST['new'] ?? '');
            if (!password_verify($cur, $me['password_hash'])) {
                $this->done('Your current password is incorrect.', admin_url('profile'), 'error');
            }
            if (!self::strongEnough($new) || $new !== ($_POST['confirm'] ?? '')) {
                $this->done('New password must match the confirmation, be 10+ characters and include letters and numbers.', admin_url('profile'), 'error');
            }
            $sv = (int) $me['session_version'] + 1;
            DB::update('admin_users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'session_version' => $sv, 'updated_at' => now_utc()], 'id = :id', ['id' => $me['id']]);
            $_SESSION['admin_sv'] = $sv;
            unset($_SESSION['weak_password']);
            Audit::log('profile.password');
            $this->done('Password changed. Other sessions were signed out.', admin_url('profile'));
        }
        if ($action === 'enable2fa') {
            $secret = $_SESSION['new_totp'] ?? '';
            if ($secret === '' || !Totp::verify($secret, preg_replace('/\D/', '', Request::str('code', 10)))) {
                $this->done('The code did not match. Scan the QR / key again and enter the current 6-digit code.', admin_url('profile?setup2fa=1'), 'error');
            }
            DB::update('admin_users', ['totp_secret' => Security::encrypt($secret), 'updated_at' => now_utc()], 'id = :id', ['id' => $me['id']]);
            unset($_SESSION['new_totp']);
            Audit::log('profile.2fa_enabled');
            $this->done('Two-factor authentication is on.', admin_url('profile'));
        }
        if ($action === 'disable2fa') {
            if (!password_verify((string) ($_POST['current'] ?? ''), $me['password_hash'])) {
                $this->done('Enter your password to turn off two-factor authentication.', admin_url('profile'), 'error');
            }
            DB::update('admin_users', ['totp_secret' => null, 'updated_at' => now_utc()], 'id = :id', ['id' => $me['id']]);
            Audit::log('profile.2fa_disabled');
            $this->done('Two-factor authentication turned off.', admin_url('profile'));
        }
        if ($action === 'avatar') {
            $old = (string) ($me['avatar_url'] ?? '');
            if (Request::str('remove', 2) === '1') {
                \App\Services\Logos\LogoCache::forget($old ?: null);
                DB::update('admin_users', ['avatar_url' => null, 'updated_at' => now_utc()], 'id = :id', ['id' => $me['id']]);
                $this->done('Picture removed. The site icon shows instead.', admin_url('profile'));
            }
            $f = $_FILES['avatar'] ?? null;
            $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
            if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || !in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true) || $f['size'] > 4 * 1048576) {
                $this->done('Choose a PNG, JPG, WebP or GIF image under 4 MB.', admin_url('profile'), 'error');
            }
            $path = \App\Services\Logos\LogoCache::fromBytes((string) file_get_contents($f['tmp_name']), 'admin-' . $me['id']);
            if (!$path) {
                $this->done('That image could not be used (too small, or blank). Try another one, at least 40 pixels wide.', admin_url('profile'), 'error');
            }
            if ($old !== $path) {
                \App\Services\Logos\LogoCache::forget($old ?: null);
            }
            DB::update('admin_users', ['avatar_url' => $path, 'updated_at' => now_utc()], 'id = :id', ['id' => $me['id']]);
            Audit::log('profile.avatar');
            $this->done('Profile picture saved.', admin_url('profile'));
        }
        if ($action === 'details') {
            DB::update('admin_users', ['name' => Request::str('name', 120) ?: $me['name'], 'updated_at' => now_utc()], 'id = :id', ['id' => $me['id']]);
            $this->done('Profile updated.', admin_url('profile'));
        }
        $this->done('Unknown action.', admin_url('profile'), 'error');
    }

    /* ---------- Tools ---------- */

    public function tools(): void
    {
        $this->auth('settings');
        $action = Request::str('action', 30);
        if ($action === 'flush_cache') {
            Settings::flush();
            foreach (glob(BASE_PATH . '/storage/cache/*.php') ?: [] as $f) {
                @unlink($f);
            }
            Audit::log('tools.flush_cache');
            $this->done('Caches cleared.', back_url(admin_url('health')));
        }
        if ($action === 'delete_demo') {
            $this->auth('content.delete');
            $n = 0;
            DB::tx(function () use (&$n) {
                $ids = DB::col('SELECT id FROM jobs WHERE is_demo = 1');
                if ($ids) {
                    $p = [];
                    $in = DB::in('id', $ids, $p);
                    foreach (['job_categories', 'job_locations', 'job_skills', 'job_sources', 'job_reports'] as $t) {
                        DB::run("DELETE FROM {$t} WHERE job_id IN {$in}", $p);
                    }
                    DB::run("DELETE FROM jobs WHERE id IN {$in}", $p);
                }
                $n += count($ids);
                $n += DB::run('DELETE FROM opportunities WHERE is_demo = 1')->rowCount();
                $n += DB::run('DELETE FROM posts WHERE is_demo = 1')->rowCount();
                $n += DB::run('DELETE FROM organisations WHERE is_demo = 1 AND id NOT IN (SELECT organisation_id FROM jobs WHERE organisation_id IS NOT NULL)')->rowCount();
            });
            Audit::log('tools.delete_demo', null, null, ['deleted' => $n]);
            $this->done("Deleted {$n} sample item(s).", back_url(admin_url('dashboard')));
        }
        $this->done('Unknown tool.', admin_url('dashboard'), 'error');
    }
}
