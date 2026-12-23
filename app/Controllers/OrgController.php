<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Paginator;
use App\Services\JobQuery;
use App\Services\Seo;

final class OrgController extends Controller
{
    public function index(): void
    {
        $q = mb_substr(trim((string) (is_string($_GET['q'] ?? null) ? $_GET['q'] : '')), 0, 80);
        $letter = is_string($_GET['letter'] ?? null) && preg_match('/^[A-Z]$/', $_GET['letter']) ? $_GET['letter'] : '';
        $where = '1=1';
        $params = [];
        if ($q !== '') {
            $where .= ' AND o.name LIKE :q';
            $params['q'] = "%{$q}%";
        }
        if ($letter !== '') {
            $where .= ' AND o.name LIKE :l';
            $params['l'] = $letter . '%';
        }
        $vis = JobQuery::VISIBLE;
        // "Hiring now" (organisations with live jobs) is the default view; ?show=all lists every organisation.
        $all = ($_GET['show'] ?? '') === 'all';
        $hiringCount = (int) DB::val("SELECT COUNT(DISTINCT j.organisation_id) FROM jobs j JOIN organisations o ON o.id = j.organisation_id WHERE {$vis} AND {$where}", $params);
        $allCount = (int) DB::val("SELECT COUNT(*) FROM organisations o WHERE {$where}", $params);
        if (!$all) {
            $where .= " AND EXISTS (SELECT 1 FROM jobs j WHERE j.organisation_id = o.id AND {$vis})";
        }
        $total = (int) DB::val("SELECT COUNT(*) FROM organisations o WHERE {$where}", $params);
        $pg = new Paginator($total, 48);
        $orgs = DB::all("SELECT o.*, (SELECT COUNT(*) FROM jobs j WHERE j.organisation_id = o.id AND {$vis}) AS open_jobs,
                (SELECT SUBSTRING_INDEX(GROUP_CONCAT(j.title ORDER BY j.date_posted DESC SEPARATOR '||'), '||', 2) FROM jobs j WHERE j.organisation_id = o.id AND {$vis}) AS latest_titles,
                (SELECT MAX(j.date_posted) FROM jobs j WHERE j.organisation_id = o.id AND {$vis}) AS last_posted
            FROM organisations o WHERE {$where}
            ORDER BY o.is_featured DESC, open_jobs DESC, last_posted DESC, o.name LIMIT {$pg->perPage} OFFSET {$pg->offset}", $params);
        $crumbs = ['Home' => url('/'), 'Organisations' => null];
        $this->render('orgs/index', [
            'seo' => ['title' => 'NGOs & Development Organisations Hiring Worldwide', 'description' => 'Directory of NGOs, UN agencies, foundations, CSR teams and development organisations in Asia and worldwide currently hiring — see open jobs at each organisation.',
                'canonical' => url('organisations') . ($pg->page > 1 ? '?page=' . $pg->page : ''), 'robots' => ($q !== '' || $letter !== '' || $all) ? 'noindex,follow' : null],
            'ld' => [Seo::breadcrumbLd($crumbs)], 'crumbs' => $crumbs, 'orgs' => $orgs, 'pg' => $pg, 'q' => $q, 'letter' => $letter, 'total' => $total, 'all' => $all, 'hiringCount' => $hiringCount, 'allCount' => $allCount,
        ], 'listing', 600);
    }

    public function show(array $p): void
    {
        $org = DB::one('SELECT * FROM organisations WHERE slug = ?', [$p['slug']]);
        if (!$org) {
            abort(404);
        }
        $jobs = JobQuery::fromFilters(['org' => $org['slug']])->fetch(50);
        $past = DB::all("SELECT id, slug, title, city, status, date_posted FROM jobs WHERE organisation_id = ? AND status IN ('expired','closed') ORDER BY date_posted DESC LIMIT 10", [$org['id']]);
        $opps = DB::all("SELECT * FROM opportunities WHERE organisation_id = ? AND status = 'published' AND (deadline IS NULL OR deadline >= UTC_TIMESTAMP()) ORDER BY (deadline IS NULL), deadline LIMIT 12", [$org['id']]);
        $crumbs = ['Home' => url('/'), 'Organisations' => url('organisations'), $org['name'] => null];
        $isNgo = (bool) preg_match('/ngo|non.?profit|charit|trust|foundation|society/i', (string) $org['org_type'] . ' ' . $org['name']);
        $ld = [Seo::breadcrumbLd($crumbs), array_filter([
            '@context' => 'https://schema.org', '@type' => $isNgo ? 'NGO' : 'Organization', '@id' => url('organisations/' . $org['slug']) . '#org',
            'name' => $org['name'], 'url' => $org['website'] ?: url('organisations/' . $org['slug']),
            'logo' => $org['logo_url'] ?: null, 'description' => $org['description'] ? str_limit($org['description'], 300) : null,
            'sameAs' => array_values(array_filter([$org['website'] ?: null, $org['linkedin_url'] ?: null])) ?: null,
            'address' => ($org['city'] || $org['country_code']) ? array_filter(['@type' => 'PostalAddress', 'addressLocality' => $org['city'] ?: null, 'addressCountry' => $org['country_code'] ?: null]) : null,
        ])];
        $n = count($jobs);
        $cats = $n ? DB::all('SELECT c.name, c.slug, COUNT(*) n FROM jobs j JOIN job_categories jc ON jc.job_id = j.id JOIN categories c ON c.id = jc.category_id WHERE j.organisation_id = ? AND ' . JobQuery::VISIBLE . ' GROUP BY c.id ORDER BY n DESC LIMIT 6', [$org['id']]) : [];
        $places = array_values(array_unique(array_filter(array_column($jobs, 'city'))));
        $hasAbout = mb_strlen(plain_text((string) $org['description'])) >= 120;
        $this->render('orgs/show', [
            'seo' => [
                'title' => (mb_strlen($org['name']) <= 40 ? $org['name'] : Seo::shortOrgName($org['name'], 40)) . (mb_strlen($org['name']) <= 30 ? ' Jobs and Careers' : ' Jobs & Careers'),
                'description' => Seo::fit('Explore career opportunities at ' . $org['name'] . '.' . ($n ? ' ' . $n . ' open ' . ($n === 1 ? 'vacancy' : 'vacancies') . ($places ? ' in ' . implode(', ', array_slice($places, 0, 3)) : '') . ($cats ? ', including ' . lcfirst_keep(implode(', ', array_slice(array_column($cats, 'name'), 0, 2))) . ' roles' : '') . '.' : ' Discover the organisation\'s latest NGO vacancies and development sector opportunities.'), 160),
                'canonical' => url('organisations/' . $org['slug']),
                // Indexed only with live jobs or a real description (no empty profile pages).
                'robots' => ($n > 0 || $hasAbout || count($opps) >= 3) ? null : Seo::NOINDEX,
                // Logos are small badges (at most 256 px): social previews use the site's full-size image; the logo is in the page's Organization data.
                'image' => null,
            ],
            'ld' => $ld, 'crumbs' => $crumbs, 'org' => $org, 'jobs' => $jobs, 'past' => $past, 'opps' => $opps, 'cats' => $cats, 'places' => $places,
            'everCount' => (int) DB::val('SELECT COUNT(*) FROM jobs WHERE organisation_id = ?', [$org['id']]),
            'lastPosted' => DB::val('SELECT MAX(date_posted) FROM jobs WHERE organisation_id = ?', [$org['id']]),
            'countryName' => $org['country_code'] ? (\App\Data\Geo::COUNTRIES[strtoupper((string) $org['country_code'])][0] ?? '') : '',
        ], 'listing', 600);
    }
}
