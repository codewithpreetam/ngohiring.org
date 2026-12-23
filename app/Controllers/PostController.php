<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Paginator;
use App\Services\Seo;

final class PostController extends Controller
{
    private const VIS = "(p.status = 'published' OR (p.status = 'scheduled' AND p.publish_at <= UTC_TIMESTAMP())) AND (p.publish_at IS NULL OR p.publish_at <= UTC_TIMESTAMP())";

    public function index(string $type): void
    {
        $label = $type === 'blog' ? 'Blog' : 'News';
        $path = $type === 'blog' ? 'blog' : 'news';
        $cat = is_string($_GET['category'] ?? null) ? slugify($_GET['category']) : '';
        $params = ['type' => $type];
        $w = 'p.type = :type AND ' . self::VIS;
        if ($cat !== '') {
            $w .= ' AND c.slug = :cat';
            $params['cat'] = $cat;
        }
        $total = (int) DB::val("SELECT COUNT(*) FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE {$w}", $params);
        $pg = new Paginator($total, 12);
        $posts = DB::all("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE {$w} ORDER BY p.is_featured DESC, p.publish_at DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $params);
        $cats = DB::all("SELECT c.name, c.slug, COUNT(*) n FROM posts p JOIN categories c ON c.id = p.category_id WHERE p.type = ? AND " . self::VIS . ' GROUP BY c.id ORDER BY n DESC', [$type]);
        $crumbs = ['Home' => url('/'), $label => null];
        $this->render('posts/index', [
            'seo' => [
                'title' => $type === 'blog' ? 'Career Advice for NGO & Development Sector Jobs – Blog' : 'Development Sector News – NGO, UN & Social Sector Updates',
                'description' => $type === 'blog' ? 'Practical career advice for the social sector: how to get an NGO job, write a CV and SOP, crack interviews and choose fellowships.' : 'Latest development sector news from Asia and the world: NGOs, CSR, policy, funding announcements and organisational updates.',
                'canonical' => url($path) . ($pg->page > 1 ? '?page=' . $pg->page : ''),
                'robots' => ($cat !== '' || $total === 0) ? Seo::NOINDEX : null,
            ],
            'ld' => [Seo::breadcrumbLd($crumbs)], 'crumbs' => $crumbs,
            'type' => $type, 'label' => $label, 'path' => $path, 'posts' => $posts, 'pg' => $pg, 'cats' => $cats, 'cat' => $cat,
        ], 'listing', 600);
    }

    public function show(string $type, string $slug): void
    {
        $post = DB::one('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE p.type = ? AND p.slug = ? AND ' . self::VIS, [$type, $slug]);
        if (!$post) {
            abort(404);
        }
        DB::run('UPDATE posts SET views = views + 1 WHERE id = ?', [$post['id']]);
        $path = $type === 'blog' ? 'blog' : 'news';
        $label = $type === 'blog' ? 'Blog' : 'News';
        $crumbs = ['Home' => url('/'), $label => url($path), $post['title'] => null];
        $related = DB::all('SELECT * FROM posts p WHERE p.type = ? AND p.id <> ? AND ' . self::VIS . ' ORDER BY (p.category_id <=> ?) DESC, p.publish_at DESC LIMIT 3', [$type, $post['id'], $post['category_id']]);
        $tags = DB::all("SELECT t.name, t.slug FROM content_tag_relations r JOIN content_tags t ON t.id = r.tag_id WHERE r.entity_type = 'post' AND r.entity_id = ?", [$post['id']]);
        $canonical = $post['canonical_url'] ?: url($path . '/' . $post['slug']);
        $ld = [Seo::breadcrumbLd($crumbs), array_filter([
            '@context' => 'https://schema.org',
            '@type' => $type === 'news' ? 'NewsArticle' : 'BlogPosting',
            'headline' => mb_substr($post['title'], 0, 110),
            'description' => str_limit($post['excerpt'] ?: plain_text($post['body']), 200),
            'image' => $post['featured_image'] ? [$post['featured_image']] : null,
            'datePublished' => gmdate('c', (int) strtotime(($post['publish_at'] ?: $post['created_at']) . ' UTC')),
            'dateModified' => gmdate('c', (int) strtotime($post['updated_at'] . ' UTC')),
            'author' => $post['author_name'] ? ['@type' => 'Person', 'name' => $post['author_name']] : ['@type' => 'Organization', 'name' => setting('site_name', 'NGO Hiring'), 'url' => base_url() . '/'],
            'articleSection' => $post['category_name'] ?: null,
            'inLanguage' => 'en-IN',
            'publisher' => ['@type' => 'Organization', 'name' => setting('site_name', 'NGO Hiring'), 'logo' => ['@type' => 'ImageObject', 'url' => url('assets/img/logo-400.png')]],
            'mainEntityOfPage' => url($path . '/' . $post['slug']),
        ])];
        $this->render('posts/show', [
            'seo' => [
                'title' => $post['seo_title'] ?: $post['title'], 'description' => $post['seo_description'] ?: str_limit($post['excerpt'] ?: plain_text($post['body']), 155),
                'canonical' => $canonical, 'og_type' => 'article', 'image' => $post['featured_image'] ?: null, 'image_alt' => $post['title'],
                'published' => $post['publish_at'], 'modified' => $post['updated_at'],
            ],
            'ld' => $ld, 'crumbs' => $crumbs, 'post' => $post, 'related' => $related, 'tags' => $tags, 'path' => $path, 'label' => $label,
        ], 'article', 600);
    }
}
