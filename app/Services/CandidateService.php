<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Mailer;
use App\Core\Security;

/** Job-seeker profiles: suggestions, completeness, CV files, saved jobs and Profile Spotlight. */
final class CandidateService
{
    public const PRO_SERVICES = [
        'spotlight' => ['Profile Spotlight', 'Feature your profile on the homepage and in our candidate directory so NGOs and recruiters can find you.', 'sparkle'],
        'mentorship' => ['1:1 Mentorship', 'Regular sessions with an experienced development-sector professional to plan your next move.', 'compass'],
        'cv_review' => ['CV review & rewrite', 'A line-by-line review of your CV, tailored to NGO, CSR and development roles.', 'file'],
        'sop' => ['SOP & essay guidance', 'Statements of purpose for fellowships, scholarships and master\'s programmes in India and abroad.', 'pen'],
        'career_guidance' => ['Career guidance call', 'A focused call to choose a sector, role or course — and the steps to get there.', 'mic'],
        'mock_interview' => ['Mock interview', 'Practise real NGO interview questions and get honest, specific feedback.', 'video'],
        'linkedin' => ['LinkedIn profile makeover', 'Headline, about section and experience rewritten so recruiters find you.', 'linkedin'],
        'application_review' => ['Fellowship application review', 'Feedback on your fellowship or grant application before you submit it.', 'star'],
    ];

    public const SPOTLIGHT_FIELDS = ['headline' => 'Headline', 'city' => 'City', 'bio' => 'Professional summary', 'skills' => 'Skills', 'employment' => 'Employment or internships'];

    /** Spotlight price for the visitor's price tier, or for a tier or currency given (see Pricing). */
    public static function spotlightPrice(?string $tier = null): float
    {
        return Pricing::amount('spotlight', $tier);
    }

    public static function spotlightPriceText(?string $tier = null): string
    {
        return Pricing::text('spotlight', $tier);
    }

    public static function spotlightDays(): int
    {
        return max(1, (int) setting('spotlight_days', '30'));
    }

    public static function isSpotlightLive(array $c): bool
    {
        return $c['spotlight_status'] === 'active' && $c['spotlight_until'] && strtotime($c['spotlight_until'] . ' UTC') > time() && (int) $c['is_active'] === 1;
    }

    /** @return array{percent:int, missing:array<string,string>} */
    public static function completeness(array $c): array
    {
        $fields = ['headline' => 'Headline', 'phone' => 'Phone number', 'city' => 'City', 'experience_years' => 'Experience', 'preferred_categories' => 'Preferred job areas',
            'preferred_locations' => 'Preferred locations', 'skills' => 'Skills', 'bio' => 'Professional summary', 'employment' => 'Employment', 'education_list' => 'Education', 'languages_list' => 'Languages', 'job_prefs' => 'Job preferences', 'linkedin_url' => 'LinkedIn'];
        $missing = [];
        foreach ($fields as $k => $label) {
            if (($c[$k] ?? null) === null || $c[$k] === '') {
                $missing[$k] = $label;
            }
        }
        if (empty($c['email_verified_at'])) {
            $missing['email_verified_at'] = 'Verify your email';
        }
        $total = count($fields) + 1;
        return ['percent' => (int) round(($total - count($missing)) / $total * 100), 'missing' => $missing];
    }

    public static function cats(array $c): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $c['preferred_categories']))));
    }

    public static function savedIds(int $cid): array
    {
        return array_map('intval', DB::col('SELECT job_id FROM candidate_saved_jobs WHERE candidate_id = ?', [$cid]));
    }

    /**
     * Jobs ranked by how well they match the profile: category, location, work mode, experience and skills.
     */
    public static function suggested(array $c, int $limit = 12): array
    {
        $cats = self::cats($c);
        $locs = array_slice(array_values(array_filter(array_map('trim', explode(',', (string) $c['preferred_locations'])))), 0, 4);
        if (!$locs && $c['city']) {
            $locs = [$c['city']];
        }
        $modes = array_values(array_filter(explode(',', (string) $c['work_modes'])));
        $exp = null;
        if ($c['experience_years'] !== null && $c['experience_years'] !== '') {
            $y = (int) $c['experience_years'];
            foreach (JobQuery::EXPERIENCE as $k => [$l, $min, $max]) {
                if ($y >= $min && $y <= $max) {
                    $exp = $k;
                    break;
                }
            }
        }
        $exclude = array_flip(array_merge(self::savedIds((int) $c['id']), array_map('intval', DB::col('SELECT job_id FROM candidate_applications WHERE candidate_id = ?', [$c['id']]))));
        $scored = [];
        $add = static function (array $jobs, int $score) use (&$scored, $exclude): void {
            foreach ($jobs as $j) {
                if (isset($exclude[(int) $j['id']])) {
                    continue;
                }
                $scored[$j['id']] ??= ['job' => $j, 'score' => 0];
                $scored[$j['id']]['score'] += $score;
            }
        };
        $base = $modes ? ['mode' => $modes] : [];
        if ($cats) {
            foreach ($locs ?: [null] as $loc) {
                $add(JobQuery::fromFilters($base + ['category' => $cats, 'location' => $loc, 'exp' => $exp])->fetch(30), 6);
            }
            $add(JobQuery::fromFilters(['category' => $cats])->fetch(30), 3);
        }
        foreach ($locs as $loc) {
            $add(JobQuery::fromFilters($base + ['location' => $loc])->fetch(20), 2);
        }
        if ($modes) {
            $add(JobQuery::fromFilters(['mode' => $modes])->fetch(20), 1);
        }
        $skills = array_slice(array_values(array_filter(array_map('trim', explode(',', (string) $c['skills'])))), 0, 3);
        foreach ($skills as $s) {
            if (mb_strlen($s) >= 3) {
                $add(JobQuery::fromFilters(['q' => $s])->fetch(10), 2);
            }
        }
        if (count($scored) < $limit) {
            $add(JobQuery::fromFilters([])->fetch($limit * 2), 0);
        }
        uasort($scored, static fn ($a, $b) => [$b['score'], strtotime($b['job']['date_posted'] ?? '')] <=> [$a['score'], strtotime($a['job']['date_posted'] ?? '')]);
        return array_map(static fn ($x) => $x['job'] + ['_match' => $x['score']], array_slice(array_values($scored), 0, $limit));
    }

    public static function savedJobs(int $cid, int $limit = 100): array
    {
        $ids = DB::col('SELECT job_id FROM candidate_saved_jobs WHERE candidate_id = ? ORDER BY created_at DESC LIMIT ' . max(1, $limit), [$cid]);
        return self::jobsByIds(array_map('intval', $ids));
    }

    public static function appliedJobs(int $cid, int $limit = 100): array
    {
        $rows = DB::all('SELECT job_id, created_at FROM candidate_applications WHERE candidate_id = ? ORDER BY created_at DESC LIMIT ' . max(1, $limit), [$cid]);
        $jobs = self::jobsByIds(array_map(static fn ($r) => (int) $r['job_id'], $rows));
        $when = array_column($rows, 'created_at', 'job_id');
        foreach ($jobs as &$j) {
            $j['_applied_at'] = $when[$j['id']] ?? null;
        }
        return $jobs;
    }

    /** Fetch jobs (any status, so expired bookmarks still show) in the given order. */
    public static function jobsByIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $p = [];
        $rows = DB::all('SELECT j.*, o.logo_url, o.slug org_slug FROM jobs j LEFT JOIN organisations o ON o.id = j.organisation_id WHERE j.id IN ' . DB::in('id', $ids, $p), $p);
        $by = array_column($rows, null, 'id');
        return array_values(array_filter(array_map(static fn ($id) => $by[$id] ?? null, $ids)));
    }

    public static function toggleSaved(int $cid, int $jobId, ?bool $state = null): bool
    {
        $exists = (bool) DB::val('SELECT 1 FROM candidate_saved_jobs WHERE candidate_id = ? AND job_id = ?', [$cid, $jobId]);
        $want = $state ?? !$exists;
        if ($want && !$exists) {
            if (!DB::val('SELECT 1 FROM jobs WHERE id = ?', [$jobId])) {
                return false; // no such job: report "not saved"
            }
            DB::run('INSERT IGNORE INTO candidate_saved_jobs (candidate_id, job_id, created_at) VALUES (?, ?, UTC_TIMESTAMP())', [$cid, $jobId]);
        } elseif (!$want && $exists) {
            DB::run('DELETE FROM candidate_saved_jobs WHERE candidate_id = ? AND job_id = ?', [$cid, $jobId]);
        }
        return $want;
    }

    /* ---------- Files ---------- */

    public static function cvDir(): string
    {
        $d = BASE_PATH . '/storage/cvs';
        if (!is_dir($d)) {
            @mkdir($d, 0700, true);
            @file_put_contents($d . '/.htaccess', "Require all denied\n");
        }
        return $d;
    }

    /** Store a CV (PDF/DOC/DOCX ≤ 5 MB) outside the web root. Returns [path, original name]. */
    public static function storeCv(array $file, int $cid): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new \RuntimeException('CV upload failed. Please try again.');
        }
        if ($file['size'] <= 0 || $file['size'] > 5 * 1048576) {
            throw new \RuntimeException('Your CV must be a PDF or Word file under 5 MB.');
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = ['pdf' => ['application/pdf'], 'doc' => ['application/msword', 'application/octet-stream', 'application/x-ole-storage', 'application/CDFV2'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream']];
        if (!isset($allowed[$ext]) || !in_array($mime, $allowed[$ext], true)) {
            throw new \RuntimeException('Please upload your CV as a PDF, DOC or DOCX file.');
        }
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 8);
        $magicOk = ($ext === 'pdf' && str_starts_with($head, '%PDF')) || ($ext === 'docx' && str_starts_with($head, "PK\x03\x04")) || ($ext === 'doc' && str_starts_with($head, "\xD0\xCF\x11\xE0"));
        if (!$magicOk) {
            throw new \RuntimeException('That file does not look like a valid ' . strtoupper($ext) . ' document.');
        }
        $name = 'cv-' . $cid . '-' . bin2hex(random_bytes(10)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], self::cvDir() . '/' . $name)) {
            throw new \RuntimeException('Could not save your CV. Please try again.');
        }
        $orig = preg_replace('/[^\p{L}\p{N} ._()-]/u', '', (string) $file['name']) ?: ('CV.' . $ext);
        return [$name, mb_substr($orig, 0, 180)];
    }

    public static function deleteCv(?string $path): void
    {
        if ($path && preg_match('/^cv-\d+-[a-f0-9]{20}\.(pdf|docx?)$/', $path)) {
            @unlink(self::cvDir() . '/' . $path);
        }
    }

    public static function sendCv(array $c): never
    {
        $file = self::cvDir() . '/' . (string) $c['cv_path'];
        if (!$c['cv_path'] || !preg_match('/^cv-\d+-[a-f0-9]{20}\.(pdf|docx?)$/', (string) $c['cv_path']) || !is_file($file)) {
            abort(404);
        }
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        $types = ['pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $dl = slugify($c['name'], 40) . '-cv.' . $ext;
        header('Content-Type: ' . $types[$ext]);
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: ' . ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="' . $dl . '"');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex, nofollow');
        readfile($file);
        exit;
    }

    public static function uniqueSlug(string $name, int $id): string
    {
        $base = slugify($name, 60) ?: 'candidate';
        $slug = $base . '-' . $id;
        return $slug;
    }

    /* ---------- Spotlight ---------- */

    public static function activateSpotlight(int $cid, ?int $days = null, bool $notify = true): void
    {
        $c = DB::one('SELECT * FROM candidates WHERE id = ?', [$cid]);
        if (!$c) {
            return;
        }
        $days ??= self::spotlightDays();
        $from = ($c['spotlight_until'] && strtotime($c['spotlight_until'] . ' UTC') > time()) ? strtotime($c['spotlight_until'] . ' UTC') : time();
        $until = gmdate('Y-m-d H:i:s', $from + $days * 86400);
        DB::update('candidates', ['spotlight_status' => 'active', 'spotlight_until' => $until, 'slug' => $c['slug'] ?: self::uniqueSlug($c['name'], $cid),
            'spotlight_consent_at' => $c['spotlight_consent_at'] ?: now_utc(), 'updated_at' => now_utc()], 'id = :id', ['id' => $cid]);
        if ($notify) {
            $slug = $c['slug'] ?: self::uniqueSlug($c['name'], $cid);
            Mailer::send($c['email'], 'Your profile is in the spotlight on ' . setting('site_name', 'NGO Hiring'), Mailer::template(
                'You\'re in the spotlight, ' . $c['name'] . '!',
                '<p>Your profile is now featured on our homepage and in the candidate directory until <strong>' . e(format_date($until, 'j M Y')) . '</strong>.</p>'
                . '<p><a href="' . e(url('candidates/' . $slug)) . '">View your public profile</a> · <a href="' . e(url('account/profile')) . '">Update your profile</a></p>'
                . '<p>Tip: keep your headline specific (for example, “MEAL Officer · 4 years · Education & Livelihoods”) — recruiters scan it first.</p>'
            ));
        }
    }

    public static function expireSpotlights(): int
    {
        return DB::run("UPDATE candidates SET spotlight_status = 'expired', updated_at = UTC_TIMESTAMP() WHERE spotlight_status = 'active' AND spotlight_until < UTC_TIMESTAMP()")->rowCount();
    }

    /** Live spotlight profiles for the homepage / directory. */
    public static function spotlight(int $limit = 12, int $offset = 0, array $f = []): array
    {
        $w = ["c.spotlight_status = 'active'", 'c.spotlight_until > UTC_TIMESTAMP()', 'c.is_active = 1'];
        $p = [];
        if (!empty($f['q'])) {
            $w[] = '(c.headline LIKE :q OR c.skills LIKE :q2 OR c.job_title LIKE :q3 OR c.name LIKE :q4)';
            $p += ['q' => '%' . $f['q'] . '%', 'q2' => '%' . $f['q'] . '%', 'q3' => '%' . $f['q'] . '%', 'q4' => '%' . $f['q'] . '%'];
        }
        if (!empty($f['category'])) {
            $w[] = 'FIND_IN_SET(:cat, c.preferred_categories)';
            $p['cat'] = (string) $f['category'];
        }
        if (!empty($f['city'])) {
            $w[] = '(c.city LIKE :city OR c.preferred_locations LIKE :city2)';
            $p += ['city' => '%' . $f['city'] . '%', 'city2' => '%' . $f['city'] . '%'];
        }
        return DB::all('SELECT c.* FROM candidates c WHERE ' . implode(' AND ', $w) . ' ORDER BY c.spotlight_until DESC, c.id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset), $p);
    }

    public static function spotlightCount(array $f = []): int
    {
        return count(self::spotlight(500, 0, $f));
    }

    /* ---------- Tokens (email verification / password reset) ---------- */

    public static function issueToken(int $cid, string $purpose, int $ttlSeconds): string
    {
        $raw = Security::token(32);
        DB::run("DELETE FROM candidate_tokens WHERE candidate_id = ? AND purpose = ?", [$cid, $purpose]);
        DB::insert('candidate_tokens', ['candidate_id' => $cid, 'purpose' => $purpose, 'token_hash' => hash('sha256', $raw),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + $ttlSeconds), 'created_at' => now_utc()]);
        return $raw;
    }

    public static function useToken(string $raw, string $purpose): ?int
    {
        $row = DB::one('SELECT * FROM candidate_tokens WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()', [hash('sha256', $raw), $purpose]);
        if (!$row) {
            return null;
        }
        DB::run('UPDATE candidate_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ?', [$row['id']]);
        return (int) $row['candidate_id'];
    }

    public static function sendVerification(array $c): bool
    {
        $t = self::issueToken((int) $c['id'], 'verify', 3 * 86400);
        return Mailer::send($c['email'], 'Confirm your email for ' . setting('site_name', 'NGO Hiring'), Mailer::template(
            'Welcome, ' . $c['name'] . '!',
            '<p>Please confirm your email address so we can send you job alerts and keep your account secure.</p>'
            . '<p><a href="' . e(url('verify-email/' . $t)) . '" style="display:inline-block;background:#560515;color:#fff;padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:700">Confirm my email</a></p>'
            . '<p style="color:#7a6a5c;font-size:13px">This link expires in 3 days. If you didn\'t create an account, you can ignore this email.</p>'
        ));
    }
}
