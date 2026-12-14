<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Sanitizer;

/** Blogs and news (posts.type = blog|news). */
final class PostsController extends Base
{
    public const STATUSES = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published', 'archived' => 'Archived'];

    public function index(): void
    {
        $this->auth('content.manage');
        $type = $this->q('type', ['blog', 'news']);
        $status = $this->q('status', array_keys(self::STATUSES));
        $q = $this->q('q');
        $w = ['1=1'];
        $p = [];
        if ($type !== '') {
            $w[] = 'p.type = :t';
            $p['t'] = $type;
        }
        if ($status !== '') {
            $w[] = 'p.status = :s';
            $p['s'] = $status;
        }
        if ($q !== '') {
            $w[] = 'p.title LIKE :q';
            $p['q'] = "%{$q}%";
        }
        $where = implode(' AND ', $w);
        $pg = $this->paginate("SELECT COUNT(*) FROM posts p WHERE {$where}", $p, 30);
        $posts = DB::all("SELECT p.id, p.type, p.title, p.slug, p.status, p.publish_at, p.views, p.is_featured, p.is_demo, c.name cat FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE {$where} ORDER BY p.id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $this->view('posts/index', ['posts' => $posts, 'pg' => $pg, 'filters' => compact('type', 'status', 'q'), 'statuses' => self::STATUSES], 'Blog & news');
    }

    public function create(): void
    {
        $me = $this->auth('content.manage');
        $type = $this->q('type', ['blog', 'news']) ?: 'blog';
        $this->form(['id' => 0, 'type' => $type, 'status' => 'draft', 'author_name' => $me['name']], 'New ' . ($type === 'blog' ? 'blog post' : 'news article'));
    }

    public function edit(array $p): void
    {
        $this->auth('content.manage');
        $post = DB::one('SELECT * FROM posts WHERE id = ?', [(int) $p['id']]);
        if (!$post) {
            abort(404);
        }
        $this->form($post, 'Edit: ' . $post['title']);
    }

    private function form(array $post, string $title): void
    {
        $id = (int) $post['id'];
        $this->view('posts/form', [
            'post' => $post, 'statuses' => self::STATUSES,
            'categories' => DB::all("SELECT id, name FROM categories WHERE kind = 'content' ORDER BY sort_order"),
            'tags' => $id ? Tags::get('post', $id) : '',
            'revisions' => $id ? DB::all("SELECT r.id, r.created_at, a.name FROM content_revisions r LEFT JOIN admin_users a ON a.id = r.admin_id WHERE r.entity_type = 'post' AND r.entity_id = ? ORDER BY r.id DESC LIMIT 10", [$id]) : [],
        ], $title);
    }

    public function save(): void
    {
        $me = $this->auth('content.manage');
        $id = Request::int('id');
        $old = $id ? DB::one('SELECT * FROM posts WHERE id = ?', [$id]) : null;
        if ($id && !$old) {
            abort(404);
        }
        $type = Request::str('type', 10) === 'news' ? 'news' : 'blog';
        $status = Request::str('status', 20);
        $status = isset(self::STATUSES[$status]) ? $status : 'draft';
        if (in_array($status, ['published', 'scheduled'], true) && !Auth::can('content.publish')) {
            $status = 'draft';
        }
        $title = Request::str('title', 250);
        $body = Sanitizer::html(Request::text('body', 500000));
        if ($title === '' || trim(plain_text($body)) === '') {
            $this->done('Title and body are required.', back_url(admin_url('posts')), 'error');
        }
        $data = [
            'type' => $type, 'title' => $title,
            'slug' => $this->uniqueSlug('posts', Request::str('slug', 200) ?: $title, $id ?: null, 'AND type = :ty', ['ty' => $type]),
            'excerpt' => Request::text('excerpt', 500) ?: null,
            'body' => $body,
            'featured_image' => Sanitizer::url(Request::str('featured_image', 500)),
            'author_name' => Request::str('author_name', 120) ?: null,
            'category_id' => Request::int('category_id') ?: null,
            'source_name' => Request::str('source_name', 200) ?: null,
            'source_url' => Sanitizer::url(Request::str('source_url', 1000)),
            'canonical_url' => Sanitizer::url(Request::str('canonical_url', 1000)),
            'status' => $status,
            'publish_at' => $status === 'scheduled' ? ($this->dt('publish_at') ?? now_utc()) : ($status === 'published' ? ($this->dt('publish_at') ?? $old['publish_at'] ?? now_utc()) : ($old['publish_at'] ?? null)),
            'is_featured' => Request::int('is_featured') ? 1 : 0,
            'correction_note' => Request::text('correction_note', 1000) ?: null,
            'seo_title' => Request::str('seo_title', 200) ?: null,
            'seo_description' => Request::str('seo_description', 320) ?: null,
            'updated_by' => $me['id'], 'updated_at' => now_utc(),
        ];
        DB::tx(function () use (&$id, $old, $data, $me) {
            if ($old) {
                Audit::revision('post', $id, $old);
                DB::update('posts', $data, 'id = :id', ['id' => $id]);
            } else {
                $id = DB::insert('posts', $data + ['created_by' => $me['id'], 'created_at' => now_utc()]);
            }
            Tags::save('post', $id, Request::str('tags', 500));
        });
        Audit::log($old ? 'post.update' : 'post.create', 'post', $id);
        @touch(BASE_PATH . '/storage/cache/sitemap-stale');
        $this->done('Saved.', admin_url('posts/' . $id . '/edit'));
    }

    public function restore(array $p): void
    {
        $this->auth('content.manage');
        $rev = DB::one("SELECT * FROM content_revisions WHERE id = ? AND entity_id = ? AND entity_type IN ('post','opportunity')", [(int) $p['rev'], (int) $p['id']]);
        if (!$rev) {
            abort(404);
        }
        $table = $rev['entity_type'] === 'post' ? 'posts' : 'opportunities';
        $current = DB::one("SELECT * FROM {$table} WHERE id = ?", [(int) $p['id']]);
        if (!$current) {
            abort(404);
        }
        $data = array_intersect_key(json_decode($rev['data'], true) ?: [], $current);
        unset($data['id'], $data['created_at'], $data['created_by'], $data['views']);
        Audit::revision($rev['entity_type'], (int) $current['id'], $current);
        DB::update($table, $data + ['updated_at' => now_utc()], 'id = :id', ['id' => $current['id']]);
        Audit::log($rev['entity_type'] . '.restore', $rev['entity_type'], (int) $current['id'], ['revision' => (int) $rev['id']]);
        $this->done('Revision restored.', admin_url(($table === 'posts' ? 'posts/' : 'opportunities/') . $current['id'] . '/edit'));
    }

    public function bulk(): void
    {
        $this->auth('content.manage');
        $ids = $this->ids();
        $action = Request::str('action', 20);
        $p = [];
        $in = DB::in('id', $ids ?: [0], $p);
        if (in_array($action, ['published', 'draft', 'archived'], true)) {
            if ($action === 'published' && !Auth::can('content.publish')) {
                abort(403);
            }
            DB::run("UPDATE posts SET status = :s, publish_at = COALESCE(publish_at, UTC_TIMESTAMP()), updated_at = UTC_TIMESTAMP() WHERE id IN {$in}", $p + ['s' => $action]);
        } elseif ($action === 'delete' && Auth::can('content.delete')) {
            DB::run("DELETE FROM content_tag_relations WHERE entity_type = 'post' AND entity_id IN {$in}", $p);
            DB::run("DELETE FROM posts WHERE id IN {$in}", $p);
        } else {
            $this->done('Nothing to do.', back_url(admin_url('posts')), 'error');
        }
        Audit::log('post.bulk.' . $action, 'post', null, ['ids' => $ids]);
        $this->done(count($ids) . ' post(s) updated.', back_url(admin_url('posts')));
    }
}
