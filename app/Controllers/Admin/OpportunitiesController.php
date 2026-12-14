<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Sanitizer;
use App\Services\Scraper\Pipeline;

final class OpportunitiesController extends Base
{
    public const STATUSES = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published', 'expired' => 'Expired', 'closed' => 'Closed', 'archived' => 'Archived'];

    public function index(): void
    {
        $this->auth('content.manage');
        $q = $this->q('q');
        $type = $this->q('type', array_keys(opportunity_types()));
        $status = $this->q('status', array_keys(self::STATUSES));
        $w = ['1=1'];
        $p = [];
        if ($q !== '') {
            $w[] = '(title LIKE :q OR provider LIKE :q2)';
            $p += ['q' => "%{$q}%", 'q2' => "%{$q}%"];
        }
        if ($type !== '') {
            $w[] = 'type = :t';
            $p['t'] = $type;
        }
        if ($status !== '') {
            $w[] = 'status = :s';
            $p['s'] = $status;
        }
        $where = implode(' AND ', $w);
        $pg = $this->paginate("SELECT COUNT(*) FROM opportunities WHERE {$where}", $p, 30);
        $items = DB::all("SELECT id, type, title, slug, provider, deadline, status, is_featured, is_demo, views, updated_at FROM opportunities WHERE {$where} ORDER BY id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $this->view('opportunities/index', ['items' => $items, 'pg' => $pg, 'filters' => compact('q', 'type', 'status'), 'statuses' => self::STATUSES], 'Fellowships, scholarships, grants & schemes');
    }

    public function create(): void
    {
        $this->auth('content.manage');
        $type = $this->q('type', array_keys(opportunity_types())) ?: 'fellowship';
        $this->form(['id' => 0, 'type' => $type, 'status' => 'draft', 'currency' => 'INR'], 'New opportunity');
    }

    public function edit(array $p): void
    {
        $this->auth('content.manage');
        $o = DB::one('SELECT * FROM opportunities WHERE id = ?', [(int) $p['id']]);
        if (!$o) {
            abort(404);
        }
        $this->form($o, 'Edit: ' . $o['title']);
    }

    private function form(array $o, string $title): void
    {
        $id = (int) $o['id'];
        $this->view('opportunities/form', [
            'o' => $o, 'statuses' => self::STATUSES,
            'categories' => DB::all("SELECT id, name FROM categories ORDER BY kind, sort_order"),
            'tags' => $id ? implode(', ', DB::col("SELECT t.name FROM content_tag_relations r JOIN content_tags t ON t.id = r.tag_id WHERE r.entity_type = 'opportunity' AND r.entity_id = ?", [$id])) : '',
            'revisions' => $id ? DB::all("SELECT r.id, r.created_at, a.name FROM content_revisions r LEFT JOIN admin_users a ON a.id = r.admin_id WHERE r.entity_type = 'opportunity' AND r.entity_id = ? ORDER BY r.id DESC LIMIT 10", [$id]) : [],
        ], $title);
    }

    public function save(): void
    {
        $me = $this->auth('content.manage');
        $id = Request::int('id');
        $old = $id ? DB::one('SELECT * FROM opportunities WHERE id = ?', [$id]) : null;
        if ($id && !$old) {
            abort(404);
        }
        $type = Request::str('type', 20);
        if (!isset(opportunity_types()[$type])) {
            $type = 'fellowship';
        }
        $status = Request::str('status', 20);
        $status = isset(self::STATUSES[$status]) ? $status : 'draft';
        if (in_array($status, ['published', 'scheduled'], true) && !Auth::can('content.publish')) {
            $status = 'draft';
        }
        $title = Request::str('title', 250);
        if ($title === '') {
            $this->done('Title is required.', back_url(admin_url('opportunities')), 'error');
        }
        $provider = Request::str('provider', 200);
        $deadline = $this->dt('deadline');
        $data = [
            'type' => $type, 'title' => $title,
            'slug' => $this->uniqueSlug('opportunities', Request::str('slug', 200) ?: $title, $id ?: null, 'AND type = :ty', ['ty' => $type]),
            'provider' => $provider ?: null,
            'organisation_id' => $provider !== '' && Request::int('link_org') ? Pipeline::organisationId($provider, null) : ($old['organisation_id'] ?? null),
            'overview' => Request::text('overview', 1000) ?: null,
            'description' => Sanitizer::html(Request::text('description', 200000)) ?: null,
            'eligibility' => Sanitizer::html(Request::text('eligibility', 50000)) ?: null,
            'benefits' => Sanitizer::html(Request::text('benefits', 50000)) ?: null,
            'beneficiaries' => Sanitizer::html(Request::text('beneficiaries', 50000)) ?: null,
            'funding_amount' => is_numeric($_POST['funding_amount'] ?? null) ? (float) $_POST['funding_amount'] : null,
            'currency' => preg_match('/^[A-Z]{3}$/', Request::str('currency', 3)) ? Request::str('currency', 3) : 'INR',
            'location' => Request::str('location', 200) ?: null,
            'opening_date' => $this->dt('opening_date'),
            'deadline' => $deadline,
            'apply_url' => Sanitizer::url(Request::str('apply_url', 1000)),
            'source_url' => Sanitizer::url(Request::str('source_url', 1000)),
            'featured_image' => Sanitizer::url(Request::str('featured_image', 500)),
            'category_id' => Request::int('category_id') ?: null,
            'status' => $status,
            'publish_at' => $status === 'scheduled' ? ($this->dt('publish_at') ?? now_utc()) : ($status === 'published' ? ($old['publish_at'] ?? now_utc()) : ($old['publish_at'] ?? null)),
            'review_date' => $this->dt('review_date'),
            'is_featured' => Request::int('is_featured') ? 1 : 0,
            'seo_title' => Request::str('seo_title', 200) ?: null,
            'seo_description' => Request::str('seo_description', 320) ?: null,
            'updated_by' => $me['id'], 'updated_at' => now_utc(),
        ];
        DB::tx(function () use (&$id, $old, $data, $me) {
            if ($old) {
                Audit::revision('opportunity', $id, $old);
                DB::update('opportunities', $data, 'id = :id', ['id' => $id]);
            } else {
                $id = DB::insert('opportunities', $data + ['created_by' => $me['id'], 'created_at' => now_utc()]);
            }
            Tags::save('opportunity', $id, Request::str('tags', 500));
        });
        Audit::log($old ? 'opportunity.update' : 'opportunity.create', 'opportunity', $id);
        @touch(BASE_PATH . '/storage/cache/sitemap-stale');
        $this->done('Saved.', admin_url('opportunities/' . $id . '/edit'));
    }

    public function bulk(): void
    {
        $this->auth('content.manage');
        $ids = $this->ids();
        $action = Request::str('action', 20);
        $p = [];
        $in = DB::in('id', $ids ?: [0], $p);
        if (in_array($action, ['published', 'draft', 'archived', 'closed'], true)) {
            if ($action === 'published' && !Auth::can('content.publish')) {
                abort(403);
            }
            DB::run("UPDATE opportunities SET status = :s, publish_at = COALESCE(publish_at, UTC_TIMESTAMP()), updated_at = UTC_TIMESTAMP() WHERE id IN {$in}", $p + ['s' => $action]);
        } elseif ($action === 'delete' && Auth::can('content.delete')) {
            DB::run("DELETE FROM content_tag_relations WHERE entity_type = 'opportunity' AND entity_id IN {$in}", $p);
            DB::run("DELETE FROM opportunities WHERE id IN {$in}", $p);
        } else {
            $this->done('Nothing to do.', back_url(admin_url('opportunities')), 'error');
        }
        Audit::log('opportunity.bulk.' . $action, 'opportunity', null, ['ids' => $ids]);
        $this->done(count($ids) . ' item(s) updated.', back_url(admin_url('opportunities')));
    }
}
