<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Security;

final class NewsletterService
{
    /** @return string status: confirm_sent | subscribed | already */
    public static function subscribe(string $email, ?string $name, string $source): string
    {
        $email = strtolower(trim($email));
        $existing = DB::one('SELECT * FROM newsletter_subscribers WHERE email = ?', [$email]);
        $double = setting('newsletter_double_optin', '1') === '1';
        $now = now_utc();
        if ($existing && $existing['status'] === 'subscribed') {
            return 'already';
        }
        $token = $existing['token'] ?? sha1(random_bytes(20));
        if ($existing) {
            DB::update('newsletter_subscribers', ['status' => $double ? 'pending' : 'subscribed', 'name' => $name ?: $existing['name'], 'confirmed_at' => $double ? null : $now, 'updated_at' => $now], 'id = :id', ['id' => $existing['id']]);
        } else {
            DB::insert('newsletter_subscribers', [
                'email' => $email, 'name' => $name, 'status' => $double ? 'pending' : 'subscribed', 'token' => $token, 'source' => mb_substr($source, 0, 60),
                'ip_hash' => Request::ipHash(), 'confirmed_at' => $double ? null : $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        if ($double) {
            $link = url('newsletter/confirm/' . $token);
            Mailer::send($email, 'Confirm your subscription to ' . setting('site_name', 'NGO Hiring'), Mailer::template(
                'One click to confirm',
                '<p>Thanks for subscribing to the ' . e(setting('site_name', 'NGO Hiring')) . ' newsletter — handpicked NGO jobs, fellowships and career tips.</p>'
                . '<p style="margin:24px 0"><a href="' . e($link) . '" style="background:#5a0718;color:#fff;padding:12px 22px;border-radius:999px;text-decoration:none;font-weight:600">Confirm my subscription</a></p>'
                . '<p style="font-size:13px;color:#7a6a5c">If you did not request this, ignore this email.</p>'
            ));
            return 'confirm_sent';
        }
        return 'subscribed';
    }

    public static function unsubscribeLink(string $token): string
    {
        return url('newsletter/unsubscribe/' . $token);
    }

    /** Queue a campaign for all subscribed recipients. */
    public static function queue(int $campaignId): int
    {
        DB::run("INSERT IGNORE INTO newsletter_queue (campaign_id, subscriber_id, status) SELECT ?, id, 'pending' FROM newsletter_subscribers WHERE status = 'subscribed'", [$campaignId]);
        $n = (int) DB::val('SELECT COUNT(*) FROM newsletter_queue WHERE campaign_id = ?', [$campaignId]);
        DB::update('newsletter_campaigns', ['status' => 'queued', 'recipients_total' => $n, 'updated_at' => now_utc()], 'id = :id', ['id' => $campaignId]);
        return $n;
    }

    public static function render(array $campaign, ?array $sub): string
    {
        $blocks = json_decode((string) ($campaign['blocks'] ?? ''), true);
        if (is_array($blocks) && $blocks) {
            static $memo = [];
            $key = md5((string) $campaign['blocks']);
            $memo[$key] ??= Blocks::email(Blocks::normalize((string) $campaign['blocks']), null);
            $rows = str_replace(['{{name}}', '{{ name }}'], e(trim((string) ($sub['name'] ?? '')) ?: 'there'), $memo[$key]);
            return self::document(self::subject((string) $campaign['subject']), (string) ($campaign['preheader'] ?? ''), $rows, $sub);
        }
        $body = (string) $campaign['body_html'];
        if ((int) $campaign['include_latest_jobs'] === 1) {
            $jobs = JobQuery::fromFilters([])->fetch(8);
            if ($jobs) {
                $body .= '<h2 style="font-size:18px;color:#5a0718;margin-top:28px">Latest opportunities</h2>';
                foreach ($jobs as $j) {
                    $body .= '<p style="margin:0 0 14px"><a href="' . e(job_url($j)) . '" style="color:#341c0e;font-weight:600">' . e($j['title']) . '</a><br><span style="color:#7a6a5c;font-size:13px">'
                        . e($j['org_name']) . ($j['city'] ? ' · ' . e($j['city']) : '') . '</span></p>';
                }
            }
        }
        $name = $sub['name'] ?? '';
        $body = str_replace(['{{name}}', '{{ name }}'], e($name ?: 'there'), $body);
        $footer = 'You subscribed to the ' . e(setting('site_name', 'NGO Hiring')) . ' newsletter.'
            . ($sub ? ' <a href="' . e(self::unsubscribeLink($sub['token'])) . '" style="color:#7a6a5c">Unsubscribe</a>' : '');
        return Mailer::template((string) $campaign['subject'], $body, $footer);
    }

    /** Replace {{date}} / {{month}} in subject lines (IST). */
    public static function subject(string $s): string
    {
        return str_replace(['{{date}}', '{{month}}'], [format_date(now_utc(), 'j M Y'), format_date(now_utc(), 'F Y')], $s);
    }

    /** Footer links shown in every newsletter. */
    public static function footerLinks(): array
    {
        return [
            ['NGO Hiring', 'Browse all NGO & development jobs', url('/')],
            ['Development Wala job board', 'More social-sector jobs', (string) setting('nl_link_board', 'https://developmentwala.org')],
            ['Recruitment services', 'Hire with Development Wala', (string) setting('nl_link_recruit', 'https://developmentwala.com')],
            ['Career guidance', '1:1 session with ' . setting('founder_name', 'Kumar Preetam Puri'), (string) setting('nl_link_topmate', 'https://topmate.io/kr_preetam_puri')],
        ];
    }

    public static function whatsappUrl(): string
    {
        return trim((string) setting('social_whatsapp', '')) ?: url('/');
    }

    /** Full newsletter email: fixed brand header, the blocks, fixed footer with links + WhatsApp button. */
    public static function document(string $subject, string $preheader, string $rows, ?array $sub): string
    {
        $site = e((string) setting('site_name', 'NGO Hiring'));
        $home = e(url('/'));
        $host = e((string) (parse_url(base_url(), PHP_URL_HOST) ?: 'ngohiring.org'));
        $tagline = e((string) setting('newsletter_tagline', "Jobs, fellowships & opportunities in India's development sector"));
        $cells = '';
        foreach (self::footerLinks() as $i => [$t, $d, $href]) {
            $cells .= ($i % 2 === 0 ? '<tr>' : '') . '<td class="nl-col" width="50%" valign="top" style="padding:0 6px 12px;width:50%"><a href="' . e($href) . '" style="display:block;text-decoration:none;border:1px solid #eadfce;border-radius:12px;padding:12px 14px;background:#fff">'
                . '<span style="display:block;font-weight:700;font-size:14px;color:#5a0718">' . e($t) . ' →</span><span style="display:block;font-size:12px;color:#7a6a5c;margin-top:2px">' . e($d) . '</span></a></td>' . ($i % 2 === 1 ? '</tr>' : '');
        }
        $unsub = $sub && !empty($sub['token']) ? ' · <a href="' . e(self::unsubscribeLink((string) $sub['token'])) . '" style="color:#7a6a5c">Unsubscribe</a>' : '';
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="x-apple-disable-message-reformatting"><title>' . e($subject) . '</title>'
            . '<style>body{margin:0;padding:0}a{color:#a8430a}img{border:0;outline:none}@media only screen and (max-width:620px){.nl-wrap{width:100%!important;border-radius:0!important}.nl-col{display:block!important;width:100%!important;box-sizing:border-box}.nl-pad{padding-left:18px!important;padding-right:18px!important}.nl-hide{display:none!important}}</style></head>'
            . '<body style="margin:0;background:#f4efe7;font-family:Segoe UI,Helvetica,Arial,sans-serif;color:#341c0e">'
            . ($preheader !== '' ? '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">' . e($preheader) . str_repeat('&nbsp;&zwnj;', 40) . '</div>' : '')
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4efe7"><tr><td align="center" style="padding:20px 10px">'
            . '<table role="presentation" class="nl-wrap" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #eadfce">'
            // Header: website info
            . '<tr><td class="nl-pad" style="padding:20px 32px 16px;border-bottom:3px solid #c95a06"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
            . '<td valign="middle"><a href="' . $home . '"><img src="' . e(url('assets/img/logo-400.png')) . '" alt="' . $site . '" width="150" style="display:block;width:150px;height:auto"></a></td>'
            . '<td valign="middle" align="right" class="nl-hide" style="font-size:12px;line-height:1.45;color:#7a6a5c">' . $tagline . '<br><a href="' . $home . '" style="color:#a8430a;font-weight:700;text-decoration:none">' . $host . '</a></td>'
            . '</tr></table></td></tr>'
            . '<tr><td style="height:24px;font-size:0;line-height:0">&nbsp;</td></tr>'
            . $rows
            // Footer: links + WhatsApp
            . '<tr><td class="nl-pad" style="padding:8px 32px 0"><div style="border-top:1px solid #eadfce;font-size:0;line-height:0">&nbsp;</div></td></tr>'
            . '<tr><td class="nl-pad" style="padding:18px 26px 4px"><div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;font-weight:700;color:#c95a06;margin:0 6px 10px">More from us</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $cells . '</table></td></tr>'
            . '<tr><td class="nl-pad" style="padding:6px 32px 26px">' . Blocks::emailButton('Join our WhatsApp channel', self::whatsappUrl(), 'whatsapp', true) . '</td></tr>'
            . '<tr><td class="nl-pad" style="padding:18px 32px;background:#fbf8f3;font-size:12px;line-height:1.6;color:#7a6a5c;text-align:center">'
            . 'You are receiving this because you subscribed to the ' . $site . ' newsletter at <a href="' . $home . '" style="color:#7a6a5c">' . $host . '</a>.' . $unsub
            . '<br>Questions? Write to <a href="mailto:' . e(public_email()) . '" style="color:#7a6a5c">' . e(public_email()) . '</a></td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    /** Default content for a new campaign: matches the weekly update layout. */
    public static function defaultBlocks(): array
    {
        return [
            ['type' => 'heading', 'kicker' => '', 'text' => 'Weekly update', 'size' => 'xl', 'align' => 'left'],
            ['type' => 'text', 'html' => '<p>Dear Development Professionals,</p><p>Here are this week\'s handpicked roles from NGOs, foundations and social enterprises across India and beyond. Apply early — many close within days.</p>', 'align' => 'left'],
            ['type' => 'jobs', 'title' => 'Latest opportunities', 'count' => 7, 'days' => 7, 'jtype' => '', 'category' => '', 'remote' => 0, 'featured' => 0, 'more' => 'See all opportunities'],
            ['type' => 'button', 'label' => 'Browse all jobs', 'url' => url('jobs'), 'style' => 'primary', 'align' => 'center'],
        ];
    }

    /** Next send time (UTC) for a repeating campaign: weekday 1-7 + HH:MM in IST, strictly after $after. */
    public static function nextRun(int $day, string $time, int $weeks = 1, ?int $after = null, ?int $prevDue = null): string
    {
        $tz = new \DateTimeZone('Asia/Kolkata');
        $after ??= time();
        if ($prevDue) {
            $ts = $prevDue + max(1, $weeks) * 7 * 86400;
            while ($ts <= $after) {
                $ts += max(1, $weeks) * 7 * 86400;
            }
            return gmdate('Y-m-d H:i:s', $ts);
        }
        [$h, $m] = array_map('intval', explode(':', $time . ':0'));
        $now = (new \DateTimeImmutable('@' . $after))->setTimezone($tz);
        $d = $now->setTime($h, $m);
        $d = $d->modify('+' . ((max(1, min(7, $day)) - (int) $d->format('N') + 7) % 7) . ' days');
        if ($d->getTimestamp() <= $after) {
            $d = $d->modify('+7 days');
        }
        return gmdate('Y-m-d H:i:s', $d->getTimestamp());
    }

    /** True when every "Latest opportunities" block has something to show (or there is none). */
    public static function hasFreshListings(array $campaign): bool
    {
        foreach (Blocks::normalize((string) ($campaign['blocks'] ?? '')) as $b) {
            if ($b['type'] === 'jobs' && !Blocks::jobs($b)) {
                return false;
            }
        }
        return true;
    }

    /** Start due one-off scheduled campaigns and repeating ones. Called by the hourly mail cron. */
    public static function runSchedules(): int
    {
        $n = 0;
        try {
            foreach (DB::all("SELECT id FROM newsletter_campaigns WHERE status = 'scheduled' AND scheduled_at <= UTC_TIMESTAMP()") as $c) {
                self::queue((int) $c['id']);
                $n++;
            }
            foreach (DB::all("SELECT * FROM newsletter_campaigns WHERE status = 'recurring' AND next_run_at IS NOT NULL AND next_run_at <= UTC_TIMESTAMP()") as $c) {
                $due = (int) strtotime($c['next_run_at'] . ' UTC');
                DB::update('newsletter_campaigns', ['next_run_at' => self::nextRun((int) $c['repeat_day'], (string) $c['repeat_time'], 1, max(time(), $due + (max(1, (int) $c['repeat_weeks']) * 7 - 1) * 86400)), 'last_run_at' => now_utc(), 'updated_at' => now_utc()], 'id = :id', ['id' => $c['id']]);
                if ((int) $c['skip_if_empty'] === 1 && !self::hasFreshListings($c)) {
                    continue;
                }
                $child = DB::insert('newsletter_campaigns', [
                    'subject' => mb_substr(self::subject((string) $c['subject']), 0, 200), 'preheader' => $c['preheader'], 'body_html' => '', 'blocks' => $c['blocks'],
                    'include_latest_jobs' => 0, 'status' => 'draft', 'parent_id' => $c['id'], 'created_by' => $c['created_by'], 'created_at' => now_utc(), 'updated_at' => now_utc(),
                ]);
                self::queue($child);
                $n++;
            }
        } catch (\Throwable $e) {
            error_log('[newsletter schedules] ' . $e->getMessage());
        }
        return $n;
    }

    /** Send a bounded batch from the queue. */
    public static function processQueue(int $max = 120): int
    {
        $sent = 0;
        $campaigns = DB::all("SELECT * FROM newsletter_campaigns WHERE status IN ('queued','sending') AND (scheduled_at IS NULL OR scheduled_at <= UTC_TIMESTAMP()) ORDER BY id");
        foreach ($campaigns as $c) {
            DB::run("UPDATE newsletter_campaigns SET status = 'sending' WHERE id = ?", [$c['id']]);
            $rows = DB::all("SELECT q.id qid, s.* FROM newsletter_queue q JOIN newsletter_subscribers s ON s.id = q.subscriber_id
                             WHERE q.campaign_id = ? AND q.status = 'pending' AND q.attempts < 3 AND s.status = 'subscribed' ORDER BY q.id LIMIT " . max(1, $max - $sent), [$c['id']]);
            foreach ($rows as $r) {
                $ok = Mailer::send($r['email'], (string) $c['subject'], self::render($c, $r), null, [
                    'List-Unsubscribe' => '<' . self::unsubscribeLink($r['token']) . '>',
                    'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
                ]);
                DB::run('UPDATE newsletter_queue SET status = ?, attempts = attempts + 1, error = ?, sent_at = ? WHERE id = ?',
                    [$ok ? 'sent' : 'pending', $ok ? null : mb_substr(Mailer::$lastError, 0, 500), $ok ? now_utc() : null, $r['qid']]);
                if ($ok) {
                    $sent++;
                }
            }
            DB::run("UPDATE newsletter_queue SET status = 'failed' WHERE campaign_id = ? AND status = 'pending' AND attempts >= 3", [$c['id']]);
            $left = (int) DB::val("SELECT COUNT(*) FROM newsletter_queue WHERE campaign_id = ? AND status = 'pending'", [$c['id']]);
            DB::run('UPDATE newsletter_campaigns SET sent_count = (SELECT COUNT(*) FROM newsletter_queue WHERE campaign_id = ? AND status = "sent"),
                     failed_count = (SELECT COUNT(*) FROM newsletter_queue WHERE campaign_id = ? AND status = "failed"), status = ?, sent_at = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
                [$c['id'], $c['id'], $left === 0 ? 'sent' : 'sending', $left === 0 ? now_utc() : null, $c['id']]);
            if ($sent >= $max) {
                break;
            }
        }
        return $sent;
    }

    public static function token(): string
    {
        return sha1(Security::token(20));
    }
}
