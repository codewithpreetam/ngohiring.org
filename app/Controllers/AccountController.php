<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\CandidateAuth;
use App\Core\Csrf;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Sanitizer;
use App\Core\Security;
use App\Core\Session;
use App\Core\Uploader;
use App\Services\AlertService;
use App\Services\CandidateService as CS;
use App\Services\GoogleAuth;
use App\Services\JobQuery;
use App\Services\Razorpay;

/** Job-seeker sign-up / sign-in (email + Google) and the candidate dashboard. */
final class AccountController extends Controller
{
    private const NOINDEX = 'noindex,nofollow';

    /* =========================================================
     * Authentication
     * ========================================================= */

    public function login(): void
    {
        if (CandidateAuth::user()) {
            redirect(CandidateAuth::safeNext($_GET['next'] ?? null));
        }
        Session::start();
        $this->render('account/login', ['seo' => ['title' => 'Sign in to NGO Hiring', 'description' => 'Sign in with Google or email to apply for NGO jobs, save jobs and get personalised job suggestions.', 'robots' => self::NOINDEX],
            'next' => (string) ($_GET['next'] ?? ''), 'google' => GoogleAuth::configured(), 'tab' => 'login'], 'page');
    }

    public function register(): void
    {
        if (CandidateAuth::user()) {
            redirect(url('account'));
        }
        Session::start();
        $this->render('account/login', ['seo' => ['title' => 'Create your free job seeker account', 'description' => 'Join NGO Hiring free: apply to NGO and development sector jobs, save jobs, get suggestions matched to your profile.', 'robots' => self::NOINDEX],
            'next' => (string) ($_GET['next'] ?? ''), 'google' => GoogleAuth::configured(), 'tab' => 'register'], 'page');
    }

    public function doLogin(): void
    {
        Session::start();
        Csrf::verify();
        $next = Request::str('next', 300);
        if (!Security::rateLimit('cand-login:' . Request::ipHash(), 20, 900)) {
            Security::tooMany();
        }
        $email = strtolower(Request::str('email', 190));
        $pw = (string) ($_POST['password'] ?? '');
        $u = DB::one('SELECT * FROM candidates WHERE email = ?', [$email]);
        $back = url('login', ['next' => $next]);
        if ($u && $u['locked_until'] && strtotime($u['locked_until'] . ' UTC') > time()) {
            flash('error', 'Too many attempts. Please wait 15 minutes or reset your password.');
            redirect($back);
        }
        $ok = $u && $u['password_hash'] && password_verify($pw, $u['password_hash']);
        if (!$u) {
            password_verify($pw, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        }
        if (!$ok) {
            if ($u) {
                $fails = (int) $u['failed_attempts'] + 1;
                DB::update('candidates', ['failed_attempts' => $fails, 'locked_until' => $fails >= 5 ? gmdate('Y-m-d H:i:s', time() + 900) : null], 'id = :id', ['id' => $u['id']]);
            }
            flash('error', $u && !$u['password_hash'] ? 'This account uses Google sign-in. Click “Continue with Google”, or reset your password to add one.' : 'Email or password is incorrect.');
            redirect($back);
        }
        if (!(int) $u['is_active']) {
            flash('error', 'This account has been deactivated. Please contact us.');
            redirect($back);
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('candidates', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)], 'id = :id', ['id' => $u['id']]);
        }
        CandidateAuth::login($u, true);
        flash('success', 'Welcome back, ' . strtok($u['name'], ' ') . '!');
        redirect(CandidateAuth::safeNext($next));
    }

    public function doRegister(): void
    {
        Session::start();
        Csrf::verify();
        $next = Request::str('next', 300);
        $back = url('register', ['next' => $next]);
        if (!Security::rateLimit('cand-reg:' . Request::ipHash(), 6, 3600)) {
            Security::tooMany();
        }
        if (Request::str('website', 100) !== '') { // honeypot
            redirect(url('/'));
        }
        $name = trim(strip_tags(Request::str('name', 120)));
        $email = strtolower(Request::str('email', 190));
        $pw = (string) ($_POST['password'] ?? '');
        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if (!Security::validEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
            $errors[] = 'Use a password of at least 8 characters with letters and numbers.';
        }
        if (!Request::int('terms')) {
            $errors[] = 'Please accept the terms and privacy policy.';
        }
        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect($back);
        }
        $existing = DB::one('SELECT id FROM candidates WHERE email = ?', [$email]);
        if ($existing) {
            flash('error', 'An account with this email already exists. Sign in, or use “Forgot password”.');
            redirect(url('login', ['next' => $next]));
        }
        $id = DB::insert('candidates', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
            'marketing_opt_in' => Request::int('newsletter') ? 1 : 0, 'ip_hash' => Request::ipHash(), 'created_at' => now_utc(), 'updated_at' => now_utc()]);
        DB::update('candidates', ['slug' => CS::uniqueSlug($name, $id)], 'id = :id', ['id' => $id]);
        $u = DB::one('SELECT * FROM candidates WHERE id = ?', [$id]);
        if (Request::int('newsletter')) {
            DB::run("INSERT IGNORE INTO newsletter_subscribers (email, name, status, token, source, confirmed_at, created_at, updated_at) VALUES (?, ?, 'subscribed', ?, 'signup', UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())",
                [$email, $name, \App\Services\NewsletterService::token()]);
        }
        CS::sendVerification($u);
        CandidateAuth::login($u, true);
        flash('success', 'Your account is ready! We sent a confirmation link to ' . $email . '.');
        redirect(CandidateAuth::safeNext($next ?: '/account/profile?welcome=1'));
    }

    public function logout(): void
    {
        Session::start();
        Csrf::verify();
        CandidateAuth::logout();
        flash('success', 'You have signed out.');
        redirect(url('/'));
    }

    public function google(): void
    {
        if (!GoogleAuth::configured()) {
            flash('error', 'Google sign-in is not available yet. Please use email.');
            redirect(url('login'));
        }
        if (!Security::rateLimit('g-auth:' . Request::ipHash(), 30, 900)) {
            Security::tooMany();
        }
        header('Cache-Control: no-store');
        redirect(GoogleAuth::authUrl((string) ($_GET['next'] ?? '')));
    }

    public function googleCallback(): void
    {
        if (isset($_GET['error'])) {
            flash('error', 'Google sign-in was cancelled.');
            redirect(url('login'));
        }
        try {
            $g = GoogleAuth::handleCallback(Request::str('code', 1000, 'get'), Request::str('state', 100, 'get'));
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect(url('login'));
        }
        $u = DB::one('SELECT * FROM candidates WHERE google_sub = ?', [$g['sub']]) ?: DB::one('SELECT * FROM candidates WHERE email = ?', [$g['email']]);
        if ($u) {
            if (!(int) $u['is_active']) {
                flash('error', 'This account has been deactivated. Please contact us.');
                redirect(url('login'));
            }
            DB::update('candidates', ['google_sub' => $g['sub'], 'email_verified_at' => $u['email_verified_at'] ?: now_utc(),
                'photo_url' => $u['photo_url'] ?: $g['picture'], 'updated_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
            $u = DB::one('SELECT * FROM candidates WHERE id = ?', [$u['id']]);
            $isNew = false;
        } else {
            $id = DB::insert('candidates', ['name' => $g['name'], 'email' => $g['email'], 'google_sub' => $g['sub'], 'email_verified_at' => now_utc(),
                'photo_url' => $g['picture'], 'ip_hash' => Request::ipHash(), 'created_at' => now_utc(), 'updated_at' => now_utc()]);
            DB::update('candidates', ['slug' => CS::uniqueSlug($g['name'], $id)], 'id = :id', ['id' => $id]);
            $u = DB::one('SELECT * FROM candidates WHERE id = ?', [$id]);
            $isNew = true;
        }
        CandidateAuth::login($u, true);
        flash('success', $isNew ? 'Welcome to NGO Hiring, ' . strtok($u['name'], ' ') . '! Complete your profile to get better job suggestions.' : 'Welcome back, ' . strtok($u['name'], ' ') . '!');
        redirect(CandidateAuth::safeNext($g['next'] ?: ($isNew ? '/account/profile?welcome=1' : '/account')));
    }

    public function verifyEmail(array $p): void
    {
        $id = CS::useToken($p['token'], 'verify');
        if ($id) {
            DB::run('UPDATE candidates SET email_verified_at = COALESCE(email_verified_at, UTC_TIMESTAMP()) WHERE id = ?', [$id]);
            flash('success', 'Thanks — your email is confirmed.');
        } else {
            flash('error', 'That confirmation link is invalid or has expired. You can request a new one from your dashboard.');
        }
        redirect(url(CandidateAuth::user() ? 'account' : 'login'));
    }

    public function resendVerification(): void
    {
        $u = CandidateAuth::require();
        Csrf::verify();
        if (Security::rateLimit('verify-resend:' . $u['id'], 3, 3600) && !$u['email_verified_at']) {
            CS::sendVerification($u);
        }
        flash('success', 'If your email still needs confirming, a new link is on its way.');
        redirect(url('account'));
    }

    public function forgot(): void
    {
        Session::start();
        if (Request::method() === 'POST') {
            Csrf::verify();
            if (!Security::rateLimit('forgot:' . Request::ipHash(), 5, 3600)) {
                Security::tooMany();
            }
            $email = strtolower(Request::str('email', 190));
            $u = Security::validEmail($email) ? DB::one('SELECT * FROM candidates WHERE email = ? AND is_active = 1', [$email]) : null;
            if ($u) {
                $t = CS::issueToken((int) $u['id'], 'reset', 3600);
                Mailer::send($u['email'], 'Reset your ' . setting('site_name', 'NGO Hiring') . ' password', Mailer::template(
                    'Reset your password',
                    '<p>Hi ' . e($u['name']) . ', we received a request to reset your password.</p><p><a href="' . e(url('reset-password/' . $t)) . '" style="display:inline-block;background:#560515;color:#fff;padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:700">Choose a new password</a></p><p style="color:#7a6a5c;font-size:13px">The link expires in 1 hour. If you didn\'t ask for this, ignore this email — your password won\'t change.</p>'
                ));
            }
            flash('success', 'If an account exists for that email, we have sent a reset link. Check your inbox (and spam folder).');
            redirect(url('login'));
        }
        $this->render('account/forgot', ['seo' => ['title' => 'Forgot password', 'robots' => self::NOINDEX]], 'page');
    }

    public function reset(array $p): void
    {
        Session::start();
        $raw = $p['token'];
        $row = DB::one('SELECT * FROM candidate_tokens WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()', [hash('sha256', $raw), 'reset']);
        if (!$row) {
            flash('error', 'That reset link is invalid or has expired. Please request a new one.');
            redirect(url('forgot-password'));
        }
        if (Request::method() === 'POST') {
            Csrf::verify();
            $pw = (string) ($_POST['password'] ?? '');
            if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw) || $pw !== ($_POST['confirm'] ?? '')) {
                flash('error', 'Passwords must match and be at least 8 characters with letters and numbers.');
                redirect(url('reset-password/' . $raw));
            }
            $cid = CS::useToken($raw, 'reset');
            DB::run('UPDATE candidates SET password_hash = ?, failed_attempts = 0, locked_until = NULL, email_verified_at = COALESCE(email_verified_at, UTC_TIMESTAMP()), session_version = session_version + 1, updated_at = UTC_TIMESTAMP() WHERE id = ?',
                [password_hash($pw, PASSWORD_DEFAULT), $cid]);
            CandidateAuth::login(DB::one('SELECT * FROM candidates WHERE id = ?', [$cid]), true);
            flash('success', 'Your password has been changed.');
            redirect(url('account'));
        }
        $this->render('account/reset', ['seo' => ['title' => 'Choose a new password', 'robots' => self::NOINDEX], 'token' => $raw], 'page');
    }

    /* =========================================================
     * Dashboard
     * ========================================================= */

    private function page(string $view, string $title, array $data = []): void
    {
        $u = CandidateAuth::require();
        header('Cache-Control: no-store, private');
        $this->render('account/' . $view, $data + ['seo' => ['title' => $title . ' · My account', 'robots' => self::NOINDEX], 'me' => $u,
            'section' => $view, 'progress' => CS::completeness($u)], 'page');
    }

    public function dashboard(): void
    {
        $u = CandidateAuth::require();
        $cid = (int) $u['id'];
        $this->page('dashboard', 'Dashboard', [
            'suggested' => CS::suggested($u, 6),
            'saved' => CS::savedJobs($cid, 4),
            'counts' => [
                'saved' => (int) DB::val('SELECT COUNT(*) FROM candidate_saved_jobs WHERE candidate_id = ?', [$cid]),
                'applied' => (int) DB::val('SELECT COUNT(*) FROM candidate_applications WHERE candidate_id = ?', [$cid]),
                'alerts' => (int) DB::val("SELECT COUNT(*) FROM job_alerts WHERE (candidate_id = ? OR email = ?) AND status IN ('active','pending_payment','unconfirmed','paused')", [$cid, $u['email']]),
                'requests' => (int) DB::val("SELECT COUNT(*) FROM pro_requests WHERE candidate_id = ? AND status IN ('new','contacted','scheduled')", [$cid]),
            ],
        ]);
    }

    public function profile(): void
    {
        $u = CandidateAuth::require();
        $this->page('profile', 'My profile', [
            'cats' => DB::all("SELECT slug, name FROM categories WHERE kind = 'job' ORDER BY sort_order, name"),
            'welcome' => isset($_GET['welcome']),
        ]);
    }

    public function saveProfile(): void
    {
        $u = CandidateAuth::require();
        Csrf::verify();
        $cid = (int) $u['id'];
        $catSlugs = DB::col("SELECT slug FROM categories WHERE kind = 'job'");
        $cats = array_values(array_intersect(Request::arr('categories'), $catSlugs));
        $modes = array_values(array_intersect(Request::arr('work_modes'), array_keys(JobQuery::MODES)));
        $clean = static fn (string $k, int $max) => trim(strip_tags(Request::str($k, $max)));
        $csv = static function (string $k, int $max, int $items): ?string {
            $parts = array_slice(array_values(array_unique(array_filter(array_map(static fn ($s) => trim(preg_replace('/[^\p{L}\p{N} &+.#\/()-]/u', '', $s) ?? ''), explode(',', Request::str($k, $max)))))), 0, $items);
            return $parts ? implode(', ', $parts) : null;
        };
        $exp = Request::str('experience_years', 3);
        $data = [
            'name' => $clean('name', 120) ?: $u['name'],
            'headline' => $clean('headline', 160) ?: null,
            'phone' => preg_replace('/[^\d+ ()-]/', '', Request::str('phone', 30)) ?: null,
            'city' => $clean('city', 100) ?: null,
            'state' => \App\Data\Geo::stateForCity(\App\Data\Geo::normaliseCity($clean('city', 100)) ?? '') ?: null,
            'experience_years' => $exp === '' ? null : max(0, min(50, (int) $exp)),
            'job_title' => $clean('job_title', 160) ?: null,
            'employer' => $clean('employer', 160) ?: null,
            'education' => $clean('education', 255) ?: null,
            'preferred_categories' => $cats ? implode(',', $cats) : null,
            'preferred_locations' => $csv('preferred_locations', 300, 6),
            'work_modes' => $modes ? implode(',', $modes) : null,
            'skills' => $csv('skills', 1000, 25),
            'languages' => $csv('languages', 255, 8),
            'bio' => mb_substr(trim(strip_tags(Request::text('bio', 3000))), 0, 2000) ?: null,
            'linkedin_url' => ($l = Sanitizer::url(Request::str('linkedin_url', 300))) && preg_match('#^https://([a-z]{2,3}\.)?linkedin\.com/#i', $l) ? $l : null,
            'portfolio_url' => Sanitizer::url(Request::str('portfolio_url', 300)) ?: null,
            'open_to_work' => Request::int('open_to_work') ? 1 : 0,
            'employment' => \App\Services\CandidateProfile::sectionFromRequest('employment'),
            'education_list' => \App\Services\CandidateProfile::sectionFromRequest('education_list'),
            'certifications' => \App\Services\CandidateProfile::sectionFromRequest('certifications'),
            'volunteering' => \App\Services\CandidateProfile::sectionFromRequest('volunteering'),
            'awards' => \App\Services\CandidateProfile::sectionFromRequest('awards'),
            'languages_list' => \App\Services\CandidateProfile::languagesFromRequest(),
            'job_prefs' => \App\Services\CandidateProfile::prefsFromRequest(),
            'cv_url' => \App\Services\CandidateProfile::cvUrl(Request::str('cv_url', 500)),
            'updated_at' => now_utc(),
        ];
        // The short fields older pages and the matcher use, kept in step with the structured sections.
        $jobs = json_decode((string) $data['employment'], true) ?: [];
        $data['job_title'] = $jobs[0]['role'] ?? null;
        $data['employer'] = $jobs[0]['org'] ?? null;
        $edu = json_decode((string) $data['education_list'], true) ?: [];
        $data['education'] = $edu ? mb_substr(trim(($edu[0]['degree'] ?? '') . (!empty($edu[0]['field']) ? ' in ' . $edu[0]['field'] : '') . (!empty($edu[0]['institution']) ? ', ' . $edu[0]['institution'] : '') . (!empty($edu[0]['year']) ? ' (' . $edu[0]['year'] . ')' : '')), 0, 255) : null;
        $data['languages'] = ($ll = json_decode((string) $data['languages_list'], true)) ? mb_substr(implode(', ', array_column($ll, 'name')), 0, 255) : null;
        if (Request::str('cv_url', 500) !== '' && !$data['cv_url']) {
            $cvErr = 'The CV link must be a share link from Google Drive, OneDrive, Dropbox, iCloud or Box.';
        }
        $msgs = isset($cvErr) ? [$cvErr] : []; // Uploads are switched off: profiles are filled in as text, and no files are stored.
        DB::update('candidates', $data, 'id = :id', ['id' => $cid]);
        flash($msgs ? 'error' : 'success', $msgs ? 'Profile saved, but: ' . implode(' ', $msgs) : 'Profile saved. Your job suggestions are updated.');
        redirect(url('account/profile'));
    }

    public function saved(): void
    {
        $u = CandidateAuth::require();
        $this->page('saved', 'Saved jobs', ['jobs' => CS::savedJobs((int) $u['id'])]);
    }

    public function applied(): void
    {
        $u = CandidateAuth::require();
        $this->page('applied', 'Applications', ['jobs' => CS::appliedJobs((int) $u['id'])]);
    }

    public function suggested(): void
    {
        $u = CandidateAuth::require();
        $this->page('suggested', 'Suggested jobs', ['jobs' => CS::suggested($u, 30)]);
    }

    public function alerts(): void
    {
        $u = CandidateAuth::require();
        $this->page('alerts', 'Job alerts', ['alerts' => DB::all('SELECT * FROM job_alerts WHERE candidate_id = ? OR email = ? ORDER BY id DESC', [$u['id'], $u['email']])]);
    }

    public function pro(): void
    {
        $u = CandidateAuth::require();
        $this->page('pro', 'Pro features', [
            'requests' => DB::all('SELECT * FROM pro_requests WHERE candidate_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]),
            'preselect' => (string) ($_GET['service'] ?? ''),
        ]);
    }

    public function proRequest(): void
    {
        $u = CandidateAuth::require();
        Csrf::verify();
        $service = Request::str('service', 40);
        if (!isset(CS::PRO_SERVICES[$service])) {
            flash('error', 'Please choose a service.');
            redirect(url('account/pro'));
        }
        if ($service === 'spotlight') {
            redirect(url('account/spotlight'));
        }
        if (!Security::rateLimit('pro-req:' . $u['id'], 10, 86400)) {
            Security::tooMany();
        }
        $msg = mb_substr(trim(strip_tags(Request::text('message', 3000))), 0, 3000);
        $id = DB::insert('pro_requests', ['candidate_id' => $u['id'], 'service' => $service, 'message' => $msg ?: null,
            'preferred_time' => trim(strip_tags(Request::str('preferred_time', 120))) ?: null, 'created_at' => now_utc(), 'updated_at' => now_utc()]);
        if (Request::str('phone', 30) !== '' && !$u['phone']) {
            DB::update('candidates', ['phone' => preg_replace('/[^\d+ ()-]/', '', Request::str('phone', 30))], 'id = :id', ['id' => $u['id']]);
        }
        $to = (string) setting('notification_email', setting('contact_email', ''));
        if (Security::validEmail($to)) {
            Mailer::send($to, 'New Pro request: ' . CS::PRO_SERVICES[$service][0] . ' — ' . $u['name'], Mailer::template('New Pro feature request',
                '<p><strong>' . e($u['name']) . '</strong> (' . e($u['email']) . ($u['phone'] ? ', ' . e($u['phone']) : '') . ') requested <strong>' . e(CS::PRO_SERVICES[$service][0]) . '</strong>.</p>'
                . ($msg ? '<p style="white-space:pre-line">' . e($msg) . '</p>' : '') . '<p><a href="' . e(admin_url('pro-requests')) . '">Open in admin</a></p>'));
        }
        Mailer::send($u['email'], 'We received your request: ' . CS::PRO_SERVICES[$service][0], Mailer::template('Thanks, ' . strtok($u['name'], ' ') . '!',
            '<p>We have received your request for <strong>' . e(CS::PRO_SERVICES[$service][0]) . '</strong>. Our team will reach out within 1–2 working days with the next steps, timing and fee.</p>'
            . '<p>Prefer to book directly? <a href="' . e((string) setting('founder_topmate_url', 'https://topmate.io/kr_preetam_puri')) . '">Book a 1:1 call on Topmate</a>.</p>'));
        flash('success', 'Request sent! We will contact you within 1–2 working days. (Ref #' . $id . ')');
        redirect(url('account/pro'));
    }

    public function spotlight(): void
    {
        $u = CandidateAuth::require();
        $order = null;
        $error = null;
        if ($u['spotlight_status'] === 'pending_payment' && Razorpay::configured()) {
            $tier = \App\Services\Pricing::tier();
            $cur = \App\Services\Pricing::currency($tier);
            $price = CS::spotlightPrice($tier);
            try {
                $existing = DB::one("SELECT * FROM payments WHERE candidate_id = ? AND purpose = 'spotlight' AND status = 'created' ORDER BY id DESC LIMIT 1", [$u['id']]);
                if ($existing && (float) $existing['amount'] === $price && $existing['currency'] === $cur) {
                    $order = ['id' => $existing['order_id'], 'amount' => (int) round($price * 100), 'currency' => $cur];
                } else {
                    $order = Razorpay::createOrder((int) round($price * 100), 'spot_' . $u['id'] . '_' . time(), ['candidate_id' => (string) $u['id'], 'purpose' => 'spotlight'], $cur);
                    $order['currency'] = $cur;
                    DB::insert('payments', ['candidate_id' => $u['id'], 'purpose' => 'spotlight', 'order_id' => $order['id'], 'amount' => $price, 'currency' => $cur, 'status' => 'created', 'created_at' => now_utc(), 'updated_at' => now_utc()]);
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }
        $missing = [];
        foreach (CS::SPOTLIGHT_FIELDS as $k => $label) {
            if (empty($u[$k])) {
                $missing[$k] = $label;
            }
        }
        $this->page('spotlight', 'Profile Spotlight', ['order' => $order, 'error' => $error, 'missing' => $missing, 'live' => CS::isSpotlightLive($u),
            'keyId' => Razorpay::keyId(), 'configured' => Razorpay::configured()]);
    }

    public function spotlightAction(): void
    {
        $u = CandidateAuth::require();
        Csrf::verify();
        $action = Request::str('action', 20);
        if ($action === 'buy') {
            foreach (CS::SPOTLIGHT_FIELDS as $k => $label) {
                if (empty($u[$k])) {
                    flash('error', 'Please complete your profile first: ' . $label . ' is missing.');
                    redirect(url('account/profile'));
                }
            }
            if (!Request::int('consent')) {
                flash('error', 'Please confirm that we may show your profile publicly.');
                redirect(url('account/spotlight'));
            }
            if (!CS::isSpotlightLive($u)) {
                DB::update('candidates', ['spotlight_status' => 'pending_payment', 'spotlight_consent_at' => now_utc(), 'updated_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
            } else {
                DB::update('candidates', ['spotlight_consent_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
            }
            if (!Razorpay::configured()) {
                $to = (string) setting('notification_email', setting('contact_email', ''));
                if (Security::validEmail($to)) {
                    Mailer::send($to, 'Spotlight request: ' . $u['name'], Mailer::template('Profile Spotlight requested',
                        '<p>' . e($u['name']) . ' (' . e($u['email']) . ') wants Profile Spotlight (' . e(CS::spotlightPriceText()) . '). Collect payment and activate it in <a href="' . e(admin_url('candidates/' . $u['id'])) . '">admin</a>.</p>'));
                }
                flash('success', 'Request received! We will email you payment details. Your spotlight goes live as soon as payment is confirmed.');
            }
            redirect(url('account/spotlight'));
        }
        if ($action === 'pause' && $u['spotlight_status'] === 'active') {
            DB::update('candidates', ['spotlight_status' => 'paused', 'updated_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
            flash('success', 'Your profile is hidden from the spotlight. Resume any time before ' . format_date($u['spotlight_until'], 'j M Y') . '.');
        } elseif ($action === 'resume' && $u['spotlight_status'] === 'paused' && $u['spotlight_until'] && strtotime($u['spotlight_until'] . ' UTC') > time()) {
            DB::update('candidates', ['spotlight_status' => 'active', 'updated_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
            flash('success', 'Your profile is back in the spotlight.');
        } elseif ($action === 'cancel' && $u['spotlight_status'] === 'pending_payment') {
            DB::update('candidates', ['spotlight_status' => 'none', 'updated_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
            flash('success', 'Spotlight request cancelled.');
        }
        redirect(url('account/spotlight'));
    }

    public function settings(): void
    {
        $this->page('settings', 'Account settings');
    }

    public function settingsSave(): void
    {
        $u = CandidateAuth::require();
        Csrf::verify();
        $action = Request::str('action', 20);
        if ($action === 'password') {
            $cur = (string) ($_POST['current'] ?? '');
            $new = (string) ($_POST['new'] ?? '');
            if ($u['password_hash'] && !password_verify($cur, $u['password_hash'])) {
                flash('error', 'Your current password is incorrect.');
                redirect(url('account/settings'));
            }
            if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new) || $new !== ($_POST['confirm'] ?? '')) {
                flash('error', 'New passwords must match and be at least 8 characters with letters and numbers.');
                redirect(url('account/settings'));
            }
            DB::run('UPDATE candidates SET password_hash = ?, session_version = session_version + 1, updated_at = UTC_TIMESTAMP() WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            CandidateAuth::login(DB::one('SELECT * FROM candidates WHERE id = ?', [$u['id']]), true);
            flash('success', 'Password updated. Other devices have been signed out.');
        } elseif ($action === 'prefs') {
            $opt = Request::int('marketing_opt_in') ? 1 : 0;
            DB::update('candidates', ['marketing_opt_in' => $opt, 'updated_at' => now_utc()], 'id = :id', ['id' => $u['id']]);
            if ($opt) {
                DB::run("INSERT INTO newsletter_subscribers (email, name, status, token, source, confirmed_at, created_at, updated_at) VALUES (?, ?, 'subscribed', ?, 'account', UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())
                    ON DUPLICATE KEY UPDATE status = 'subscribed', unsubscribed_at = NULL, updated_at = UTC_TIMESTAMP()", [$u['email'], $u['name'], \App\Services\NewsletterService::token()]);
            } else {
                DB::run("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = UTC_TIMESTAMP() WHERE email = ? AND status = 'subscribed'", [$u['email']]);
            }
            flash('success', 'Email preferences saved.');
        } elseif ($action === 'logout_all') {
            CandidateAuth::bumpSessions((int) $u['id']);
            CandidateAuth::login(DB::one('SELECT * FROM candidates WHERE id = ?', [$u['id']]), true);
            flash('success', 'You have been signed out on all other devices.');
        } elseif ($action === 'delete') {
            if (Request::str('confirm_text', 20) !== 'DELETE') {
                flash('error', 'Type DELETE to confirm.');
                redirect(url('account/settings'));
            }
            $cid = (int) $u['id'];
            CS::deleteCv($u['cv_path']);
            foreach (['candidate_saved_jobs', 'candidate_applications', 'candidate_tokens', 'pro_requests'] as $t) {
                DB::run("DELETE FROM {$t} WHERE candidate_id = ?", [$cid]);
            }
            DB::run('UPDATE job_alerts SET candidate_id = NULL WHERE candidate_id = ?', [$cid]);
            DB::run('UPDATE payments SET candidate_id = NULL WHERE candidate_id = ?', [$cid]);
            DB::run('DELETE FROM candidates WHERE id = ?', [$cid]);
            CandidateAuth::logout();
            flash('success', 'Your account and profile have been deleted.');
            redirect(url('/'));
        }
        redirect(url('account/settings'));
    }

    public function cv(): void
    {
        $u = CandidateAuth::require();
        CS::sendCv($u);
    }

    /** The profile laid out as a printable CV (Save as PDF from the browser). Nothing is stored. */
    public function cvView(): void
    {
        $u = CandidateAuth::require();
        header('Cache-Control: no-store, private');
        $this->render('candidates/cv', ['c' => $u, 'seo' => ['title' => $u['name'] . ' – CV', 'robots' => self::NOINDEX], 'own' => true,
            'catNames' => DB::col("SELECT name FROM categories WHERE kind = 'job' AND FIND_IN_SET(slug, ?)", [(string) $u['preferred_categories']])], 'page');
    }

    /* =========================================================
     * Saved jobs API (bookmark buttons)
     * ========================================================= */

    public function savedToggle(): void
    {
        $u = CandidateAuth::user();
        if (!$u) {
            $this->json(['ok' => false, 'login' => url('login')], 401);
            return;
        }
        Csrf::verify();
        $state = isset($_POST['state']) ? (bool) Request::int('state') : null;
        $this->json(['ok' => true, 'saved' => CS::toggleSaved((int) $u['id'], Request::int('id'), $state)]);
    }

    /** Merge bookmarks made before signing in (localStorage) into the account. */
    public function savedSync(): void
    {
        $u = CandidateAuth::user();
        if (!$u) {
            $this->json(['ok' => false], 401);
            return;
        }
        Csrf::verify();
        $ids = array_slice(array_unique(array_map('intval', Request::arr('ids'))), 0, 200);
        foreach ($ids as $id) {
            if ($id > 0) {
                CS::toggleSaved((int) $u['id'], $id, true);
            }
        }
        $this->json(['ok' => true, 'ids' => CS::savedIds((int) $u['id'])]);
    }
}
