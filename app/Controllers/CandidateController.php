<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\CandidateAuth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Security;
use App\Services\CandidateService as CS;
use App\Services\Seo;

/**
 * Public "Candidate Spotlight" directory. Only paid, consented, live profiles are shown.
 * Email, phone and CV are only revealed to signed-in users (job seekers, recruiters) or admins.
 */
final class CandidateController extends Controller
{
    private const PER_PAGE = 24;

    public function index(): void
    {
        $f = [
            'q' => mb_substr(trim((string) (is_string($_GET['q'] ?? null) ? $_GET['q'] : '')), 0, 60),
            'category' => preg_replace('/[^a-z0-9-]/', '', (string) (is_string($_GET['category'] ?? null) ? $_GET['category'] : '')),
            'city' => mb_substr(trim((string) (is_string($_GET['city'] ?? null) ? $_GET['city'] : '')), 0, 60),
        ];
        $page = max(1, Request::int('page', 1, 'get'));
        $total = CS::spotlightCount($f);
        $people = CS::spotlight(self::PER_PAGE, ($page - 1) * self::PER_PAGE, $f);
        $crumbs = ['Home' => url('/'), 'Candidate Spotlight' => null];
        $filtered = $f['q'] !== '' || $f['category'] !== '' || $f['city'] !== '' || $page > 1;
        $this->render('candidates/index', [
            'seo' => [
                'title' => 'Hire NGO & Development Sector Professionals – Candidate Spotlight',
                'description' => 'Browse spotlighted job seekers for NGO, CSR, M&E, programme, research and fundraising roles across Asia and worldwide. Sign in to view CVs and contact candidates directly.',
                'canonical' => url('candidates'),
                'robots' => $filtered ? 'noindex,follow' : 'index,follow',
            ],
            'ld' => [Seo::breadcrumbLd($crumbs)],
            'crumbs' => $crumbs, 'people' => $people, 'total' => $total, 'page' => $page, 'pages' => (int) ceil($total / self::PER_PAGE), 'f' => $f,
            'cats' => DB::all("SELECT slug, name FROM categories WHERE kind = 'job' ORDER BY sort_order, name"),
            'viewer' => $this->viewer(),
        ], 'page', 600);
    }

    public function show(array $p): void
    {
        $c = DB::one('SELECT * FROM candidates WHERE slug = ?', [$p['slug']]);
        $me = CandidateAuth::user();
        $isOwner = $c && $me && (int) $me['id'] === (int) $c['id'];
        $isAdmin = Auth::user() !== null;
        if (!$c || (!CS::isSpotlightLive($c) && !$isOwner && !$isAdmin)) {
            abort(404);
        }
        if (!$isOwner && Security::rateLimit('cview:' . Request::ipHash() . ':' . $c['id'], 1, 86400)) {
            DB::run('UPDATE candidates SET spotlight_views = spotlight_views + 1 WHERE id = ?', [$c['id']]);
        }
        $crumbs = ['Home' => url('/'), 'Candidate Spotlight' => url('candidates'), $c['name'] => null];
        $catNames = [];
        if ($c['preferred_categories']) {
            $pp = [];
            $catNames = DB::col("SELECT name FROM categories WHERE kind = 'job' AND slug IN " . DB::in('c', explode(',', $c['preferred_categories']), $pp), $pp);
        }
        $this->render('candidates/show', [
            'seo' => [
                'title' => $c['name'] . ($c['headline'] ? ' – ' . $c['headline'] : '') . ' | Candidate Spotlight',
                'description' => str_limit(($c['headline'] ? $c['headline'] . '. ' : '') . (string) $c['bio'], 155),
                'canonical' => url('candidates/' . $c['slug']),
                'robots' => setting('spotlight_indexable', '0') === '1' && CS::isSpotlightLive($c) ? 'index,follow' : 'noindex,follow',
                'image' => $c['photo_url'] ?: null,
            ],
            'ld' => [Seo::breadcrumbLd($crumbs)],
            'crumbs' => $crumbs, 'c' => $c, 'viewer' => $this->viewer(), 'isOwner' => $isOwner, 'catNames' => $catNames,
            'preview' => !CS::isSpotlightLive($c),
        ], 'page');
    }

    public function cv(array $p): void
    {
        $c = DB::one('SELECT * FROM candidates WHERE slug = ?', [$p['slug']]);
        $me = CandidateAuth::user();
        $isAdmin = Auth::user() !== null;
        if (!$c || (!CS::isSpotlightLive($c) && !$isAdmin && !($me && (int) $me['id'] === (int) $c['id']))) {
            abort(404);
        }
        if (!$me && !$isAdmin) {
            flash('info', 'Sign in (free) to view candidate CVs and contact details.');
            redirect(url('login', ['next' => '/candidates/' . $c['slug']]));
        }
        if (!Security::rateLimit('cv-dl:' . ($me['id'] ?? 'admin') , 60, 3600)) {
            Security::tooMany();
        }
        CS::sendCv($c);
    }

    private function viewer(): ?array
    {
        return CandidateAuth::user() ?? (Auth::user() ? ['admin' => true] : null);
    }
}
