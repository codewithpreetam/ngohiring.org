<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Paginator;
use App\Services\Seo;

final class OpportunityController extends Controller
{
    private const VIS = "status = 'published' OR (status = 'scheduled' AND publish_at <= UTC_TIMESTAMP())";

    private const COPY = [
        'fellowship' => ['h1' => 'Fellowships in Asia & Worldwide', 'title' => 'Fellowships for Social Sector & Development Professionals', 'desc' => 'Latest fellowships across Asia and worldwide for young professionals, researchers and changemakers — government, CSR, foundation and international fellowships with eligibility and deadlines.'],
        'scholarship' => ['h1' => 'Scholarships', 'title' => 'Scholarships for Students in Asia & Worldwide', 'desc' => 'Find scholarships for students from Asia and around the world — undergraduate, postgraduate, PhD and international scholarships with eligibility, award amount and deadlines.'],
        'grant' => ['h1' => 'Grants & Funding Opportunities for NGOs', 'title' => 'Grants for NGOs, Calls for Proposals & CSR Funding', 'desc' => 'Open grants, calls for proposals, CSR funding and donor opportunities for NGOs, social enterprises and researchers in Asia and worldwide.'],
        'event' => ['h1' => 'Social Sector Events, Conferences & Webinars', 'title' => 'NGO & Development Sector Events, Webinars and Info Days', 'desc' => 'Upcoming conferences, webinars, trainings, camps and funding info days for NGO and development professionals in Asia and worldwide, with dates and how to register.'],
        'tender' => ['h1' => 'Tenders, RFPs & Expressions of Interest', 'title' => 'Development Tenders, RFPs & EOIs in Asia & Worldwide', 'desc' => 'Open tenders, requests for proposals and expressions of interest for consultants, firms and NGOs, from World Bank-financed projects and development organisations across Asia and worldwide.'],
        'scheme' => ['h1' => 'Government Schemes & Development Programmes', 'title' => 'Government Schemes & Development Programmes in India', 'desc' => 'Central and state government schemes and development programmes — eligibility, benefits and how to apply, explained simply.'],
    ];

    public function hub(): void
    {
        $counts = [];
        foreach (DB::all('SELECT type, COUNT(*) n FROM opportunities WHERE (' . self::VIS . ') GROUP BY type') as $r) {
            $counts[$r['type']] = (int) $r['n'];
        }
        $crumbs = ['Home' => url('/'), 'Opportunities' => null];
        $this->render('opportunities/hub', [
            'seo' => ['title' => 'Fellowships, Scholarships, Grants, Tenders & RFPs', 'description' => 'All development sector opportunities in one place: fellowships, scholarships, grants for NGOs, tenders, RFPs and expressions of interest.'],
            'ld' => [Seo::breadcrumbLd($crumbs)], 'crumbs' => $crumbs, 'counts' => $counts,
            'closing' => DB::all('SELECT * FROM opportunities WHERE (' . self::VIS . ') AND deadline >= UTC_TIMESTAMP() ORDER BY deadline ASC LIMIT 8'),
        ], 'listing', 600);
    }

    public function index(string $type): void
    {
        $meta = opportunity_types()[$type];
        $copy = self::COPY[$type];
        $q = mb_substr(trim((string) (is_string($_GET['q'] ?? null) ? $_GET['q'] : '')), 0, 100);
        $status = in_array($_GET['status'] ?? '', ['open', 'closing'], true) ? $_GET['status'] : '';
        $cat = is_string($_GET['category'] ?? null) ? slugify($_GET['category']) : '';
        $where = ['type = :type', '(' . self::VIS . ')'];
        $params = ['type' => $type];
        if ($q !== '') {
            $where[] = '(title LIKE :q OR provider LIKE :q2 OR overview LIKE :q3)';
            $params += ['q' => "%{$q}%", 'q2' => "%{$q}%", 'q3' => "%{$q}%"];
        }
        if ($status === 'closing') {
            $where[] = 'deadline BETWEEN UTC_TIMESTAMP() AND UTC_TIMESTAMP() + INTERVAL 14 DAY';
        }
        if ($cat !== '') {
            $where[] = 'category_id = (SELECT id FROM categories WHERE slug = :cat LIMIT 1)';
            $params['cat'] = $cat;
        }
        // Tenders: filter by kind of notice and region; open notices only; Asia first by default.
        $kind = $region = '';
        $order = 'is_featured DESC, (deadline IS NULL), deadline ASC, id DESC';
        $consult = [];
        // Every type: filter by world region; otherwise Asia first (schemes are national, so left as they are).
        if ($type !== 'scheme') {
            $region = isset(\App\Services\JobQuery::REGIONS[$_GET['region'] ?? '']) ? $_GET['region'] : '';
            $inRegion = \App\Services\Tenders::regionSql($region ?: 'asia');
            if ($region !== '') {
                $where[] = $inRegion;
            } else {
                $order = "is_featured DESC, {$inRegion} DESC, (deadline IS NULL), deadline ASC, id DESC";
            }
        }
        if ($type === 'tender') {
            $where[] = '(deadline IS NULL OR deadline >= UTC_TIMESTAMP())';
            $kind = isset(\App\Services\Tenders::KINDS[$_GET['kind'] ?? '']) ? $_GET['kind'] : '';
            if ($kind !== '') {
                $where[] = 'notice_type = :kind';
                $params['kind'] = \App\Services\Tenders::KINDS[$kind];
            }
            $consult = \App\Services\JobQuery::fromFilters(['type' => ['CONTRACTOR']])->fetch(6);
        } elseif ($type !== 'scheme') {
            // Closed items are kept a while for their pages, but listings show what is still open.
            $where[] = '(deadline IS NULL OR deadline >= UTC_TIMESTAMP())';
        }
        if ($type === 'event') {
            $where[] = '(COALESCE(event_end, deadline) IS NULL OR COALESCE(event_end, deadline) >= UTC_TIMESTAMP())';
            $order = $region !== '' ? 'is_featured DESC, (event_start IS NULL), event_start ASC, id DESC' : 'is_featured DESC, ' . \App\Services\Tenders::regionSql('asia') . ' DESC, (event_start IS NULL), event_start ASC, id DESC';
        }
        $w = implode(' AND ', $where);
        $total = (int) DB::val("SELECT COUNT(*) FROM opportunities WHERE {$w}", $params);
        $pg = new Paginator($total, 18);
        $items = DB::all("SELECT * FROM opportunities WHERE {$w} ORDER BY {$order} LIMIT {$pg->perPage} OFFSET {$pg->offset}", $params);
        $crumbs = ['Home' => url('/'), 'Opportunities' => url('opportunities'), $meta['label'] => null];
        $this->render('opportunities/index', [
            'seo' => [
                'title' => $copy['title'] . ' (' . Seo::monthYear() . ')' . ($pg->page > 1 ? ' – Page ' . $pg->page : ''),
                'description' => $copy['desc'],
                'canonical' => url($meta['path']) . ($pg->page > 1 ? '?page=' . $pg->page : ''),
                // Empty or filtered listings stay out of the index.
                'robots' => ($q !== '' || $status || $cat || $kind || $region || $total === 0) ? Seo::NOINDEX : null,
            ],
            'ld' => [Seo::breadcrumbLd($crumbs)], 'crumbs' => $crumbs,
            'type' => $type, 'meta' => $meta, 'copy' => $copy, 'items' => $items, 'pg' => $pg, 'total' => $total, 'q' => $q, 'status' => $status, 'kind' => $kind, 'region' => $region, 'consult' => $consult,
        ], 'listing', 600);
    }

    /** "Provider: overview. Deadline: 31 Jan 2027." from the record's own fields (nothing invented). */
    private static function description(array $o, bool $open): string
    {
        $lead = ($o['provider'] ? $o['provider'] . ': ' : '') . ($o['overview'] ?: plain_text((string) $o['description']));
        $tail = !$open ? ' Applications have closed.' : ($o['deadline'] ? ' Deadline: ' . format_date($o['deadline']) . '.' : '');
        return Seo::fit(Seo::fit($lead, 160 - mb_strlen($tail)) . $tail, 160);
    }

    /**
     * A long title that starts like another listing's ("Contratação de consultor individual para … mamíferos" /
     * "… peixes") keeps its first words and then the part where it differs, so every page title is unique once shortened.
     */
    private static function distinctTitle(array $o): string
    {
        $t = trim((string) $o['title']);
        if (mb_strlen($t) <= 65) {
            return $t;
        }
        $twin = DB::val('SELECT title FROM opportunities WHERE type = ? AND id <> ? AND LEFT(title, 40) = LEFT(?, 40) LIMIT 1', [$o['type'], $o['id'], $t]);
        if (!is_string($twin)) {
            return $t;
        }
        $n = 0;
        $max = min(mb_strlen($t), mb_strlen($twin));
        while ($n < $max && mb_substr($t, $n, 1) === mb_substr($twin, $n, 1)) {
            $n++;
        }
        $words = preg_split('/\s+/u', $t) ?: [];
        $head = implode(' ', array_slice($words, 0, 4));
        // Start the distinct part one word before the first difference, for context.
        $before = mb_substr($t, 0, $n);
        $cut = mb_strrpos(rtrim(mb_substr($before, 0, (int) mb_strrpos($before . ' ', ' '))), ' ');
        $rest = trim(mb_substr($t, $cut === false ? $n : $cut));
        if (mb_strlen($head) + mb_strlen($rest) + 3 > 65) {
            $rest = mb_substr($rest, 0, 62 - mb_strlen($head));
            $rest = mb_substr($rest, 0, (int) (mb_strrpos($rest, ' ') ?: mb_strlen($rest)));
        }
        return $head . ' … ' . rtrim($rest, ' ,;:–-');
    }

    public function show(string $type, string $slug): void
    {
        $o = DB::one('SELECT o.*, c.name AS category_name FROM opportunities o LEFT JOIN categories c ON c.id = o.category_id WHERE o.type = ? AND o.slug = ?', [$type, $slug]);
        if (!$o || !(in_array($o['status'], ['published', 'expired', 'closed'], true) || ($o['status'] === 'scheduled' && strtotime($o['publish_at'] . ' UTC') <= time()))) {
            abort(404);
        }
        DB::run('UPDATE opportunities SET views = views + 1 WHERE id = ?', [$o['id']]);
        $meta = opportunity_types()[$type];
        $open = !in_array($o['status'], ['expired', 'closed'], true) && (!$o['deadline'] || strtotime($o['deadline'] . ' UTC') >= time());
        $crumbs = ['Home' => url('/'), $meta['label'] => url($meta['path']), $o['title'] => null];
        $related = DB::all('SELECT * FROM opportunities WHERE type = ? AND id <> ? AND (' . self::VIS . ') ORDER BY (deadline IS NULL), deadline ASC LIMIT 4', [$type, $o['id']]);
        $tags = DB::all("SELECT t.name, t.slug FROM content_tag_relations r JOIN content_tags t ON t.id = r.tag_id WHERE r.entity_type = 'opportunity' AND r.entity_id = ?", [$o['id']]);
        $ld = [Seo::breadcrumbLd($crumbs), [
            '@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $o['title'], 'url' => url($meta['path'] . '/' . $o['slug']),
            'description' => str_limit($o['overview'] ?: plain_text($o['description']), 200),
            'datePublished' => gmdate('c', (int) strtotime(($o['publish_at'] ?: $o['created_at']) . ' UTC')),
            'dateModified' => gmdate('c', (int) strtotime($o['updated_at'] . ' UTC')),
            'isPartOf' => ['@id' => base_url() . '/#website'],
        ] + ($o['provider'] ? ['about' => Seo::providerOrg($o)] : [])];
        if ($item = Seo::opportunityLd($o, url($meta['path'] . '/' . $o['slug']), $open)) {
            $ld[] = $item;
        }
        $this->render('opportunities/show', [
            'seo' => [
                'title' => $o['seo_title'] ?: ($type === 'event' ? (mb_strlen($o['title']) <= 40 ? $o['title'] . ' – Dates & Registration' : $o['title']) : (mb_strlen($o['title']) <= 36 ? $o['title'] . ' – Eligibility and Application' : (mb_strlen($o['title']) <= 48 ? $o['title'] . ' – How to Apply' : self::distinctTitle($o)))) . ($open ? '' : ' (Closed)'),
                'description' => $o['seo_description'] ?: self::description($o, $open),
                'canonical' => url($meta['path'] . '/' . $o['slug']), 'og_type' => 'article', 'image' => $o['featured_image'] ?: null, 'image_alt' => $o['title'],
                'published' => $o['publish_at'] ?: $o['created_at'], 'modified' => $o['updated_at'],
                'robots' => $open ? null : 'noindex,follow',
            ],
            'ld' => $ld, 'crumbs' => $crumbs, 'o' => $o, 'meta' => $meta, 'open' => $open, 'related' => $related, 'tags' => $tags,
        ], 'detail', 600);
    }
}
