<?php
declare(strict_types=1);

use App\Core\Settings;
use App\Core\View;

function env(string $key, ?string $default = null): ?string
{
    return App\Core\Env::get($key, $default);
}

/** HTML-escape for text and attribute contexts. */
function e(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function base_url(): string
{
    return rtrim((string) env('APP_URL', 'http://localhost'), '/');
}

function url(string $path = '/', array $query = []): string
{
    $q = $query ? '?' . http_build_query(array_filter($query, static fn ($v) => $v !== null && $v !== '' && $v !== [])) : '';
    if ($q === '?') {
        $q = '';
    }
    return base_url() . '/' . ltrim($path, '/') . $q;
}

function admin_url(string $path = ''): string
{
    return url('adminhiring' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Public contact email shown on the website (Settings → Contact). */
function public_email(): string
{
    $e = trim((string) setting('contact_email', ''));
    return $e !== '' ? $e : 'jobs@ngohiring.org';
}

/** Social profiles that have a URL, in display order. */
function social_links(): array
{
    $out = [];
    foreach (['whatsapp', 'linkedin', 'instagram', 'youtube', 'facebook', 'twitter', 'telegram'] as $k) {
        $v = trim((string) setting('social_' . $k, ''));
        if ($v !== '' && preg_match('#^https://#i', $v)) {
            $out[$k] = $v;
        }
    }
    return $out;
}

function social_label(string $k): string
{
    return ['whatsapp' => 'WhatsApp channel', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'facebook' => 'Facebook', 'twitter' => 'X (Twitter)', 'telegram' => 'Telegram'][$k] ?? ucfirst($k);
}

function founder_name(): string
{
    return (string) setting('founder_name', 'Kumar Preetam Puri') ?: 'Kumar Preetam Puri';
}

function founder_profile_url(): string
{
    return (string) setting('founder_profile_url', 'https://developmentwala.com/founder-kumar-preetam-puri/') ?: 'https://developmentwala.com/founder-kumar-preetam-puri/';
}

/** The founder's name, linked to his profile. */
function founder_link(string $class = ''): string
{
    return '<a class="founder-link' . ($class !== '' ? ' ' . e($class) : '') . '" href="' . e(founder_profile_url()) . '" target="_blank" rel="noopener">' . e(founder_name()) . '</a>';
}

function setting(string $key, mixed $default = null): mixed
{
    return Settings::get($key, $default);
}

function now_utc(): string
{
    return gmdate('Y-m-d H:i:s');
}

function slugify(string $text, int $max = 90): string
{
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    if (function_exists('transliterator_transliterate')) {
        $t = transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
        if ($t !== false) {
            $text = $t;
        }
    }
    $text = strtolower($text);
    $text = str_replace('&', ' and ', $text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    if (strlen($text) > $max) {
        $text = rtrim(substr($text, 0, $max), '-');
    }
    return $text;
}

/** "?a=b" from the current query string (or ""), for redirects that keep filters. */
function query_suffix(): string
{
    $qs = http_build_query(array_filter($_GET, static fn ($v) => $v !== '' && $v !== null));
    return $qs !== '' ? '?' . $qs : '';
}

/** "Remote NGO Jobs" → "remote NGO jobs": lower-case words in a phrase but keep acronyms (NGO, CSR, M&E, IT). */
function lcfirst_keep(string $phrase): string
{
    return implode(' ', array_map(static function (string $w): string {
        $letters = preg_replace('/[^\p{L}]/u', '', $w) ?? '';
        return ($letters !== '' && mb_strlen($letters) >= 2 && mb_strtoupper($letters) === $letters) ? $w : mb_strtolower($w);
    }, preg_split('/\s+/u', trim($phrase)) ?: []));
}

function str_limit(?string $text, int $len = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    $cut = mb_substr($text, 0, $len);
    $sp = mb_strrpos($cut, ' ');
    return rtrim($sp > $len * 0.6 ? mb_substr($cut, 0, $sp) : $cut, " ,.;:-") . '…';
}

function format_date(?string $dt, string $fmt = 'd M Y'): string
{
    if (!$dt) {
        return '';
    }
    $ts = strtotime($dt . ' UTC');
    if ($ts === false) {
        return '';
    }
    // Display in IST for Indian audience.
    return (new DateTime('@' . $ts))->setTimezone(new DateTimeZone((string) env('DISPLAY_TZ', 'Asia/Kolkata')))->format($fmt);
}

function time_ago(?string $dt): string
{
    if (!$dt) {
        return '';
    }
    $diff = time() - (int) strtotime($dt . ' UTC');
    if ($diff < 0) {
        return format_date($dt);
    }
    return match (true) {
        $diff < 3600 => max(1, (int) floor($diff / 60)) . ' min ago',
        $diff < 86400 => (int) floor($diff / 3600) . 'h ago',
        $diff < 86400 * 2 => 'Yesterday',
        $diff < 86400 * 30 => (int) floor($diff / 86400) . ' days ago',
        default => format_date($dt),
    };
}

function days_left(?string $dt): ?int
{
    if (!$dt) {
        return null;
    }
    return (int) floor(((int) strtotime($dt . ' UTC') - time()) / 86400);
}

function money_inr(float|int|string|null $n): string
{
    if ($n === null || $n === '') {
        return '';
    }
    $n = (float) $n;
    if (class_exists('NumberFormatter')) {
        $f = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
        $f->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 0);
        return '₹' . $f->format($n);
    }
    return '₹' . number_format($n);
}

/** Price or amount in its currency: ₹499, $3, $2.50, EUR 1,200. */
function money(float|int|string|null $n, string $currency = 'INR'): string
{
    if ($n === null || $n === '') {
        return '';
    }
    $n = (float) $n;
    return match (strtoupper($currency)) {
        'INR' => money_inr($n),
        'USD' => '$' . number_format($n, floor($n) == $n ? 0 : 2),
        default => App\Services\Pricing::format($n, $currency),
    };
}

/** "≈ $7,000–9,400/yr" in the visitor's currency for a salary stated in another one (approximate rates), or ''. */
function salary_approx(array $job): string
{
    $cur = strtoupper((string) ($job['salary_currency'] ?: 'INR'));
    $to = App\Services\Region::displayCurrency();
    if ($cur === $to || ($job['salary_min'] === null && $job['salary_max'] === null)) {
        return '';
    }
    $conv = static fn ($v) => $v === null ? null : App\Services\Fx::convert((float) $v, $cur, $to);
    $min = $conv($job['salary_min']);
    $max = $conv($job['salary_max']);
    if ($min === null && $max === null) {
        return '';
    }
    $round = static fn (float $v) => $v >= 1000 ? round($v, -2) : round($v);
    $fmt = static fn (float $v) => $to === 'INR' && $v >= 100000 ? '₹' . rtrim(rtrim(number_format($v / 100000, 1), '0'), '.') . ' L' : money($round($v), $to);
    $unit = match ($job['salary_unit'] ?? '') {
        'YEAR' => '/yr', 'MONTH' => '/mo', 'WEEK' => '/wk', 'DAY' => '/day', 'HOUR' => '/hr', default => '',
    };
    $txt = ($min !== null && $max !== null && abs($min - $max) > 0.5) ? $fmt($min) . '–' . $fmt($max) : $fmt((float) ($max ?? $min));
    return '≈ ' . $txt . $unit;
}

/** How visitors can pay: Indian methods in India, cards and PayPal-style wallets elsewhere (Razorpay international). */
function pay_methods(?string $currency = null): string
{
    return ($currency ?? App\Services\Region::currency()) === 'INR' ? 'UPI, cards, net banking and wallets' : 'international debit and credit cards (Visa, Mastercard, Amex) and PayPal';
}

/** One line under prices explaining the visitor's price tier, or '' in India. */
function price_note(): string
{
    $t = App\Services\Pricing::tier();
    if ($t === 'IN') {
        return '';
    }
    $cc = App\Services\Region::country();
    return $t === 'LOW'
        ? 'Reduced price for ' . App\Services\Region::name($cc) . ': we charge less in countries where salaries are lower. Charged in US dollars.'
        : 'Charged in US dollars' . (App\Services\Region::name($cc) !== 'Worldwide' && App\Services\Pricing::localHint(1, $cc) !== '' ? '; the amount in your currency is approximate' : '') . '.';
}

/** Totals per currency, e.g. "₹1,245 + $27" (rows: currency, total). Amounts in different currencies are never added together. */
function money_totals(array $rows): string
{
    $parts = [];
    foreach ($rows as $r) {
        if ((float) $r['total'] > 0) {
            $parts[] = money($r['total'], (string) ($r['currency'] ?: 'INR'));
        }
    }
    return $parts ? implode(' + ', $parts) : money(0, 'INR');
}

/** Icon for an amount: rupee for INR, dollar for USD, a banknote for anything else. */
function money_icon(?string $currency = null): string
{
    return match (strtoupper((string) ($currency ?: 'INR'))) { 'INR' => 'rupee', 'USD', 'CAD', 'AUD', 'NZD', 'SGD', 'HKD' => 'dollar', default => 'money' };
}

function salary_text(array $job): string
{
    $min = $job['salary_min'] ?? null;
    $max = $job['salary_max'] ?? null;
    if ($min === null && $max === null) {
        return '';
    }
    $cur = $job['salary_currency'] ?: 'INR';
    $fmt = static function ($v) use ($cur) {
        $v = (float) $v;
        if ($cur === 'INR') {
            if ($v >= 100000) {
                return '₹' . rtrim(rtrim(number_format($v / 100000, 1), '0'), '.') . ' L';
            }
            return money_inr($v);
        }
        return $cur . ' ' . number_format($v);
    };
    $unit = match ($job['salary_unit'] ?? '') {
        'YEAR' => '/yr', 'MONTH' => '/mo', 'WEEK' => '/wk', 'DAY' => '/day', 'HOUR' => '/hr', default => '',
    };
    if ($min !== null && $max !== null && (float) $min !== (float) $max) {
        return $fmt($min) . ' – ' . $fmt($max) . $unit;
    }
    return $fmt($min ?? $max) . $unit;
}

function employment_label(?string $t): string
{
    return [
        'FULL_TIME' => 'Full-time', 'PART_TIME' => 'Part-time', 'CONTRACTOR' => 'Contract',
        'TEMPORARY' => 'Temporary', 'INTERN' => 'Internship', 'VOLUNTEER' => 'Volunteer',
        'PER_DIEM' => 'Per diem', 'OTHER' => 'Other', 'CONSULTANT' => 'Consultancy', 'FELLOWSHIP' => 'Fellowship',
    ][$t ?? ''] ?? '';
}

function work_mode_label(?string $m): string
{
    return ['remote' => 'Remote', 'hybrid' => 'Hybrid', 'onsite' => 'On-site'][$m ?? ''] ?? '';
}

function view(string $template, array $data = [], ?string $layout = 'layouts/main'): void
{
    View::render($template, $data, $layout);
}

function partial(string $template, array $data = []): void
{
    View::partial($template, $data);
}

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

/** Same-site referrer (for redirecting back after a form) or the given absolute fallback URL. */
function back_url(string $fallbackAbsolute): string
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    return ($ref !== '' && str_starts_with($ref, base_url() . '/')) ? $ref : $fallbackAbsolute;
}

function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref !== '' && str_starts_with($ref, base_url())) {
        redirect($ref);
    }
    redirect(url($fallback));
}

function abort(int $code = 404, string $message = ''): never
{
    http_response_code($code);
    if ($code === 404) {
        App\Core\Security::sendHeaders();
        View::render('errors/404', ['seo' => ['title' => 'Page not found', 'robots' => 'noindex,follow'], 'message' => $message]);
    } else {
        echo e($message ?: 'Error ' . $code);
    }
    exit;
}

function flash(string $type, string $message): void
{
    App\Core\Session::start();
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(App\Core\Csrf::token()) . '">';
}

/** Stateless signed token + honeypot for public forms (no session cookie needed). */
function public_form_guard(string $form): string
{
    $ts = (string) time();
    $sig = hash_hmac('sha256', $form . '|' . $ts, (string) env('APP_KEY', ''));
    return '<input type="hidden" name="_ft" value="' . e($ts . '.' . $sig) . '">'
        . '<div class="hp" aria-hidden="true"><label>Leave this empty<input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></div>';
}

function json_ld(array $data): string
{
    return '<script type="application/ld+json" nonce="' . e(App\Core\Security::nonce()) . '">'
        . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . '</script>';
}

function nonce_attr(): string
{
    return 'nonce="' . e(App\Core\Security::nonce()) . '"';
}

function is_active_path(string $prefix): bool
{
    $p = App\Core\Request::path();
    return $prefix === '/' ? $p === '/' : str_starts_with($p, $prefix);
}

function plain_text(?string $html): string
{
    $t = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />', '</li>', '</h2>', '</h3>'], "\n", (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n{3,}/", "\n\n", $t) ?? '') ?? '');
}

/** Event dates for display: "2–6 Feb 2027", "27 Jan 2027", "30 Jan – 2 Feb 2027". */
function event_dates(?string $start, ?string $end = null): string
{
    if (!$start) {
        return '';
    }
    $s = (int) strtotime($start . ' UTC');
    $e = $end ? (int) strtotime($end . ' UTC') : $s;
    if (gmdate('Y-m-d', $s) === gmdate('Y-m-d', $e) || $e < $s) {
        return gmdate('j M Y', $s);
    }
    if (gmdate('Y-m', $s) === gmdate('Y-m', $e)) {
        return gmdate('j', $s) . '–' . gmdate('j M Y', $e);
    }
    return gmdate(gmdate('Y', $s) === gmdate('Y', $e) ? 'j M' : 'j M Y', $s) . ' – ' . gmdate('j M Y', $e);
}

function opportunity_types(): array
{
    return [
        'fellowship' => ['label' => 'Fellowships', 'single' => 'Fellowship', 'path' => 'fellowships'],
        'scholarship' => ['label' => 'Scholarships', 'single' => 'Scholarship', 'path' => 'scholarships'],
        'grant' => ['label' => 'Grants', 'single' => 'Grant', 'path' => 'grants'],
        'scheme' => ['label' => 'Schemes', 'single' => 'Scheme', 'path' => 'schemes'],
        'tender' => ['label' => 'Tenders & RFPs', 'single' => 'Tender', 'path' => 'tenders'],
        'event' => ['label' => 'Events & Webinars', 'single' => 'Event', 'path' => 'events'],
    ];
}

function job_url(array $job): string
{
    return url('jobs/' . $job['slug']);
}

function icon(string $name, string $class = ''): string
{
    return '<svg class="i ' . e($class) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($name) . '"></use></svg>';
}

/**
 * Organisation logo badge. Logos are linked from the organisation's own website (never copied
 * here); the initials sit underneath, so a logo that fails to load leaves a tidy badge.
 */
function org_logo(?string $logo, string $name, string $class = ''): string
{
    $h = avatar_hue($name);
    $style = 'background:hsl(' . $h . ' 60% 95%);color:hsl(' . $h . ' 55% 32%);border-color:hsl(' . $h . ' 45% 88%)';
    $logo = $logo ? trim($logo) : '';
    if ($logo !== '' && (str_starts_with($logo, 'https://') || str_starts_with($logo, '/'))) {
        // Cards and lists get the small copy (about 3 KB); only the large badges on organisation pages use the full one.
        if (str_starts_with($logo, '/') && !preg_match('/org-logo--(lg|xl)\b/', $class)) {
            $logo = \App\Services\Logos\LogoCache::small($logo);
        }
        return '<span class="org-logo has-img ' . e($class) . '" style="' . $style . '"><span class="org-logo__txt" aria-hidden="true">' . e(initials($name)) . '</span>'
            . '<img src="' . e($logo) . '" alt="' . e($name) . ' logo" loading="lazy" decoding="async" width="50" height="50" referrerpolicy="no-referrer"></span>';
    }
    return '<span class="org-logo ' . e($class) . '" style="' . $style . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

function category_icon(?string $icon): string
{
    $map = ['kanban' => 'kanban', 'chart' => 'chart', 'search' => 'search', 'users' => 'users', 'book' => 'book', 'heart' => 'heart', 'equal' => 'equal',
        'leaf' => 'leaf', 'scale' => 'scale', 'handshake' => 'handshake', 'megaphone' => 'megaphone', 'rupee' => 'rupee', 'id' => 'id', 'gear' => 'gear',
        'code' => 'code', 'rocket' => 'rocket', 'sprout' => 'sprout', 'shield' => 'shield', 'building' => 'building'];
    return icon($map[$icon ?? ''] ?? 'briefcase');
}

function initials(string $name): string
{
    $words = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\p{N}\s]/u', '', $name) ?? '')) ?: [];
    $i = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $i .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $i ?: 'N';
}

/** Deterministic pastel hue for organisation avatars. */
function avatar_hue(string $name): int
{
    return intdiv((int) hexdec(substr(md5($name), 0, 2)) * 360, 255);
}

/** An admin's profile picture, or the website's icon when none has been uploaded. */
function admin_avatar(array $me, int $size = 34): string
{
    $src = !empty($me['avatar_url']) ? url(ltrim((string) $me['avatar_url'], '/')) : url('favicon.svg');
    $fit = !empty($me['avatar_url']) ? 'cover' : 'contain';
    return '<img class="av av--img' . ($fit === 'contain' ? ' av--icon' : '') . '" src="' . e($src) . '" alt="" width="' . $size . '" height="' . $size . '" style="width:' . $size . 'px;height:' . $size . 'px;object-fit:' . $fit . '">';
}
