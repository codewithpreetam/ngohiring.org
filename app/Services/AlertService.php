<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Mailer;

/** Opportunity alerts: a free weekly alert, paid passes, activation and digest delivery. */
final class AlertService
{
    public const PLANS = [
        'free' => ['label' => 'Free weekly alert', 'days' => 3650, 'setting' => null, 'default' => 0],
        'weekly' => ['label' => 'Weekly Pass', 'days' => 7, 'setting' => 'alerts_price_weekly', 'default' => 49],
        'monthly' => ['label' => 'Monthly Pass', 'days' => 30, 'setting' => 'alerts_price_monthly', 'default' => 149],
    ];
    public const FREQUENCIES = ['daily' => 'Daily digest', 'weekly' => 'Weekly digest', 'monthly' => 'Monthly digest'];
    public const OPP_TYPES = ['jobs' => 'Jobs', 'internships' => 'Internships', 'fellowships' => 'Fellowships', 'scholarships' => 'Scholarships', 'grants' => 'Grants & funding', 'schemes' => 'Government schemes'];

    /** Price of a plan for the visitor's price tier, or for a tier (IN, LOW, STD) or currency given (see Pricing). */
    public static function price(string $plan, ?string $tier = null): float
    {
        return isset(self::PLANS[$plan]) && $plan !== 'free' ? Pricing::amount('alerts_' . $plan, $tier) : 0.0;
    }

    /** "₹49", "$3" or "$1.50". */
    public static function priceText(string $plan, ?string $tier = null): string
    {
        if ($plan === 'free') {
            return 'Free';
        }
        return isset(self::PLANS[$plan]) ? Pricing::text('alerts_' . $plan, $tier) : '';
    }

    public static function activate(int $alertId, ?string $note = null): void
    {
        $a = DB::one('SELECT * FROM job_alerts WHERE id = ?', [$alertId]);
        if (!$a || $a['status'] === 'active') {
            return;
        }
        $days = self::PLANS[$a['plan']]['days'] ?? 7;
        $now = now_utc();
        DB::update('job_alerts', ['status' => 'active', 'starts_at' => $now, 'expires_at' => gmdate('Y-m-d H:i:s', time() + $days * 86400), 'updated_at' => $now], 'id = :id', ['id' => $alertId]);
        Mailer::send($a['email'], 'Your ' . setting('site_name', 'NGO Hiring') . ' opportunity alerts are active', Mailer::template(
            'You\'re all set, ' . $a['name'] . '!',
            ($a['plan'] === 'free'
                ? '<p>Your <strong>free weekly alert</strong> is on. Every week you will get new opportunities matching your preferences, until you stop it.</p>'
                    . '<p>Want new jobs every day, or monthly round-ups of grants and fellowships? <a href="' . e(url('job-alerts')) . '?plan=monthly#subscribe">See the alert passes</a>.</p>'
                    . '<p><a href="' . e(url('job-alerts/manage/' . $a['token'])) . '">Manage or stop your alert</a></p>'
                : '<p>Your <strong>' . e(self::PLANS[$a['plan']]['label'] ?? $a['plan']) . '</strong> is active until <strong>' . e(format_date(gmdate('Y-m-d H:i:s', time() + $days * 86400), 'j M Y')) . '</strong>.</p>'
            . '<p>You will receive a ' . e(strtolower(self::FREQUENCIES[$a['frequency']] ?? 'digest')) . ' of new opportunities matching your preferences.</p>'
            . '<p><a href="' . e(url('job-alerts/manage/' . $a['token'])) . '">Manage your alert</a></p>') . ($note ? '<p>' . e($note) . '</p>' : '')
        ));
    }

    /** Send digests to active alerts that are due. Returns number sent. */
    public static function autoSend(): bool
    {
        return setting('alerts_auto_send', '1') === '1';
    }

    /**
     * Send digests to active alerts that are due. Returns number sent.
     * Runs from cron/mail.php every hour; does nothing (except expiry) while automatic sending is switched off,
     * unless $force is true (admin "send now").
     */
    public static function sendDue(int $max = 200, bool $force = false): int
    {
        DB::run("UPDATE job_alerts SET status = 'expired', updated_at = UTC_TIMESTAMP() WHERE status IN ('active','paused') AND expires_at < UTC_TIMESTAMP()");
        if (!$force && !self::autoSend()) {
            return 0;
        }
        $due = DB::all("SELECT * FROM job_alerts WHERE status = 'active' AND (
            last_sent_at IS NULL
            OR (frequency = 'daily' AND last_sent_at < UTC_TIMESTAMP() - INTERVAL 23 HOUR)
            OR (frequency = 'weekly' AND last_sent_at < UTC_TIMESTAMP() - INTERVAL 7 DAY)
            OR (frequency = 'monthly' AND last_sent_at < UTC_TIMESTAMP() - INTERVAL 30 DAY)
        ) ORDER BY last_sent_at IS NOT NULL, last_sent_at LIMIT " . max(1, $max));
        $sent = 0;
        foreach ($due as $a) {
            $since = $a['last_sent_at'] ?: gmdate('Y-m-d H:i:s', time() - 7 * 86400);
            $items = self::matches($a, $since);
            if ($items['jobs'] || $items['opps']) {
                if (Mailer::send($a['email'], self::subject($a, $items), self::digestHtml($a, $items), null, ['List-Unsubscribe' => '<' . url('job-alerts/manage/' . $a['token']) . '>'])) {
                    $sent++;
                    DB::run('UPDATE job_alerts SET last_sent_at = UTC_TIMESTAMP(), sent_count = sent_count + 1 WHERE id = ?', [$a['id']]);
                }
            } else {
                DB::run('UPDATE job_alerts SET last_sent_at = UTC_TIMESTAMP() WHERE id = ?', [$a['id']]);
            }
        }
        return $sent;
    }

    /** Preference columns from a posted form (public manage page and admin edit). */
    public static function prefsFromRequest(): array
    {
        $cats = array_values(array_intersect(\App\Core\Request::arr('categories'), DB::col("SELECT slug FROM categories WHERE kind = 'job'")));
        $types = array_values(array_intersect(\App\Core\Request::arr('opportunity_types'), array_keys(self::OPP_TYPES)));
        $modes = array_values(array_intersect(\App\Core\Request::arr('work_modes'), ['remote', 'hybrid', 'onsite']));
        $exp = \App\Core\Request::str('experience', 10);
        return [
            'positions' => mb_substr(implode(', ', self::terms(\App\Core\Request::str('positions', 500))), 0, 500) ?: null,
            'keywords' => mb_substr(implode(', ', self::terms(\App\Core\Request::str('keywords', 255))), 0, 255) ?: null,
            'opportunity_types' => implode(',', $types ?: ['jobs']),
            'categories' => implode(',', $cats) ?: null,
            'locations' => mb_substr(implode(',', array_filter(array_map(static fn ($l) => trim(preg_replace('/[^\p{L}\p{N} .-]/u', '', $l) ?? ''), explode(',', \App\Core\Request::str('locations', 400))))), 0, 500) ?: null,
            'work_modes' => implode(',', $modes) ?: null,
            'experience' => isset(JobQuery::EXPERIENCE[$exp]) ? $exp : null,
        ];
    }

    /** Popular positions offered as suggestions while typing (subscribers can type anything). */
    public const POSITION_SUGGESTIONS = [
        'Programme Manager', 'Programme Officer', 'Project Coordinator', 'Project Associate', 'Field Officer', 'Field Coordinator',
        'Monitoring & Evaluation Officer', 'MEAL Manager', 'Research Associate', 'Research Officer', 'Policy Analyst',
        'Fundraising Manager', 'Partnerships Manager', 'Grants Manager', 'CSR Manager', 'CSR Executive', 'Communications Officer',
        'Content Writer', 'Social Media Executive', 'Finance Officer', 'Accountant', 'HR Executive', 'HR Manager', 'Admin Officer',
        'Data Analyst', 'GIS Specialist', 'Trainer', 'Teacher', 'Education Coordinator', 'Public Health Specialist', 'Nutrition Officer',
        'Livelihoods Coordinator', 'Climate Specialist', 'WASH Officer', 'Gender Specialist', 'Child Protection Officer',
        'Consultant', 'State Programme Manager', 'District Coordinator', 'Block Coordinator', 'Community Mobiliser', 'Intern', 'Fellow',
    ];

    /** Splits "Programme Manager, M&E; Research" into clean, unique terms. */
    public static function terms(?string $s, int $max = 10): array
    {
        $out = [];
        foreach (preg_split('/[,;\n|]+/', (string) $s) ?: [] as $t) {
            $t = trim(preg_replace('/\s+/', ' ', $t) ?? '');
            $t = mb_substr(trim($t, " .-"), 0, 60);
            if (mb_strlen($t) >= 2 && !in_array(mb_strtolower($t), array_map('mb_strtolower', $out), true)) {
                $out[] = $t;
            }
        }
        return array_slice($out, 0, $max);
    }

    /**
     * New jobs/opportunities for one alert, best matches first.
     * Location, work mode, experience and job type narrow the pool; then each job is scored:
     *   typed position found in the title (+10, or +6 when all its words appear), keyword in the title (+5) or
     *   organisation/summary (+2), chosen cause area (+4). With no positions, keywords or cause areas, every new job matches.
     * Each matched job gets '_why' (what it matched) for the email.
     */
    public static function matches(array $a, string $since): array
    {
        $types = array_filter(explode(',', (string) $a['opportunity_types']));
        $positions = self::terms($a['positions'] ?? '');
        $keywords = self::terms($a['keywords'] ?? '');
        $cats = array_values(array_filter(explode(',', (string) $a['categories'])));
        $jobs = [];
        if (!$types || array_intersect($types, ['jobs', 'internships'])) {
            $f = [
                'mode' => array_filter(explode(',', (string) $a['work_modes'])),
                'exp' => (string) $a['experience'],
                'since' => $since,
            ];
            $et = array_filter(explode(',', (string) $a['employment_types']));
            if (in_array('internships', $types, true) && !in_array('jobs', $types, true)) {
                $et = ['INTERN'];
            }
            if ($et) {
                $f['type'] = $et;
            }
            $pool = [];
            $locs = array_filter(array_map('trim', explode(',', (string) $a['locations'])));
            foreach ($locs ?: [''] as $loc) {
                foreach (JobQuery::fromFilters($loc !== '' ? $f + ['location' => $loc] : $f)->fetch(300) as $j) {
                    $pool[$j['id']] = $j;
                }
            }
            $jobCats = [];
            if ($pool && $cats) {
                $p = [];
                foreach (DB::all('SELECT jc.job_id, c.slug FROM job_categories jc JOIN categories c ON c.id = jc.category_id WHERE jc.job_id IN ' . DB::in('j', array_keys($pool), $p), $p) as $r) {
                    $jobCats[(int) $r['job_id']][] = $r['slug'];
                }
            }
            $any = $positions || $keywords || $cats;
            foreach ($pool as $id => $j) {
                $title = mb_strtolower((string) $j['title']);
                $body = mb_strtolower($j['org_name'] . ' ' . $j['summary']);
                $score = 0;
                $why = [];
                foreach ($positions as $pos) {
                    $pl = mb_strtolower($pos);
                    if (str_contains($title, $pl)) {
                        $score += 10;
                        $why[] = $pos;
                        continue;
                    }
                    $words = array_filter(preg_split('/[^\p{L}\p{N}&]+/u', $pl) ?: [], static fn ($w) => mb_strlen($w) >= 3 && !in_array($w, ['and', 'the', 'for', 'with'], true));
                    if ($words && count(array_filter($words, static fn ($w) => str_contains($title, $w))) === count($words)) {
                        $score += 6;
                        $why[] = $pos;
                    }
                }
                foreach ($keywords as $kw) {
                    $kl = mb_strtolower($kw);
                    if (str_contains($title, $kl)) {
                        $score += 5;
                        $why[] = $kw;
                    } elseif (str_contains($body, $kl)) {
                        $score += 2;
                        $why[] = $kw;
                    }
                }
                if ($cats && array_intersect($cats, $jobCats[$id] ?? [])) {
                    $score += 4;
                }
                if ($any && $score === 0) {
                    continue;
                }
                $j['_score'] = $score;
                $j['_why'] = array_values(array_unique($why));
                $jobs[$id] = $j;
            }
            uasort($jobs, static fn ($x, $y) => [$y['_score'], $y['date_posted']] <=> [$x['_score'], $x['date_posted']]);
        }
        $opps = [];
        $map = ['fellowships' => 'fellowship', 'scholarships' => 'scholarship', 'grants' => 'grant', 'schemes' => 'scheme', 'tenders' => 'tender', 'events' => 'event'];
        $oppTypes = array_values(array_intersect_key($map, array_flip($types)));
        if ($oppTypes) {
            $p = ['since' => $since];
            $opps = DB::all("SELECT * FROM opportunities WHERE status = 'published' AND (publish_at IS NULL OR publish_at <= UTC_TIMESTAMP()) AND created_at > :since AND type IN " . DB::in('t', $oppTypes, $p) . ' ORDER BY created_at DESC LIMIT 20', $p);
        }
        $max = max(5, min(30, (int) setting('alert_max_items', 30)));
        return ['jobs' => array_slice(array_values($jobs), 0, $max), 'opps' => $opps];
    }
    /** Editable in Admin → Alerts → Email design. Placeholders: {name}, {count}, {site}, {until}. */
    public const DESIGN_DEFAULTS = [
        'alert_email_subject' => '{count} new opportunities for you – {site}',
        'alert_email_heading' => 'Your opportunity alert',
        'alert_email_intro' => 'Hi {name}, here are the latest opportunities matching your alert.',
        'alert_email_accent' => '#5a0718',
        'alert_email_cta_label' => 'See all new jobs',
        'alert_email_cta_url' => '',
        'alert_email_promo_html' => '',
        'alert_email_promo_position' => 'bottom',
        'alert_email_footer_note' => '',
        'alert_email_max_items' => '30',
    ];

    public static function design(string $key): string
    {
        return (string) setting($key, self::DESIGN_DEFAULTS[$key] ?? '');
    }

    private static function fill(string $tpl, array $a, int $count): string
    {
        return strtr($tpl, ['{name}' => $a['name'], '{count}' => (string) $count, '{site}' => (string) setting('site_name', 'NGO Hiring'),
            '{until}' => $a['expires_at'] ? format_date($a['expires_at'], 'j M Y') : '']);
    }

    private static function subject(array $a, array $items): string
    {
        $n = count($items['jobs']) + count($items['opps']);
        $s = self::fill(self::design('alert_email_subject'), $a, $n);
        return $n === 1 ? str_replace('1 new opportunities', '1 new opportunity', $s) : $s;
    }

    public static function previewSubject(array $a, array $items): string
    {
        return self::subject($a, $items);
    }

    public static function digestHtml(array $a, array $items): string
    {
        $accent = preg_match('/^#[0-9a-f]{6}$/i', self::design('alert_email_accent')) ? self::design('alert_email_accent') : '#5a0718';
        $max = max(5, min(60, (int) self::design('alert_email_max_items')));
        $items['jobs'] = array_slice($items['jobs'], 0, $max);
        $n = count($items['jobs']) + count($items['opps']);
        $promo = trim(self::design('alert_email_promo_html'));
        $promoBlock = $promo !== '' ? '<div style="background:#fff7ef;border:1px dashed #f3c9a3;border-radius:10px;padding:14px 16px;margin:0 0 16px">' . \App\Core\Sanitizer::html($promo) . '</div>' : '';
        $h = '<p>' . e(self::fill(self::design('alert_email_intro'), $a, $n)) . '</p>';
        if (self::design('alert_email_promo_position') === 'top') {
            $h .= $promoBlock;
        }
        foreach ($items['jobs'] as $j) {
            $h .= '<div style="border:1px solid #eadfce;border-radius:10px;padding:14px 16px;margin:0 0 12px"><a href="' . e(job_url($j)) . '" style="color:' . $accent . ';font-weight:700;font-size:16px;text-decoration:none">' . e($j['title']) . '</a>'
                . '<div style="color:#5e4b3d;font-size:13px;margin-top:4px">' . e($j['org_name']) . ($j['city'] ? ' · ' . e($j['city']) : '') . ($j['work_mode'] ? ' · ' . e(work_mode_label($j['work_mode'])) : '')
                . ($j['valid_through'] ? ' · Apply by ' . e(format_date($j['valid_through'])) : '') . '</div>'
                . (!empty($j['_why']) ? '<div style="color:#2f6b3a;font-size:12px;margin-top:6px">✓ Matches: ' . e(implode(', ', array_slice($j['_why'], 0, 3))) . '</div>' : '') . '</div>';
        }
        foreach ($items['opps'] as $o) {
            $path = opportunity_types()[$o['type']]['path'] ?? 'fellowships';
            $h .= '<div style="border:1px solid #eadfce;border-radius:10px;padding:14px 16px;margin:0 0 12px"><span style="font-size:11px;text-transform:uppercase;color:#c95a06;font-weight:700">' . e(opportunity_types()[$o['type']]['single'] ?? '') . '</span><br>'
                . '<a href="' . e(url($path . '/' . $o['slug'])) . '" style="color:' . $accent . ';font-weight:700;font-size:16px;text-decoration:none">' . e($o['title']) . '</a></div>';
        }
        $cta = self::design('alert_email_cta_label');
        if ($cta !== '') {
            $ctaUrl = \App\Core\Sanitizer::url(self::design('alert_email_cta_url')) ?: url('jobs', ['posted' => $a['frequency'] === 'daily' ? '1' : '7']);
            $h .= '<p style="text-align:center;margin:22px 0"><a href="' . e($ctaUrl) . '" style="display:inline-block;background:' . $accent . ';color:#fff;padding:12px 22px;border-radius:999px;text-decoration:none;font-weight:700">' . e($cta) . '</a></p>';
        }
        if (self::design('alert_email_promo_position') !== 'top') {
            $h .= $promoBlock;
        }
        $note = trim(self::fill(self::design('alert_email_footer_note'), $a, $n));
        $footer = ($note !== '' ? e($note) . '<br>' : '') . 'Your alert is active until ' . e(format_date($a['expires_at'], 'j M Y')) . '. <a href="' . e(url('job-alerts/manage/' . $a['token'])) . '" style="color:#7a6a5c">Manage or stop alerts</a>';
        return Mailer::template(self::fill(self::design('alert_email_heading'), $a, $n), $h, $footer);
    }
}
