<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Services\Ads;
use App\Services\JobQuery;
use App\Services\Landings;
use App\Services\Sitemap;

/** sitemap index + child sitemaps, robots.txt, ads.txt, RSS, manifest, optional web cron. */
final class SeoController extends Controller
{
    private function xmlHeaders(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=1800');
        header('X-Robots-Tag: noindex');
    }

    /** /sitemap.xml: the sitemap index (one child file per content type). */
    public function index(): void
    {
        $this->xmlHeaders();
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (Sitemap::names() as $n) {
            $mod = Sitemap::lastmod($n);
            echo '<sitemap><loc>' . e(url('sitemap-' . $n . '.xml')) . '</loc>' . ($mod ? '<lastmod>' . gmdate('c', (int) strtotime($mod . ' UTC')) . '</lastmod>' : '') . '</sitemap>' . "\n";
        }
        echo '</sitemapindex>';
    }

    /** /sitemap-jobs.xml, /sitemap-locations.xml … */
    public function sitemapFile(array $p): void
    {
        $urls = Sitemap::urls($p['name']);
        if ($urls === null) {
            abort(404);
        }
        $this->xmlHeaders();
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $mod]) {
            echo '<url><loc>' . e($loc) . '</loc>' . ($mod ? '<lastmod>' . gmdate('c', (int) strtotime($mod . ' UTC')) . '</lastmod>' : '') . '</url>' . "\n";
        }
        echo '</urlset>';
    }

    /** Old /sitemaps/<name>.xml addresses → the new files (301). */
    public function sitemap(array $p): void
    {
        $map = ['pages' => 'pages', 'landings' => 'categories', 'organisations' => 'organisations', 'opportunities' => 'fellowships', 'posts' => 'blogs'];
        $name = $map[$p['name']] ?? (preg_match('/^jobs-(\d+)$/', $p['name'], $m) ? ((int) $m[1] === 1 ? 'jobs' : 'jobs-' . (int) $m[1]) : null);
        if ($name === null) {
            abort(404);
        }
        redirect(url('sitemap-' . $name . '.xml'), 301);
    }

    /** Crawlers that may read public pages. Search engines always; AI assistants unless switched off in SEO settings. */
    public const AI_CRAWLERS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User',
        'Google-Extended', 'Applebot-Extended', 'Amazonbot', 'meta-externalagent', 'DuckAssistBot', 'MistralAI-User', 'cohere-ai', 'YouBot', 'CCBot'];
    private const PRIVATE_PATHS = ['/adminhiring', '/account', '/go/', '/api/', '/job-alerts/pay/', '/job-alerts/manage/', '/newsletter/', '/cron/', '/install/', '/promo/', '/webhooks/', '/region'];

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        if (env('APP_ENV', 'production') !== 'production') {
            echo "# Not the live site: nothing may be indexed.\nUser-agent: *\nDisallow: /\n";
            return;
        }
        $rules = "Allow: /\n" . implode('', array_map(static fn ($p) => 'Disallow: ' . $p . "\n", self::PRIVATE_PATHS));
        echo "# " . setting('site_name', 'NGO Hiring') . " – public pages may be crawled by search engines and AI assistants.\n";
        echo "User-agent: *\n" . $rules . "\n";
        $ai = setting('seo_allow_ai_crawlers', '1') === '1';
        echo $ai ? "# AI assistants and answer engines (see /llms.txt for a summary of the site)\n" : "# AI crawlers are switched off in Admin → SEO → Settings\n";
        foreach (self::AI_CRAWLERS as $bot) {
            echo 'User-agent: ' . $bot . "\n";
        }
        echo ($ai ? $rules : "Disallow: /\n") . "\n";
        echo 'Sitemap: ' . url('sitemap.xml') . "\n";
    }

    /** /llms.txt: a plain summary of the site for AI assistants (llmstxt.org format). */
    public function llms(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        $site = (string) setting('site_name', 'NGO Hiring');
        $out = '# ' . $site . "\n\n> " . \App\Controllers\HomeController::DESCRIPTION . "\n\n";
        $out .= 'Live jobs: ' . JobQuery::visibleCount() . '. Listings are collected twice a day from employers\' own career pages and official job-board APIs, checked against Google\'s job-posting requirements, and removed when they close. '
            . 'Every listing links to the employer\'s own application page. Applying is free.' . "\n\n";
        $out .= "## Main pages\n- [All NGO and development sector jobs](" . url('jobs') . ")\n- [Browse jobs by city, state, country and sector](" . url('browse-jobs') . ")\n- [Organisations hiring](" . url('organisations') . ")\n";
        foreach (Sitemap::names() as $n) {
            if (isset(Sitemap::OPP_FILES[$n])) {
                $t = opportunity_types()[Sitemap::OPP_FILES[$n]];
                $out .= '- [' . $t['label'] . '](' . url($t['path']) . ")\n";
            }
        }
        $out .= '- [Recruitment services for NGOs](' . url('services') . ")\n- [About](" . url('about') . ")\n- [Founder](" . url('founder') . ")\n\n";
        $land = Landings::indexable();
        uasort($land, static fn ($a, $b) => $b['count'] <=> $a['count']);
        $out .= "## Popular job pages\n";
        foreach (array_slice($land, 0, 30) as $l) {
            $out .= '- [' . ucfirst($l['label']) . '](' . url($l['path']) . '): ' . $l['count'] . " live jobs\n";
        }
        $out .= "\n## Latest jobs\n";
        foreach (JobQuery::fromFilters([])->fetch(25) as $j) {
            $out .= '- [' . $j['title'] . ' – ' . $j['org_name'] . '](' . job_url($j) . ')' . ($j['city'] ? ', ' . $j['city'] : '') . "\n";
        }
        $out .= "\n## For machines\n- [Sitemap](" . url('sitemap.xml') . ")\n- [Jobs RSS feed](" . url('feed/jobs.xml') . ")\n";
        echo $out;
    }

    /** IndexNow key file (Bing, Yandex, Seznam, Naver…): proves this site owns the key. */
    public function indexNowKey(): void
    {
        $key = \App\Services\IndexNow::key();
        if ($key === '') {
            abort(404);
        }
        header('Content-Type: text/plain; charset=utf-8');
        echo $key;
    }
    public function adsTxt(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo Ads::adsTxt();
    }

    public function feed(): void
    {
        header('Content-Type: application/rss+xml; charset=utf-8');
        header('Cache-Control: public, max-age=1800');
        $jobs = JobQuery::fromFilters([])->fetch(50);
        echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>';
        echo '<title>' . e(setting('site_name', 'NGO Hiring')) . ' – Latest NGO Jobs</title><link>' . e(url('jobs')) . '</link>';
        echo '<atom:link href="' . e(url('feed/jobs.xml')) . '" rel="self" type="application/rss+xml"/><description>' . e(setting('site_description', '')) . '</description><language>en-in</language>';
        foreach ($jobs as $j) {
            echo '<item><title>' . e($j['title'] . ' – ' . $j['org_name']) . '</title><link>' . e(job_url($j)) . '</link><guid>' . e(job_url($j)) . '</guid>'
                . '<pubDate>' . gmdate('r', (int) strtotime(($j['date_posted'] ?: now_utc()) . ' UTC')) . '</pubDate><description>' . e(str_limit($j['summary'], 300)) . '</description></item>';
        }
        echo '</channel></rss>';
    }

    public function manifest(): void
    {
        header('Content-Type: application/manifest+json');
        echo json_encode([
            'name' => setting('site_name', 'NGO Hiring'), 'short_name' => 'NGO Hiring', 'start_url' => '/', 'display' => 'standalone',
            'background_color' => '#fbf8f3', 'theme_color' => '#5a0718',
            'icons' => [['src' => url('assets/img/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'], ['src' => url('assets/img/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png']],
        ], JSON_UNESCAPED_SLASHES);
    }

    /** For hosts without CLI cron access: protected by a long secret token and rate limiting. */
    public function webCron(array $p): void
    {
        $token = (string) env('CRON_TOKEN', '');
        if (strlen($token) < 16 || !hash_equals($token, $p['token'])) {
            abort(404);
        }
        if (!\App\Core\Security::rateLimit('webcron:' . $p['task'], 1, 600)) {
            \App\Core\Security::tooMany();
        }
        @set_time_limit(300);
        header('Content-Type: text/plain');
        if ($p['task'] === 'scrape') {
            $r = (new \App\Services\Scraper\Pipeline())->run('cron');
            echo json_encode($r);
        } else {
            \App\Services\CandidateService::expireSpotlights();
            $g = \App\Services\GoogleIndexing::sync(60);
            echo 'google=' . ($g['skipped'] ? 'off ' : $g['updated'] . '/' . $g['deleted'] . ' ');
            $x = \App\Services\IndexNow::sync();
            echo 'indexnow=' . ($x['skipped'] ? 'off ' : $x['sent'] . ' ');
            echo 'alerts=' . \App\Services\AlertService::sendDue(100) . ' campaigns=' . \App\Services\NewsletterService::runSchedules() . ' newsletter=' . \App\Services\NewsletterService::processQueue(60);
        }
    }
}
