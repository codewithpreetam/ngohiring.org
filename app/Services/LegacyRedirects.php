<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Permanent (301) redirects from the old WordPress ngohiring.org addresses to their new pages,
 * so links and search rankings built up by the old site carry over. List taken from the old
 * site's archived pages and the sitemaps still registered in Google Search Console (Dec 2026).
 */
final class LegacyRedirects
{
    /** Exact old path (no trailing slash, lower case) => new path. */
    private const EXACT = [
        '/about-us' => '/about',
        '/contact-us' => '/contact',
        '/category/blog' => '/blog',
        '/category/jobs' => '/jobs',
        '/category/government-jobs' => '/schemes',
        '/category/jobs/government-jobs' => '/schemes',
        '/category/jobs/education' => '/education-jobs',
        '/category/jobs/health' => '/public-health-jobs',
        '/category/jobs/livelihood' => '/livelihoods-rural-development-jobs',
        '/category/jobs/policy' => '/research-policy-jobs',
        '/category/jobs/research' => '/research-policy-jobs',
        '/category/jobs/united-nations-jobs' => '/international-development-jobs',
        '/visual-communications-specialist-remote-jobs-india' => '/communications-advocacy-jobs',
        '/feed' => '/feed/jobs.xml',
        // Old WordPress / Yoast / ElementsKit sitemaps
        '/sitemap_index.xml' => '/sitemap.xml',
        '/wp-sitemap.xml' => '/sitemap.xml',
        '/category-sitemap.xml' => '/sitemap-categories.xml',
        '/page-sitemap.xml' => '/sitemap-pages.xml',
        '/post-sitemap.xml' => '/sitemap.xml',
        '/news-sitemap.xml' => '/sitemap.xml',
        '/image-sitemap-1.xml' => '/sitemap.xml',
        '/elementskit_template-sitemap.xml' => '/sitemap.xml',
    ];

    /** Old path prefix => new path (for pagination such as /category/jobs/education/page/2). */
    private const PREFIX = [
        '/category/blog/' => '/blog',
        '/wp-sitemap-' => '/sitemap.xml',
    ];

    public static function target(string $uriPath): ?string
    {
        $p = strtolower(rtrim(rawurldecode($uriPath), '/'));
        if ($p === '') {
            return null;
        }
        if (isset(self::EXACT[$p])) {
            return self::EXACT[$p];
        }
        // /category/jobs/<cat>/page/N and /category/jobs/page/N → the category page itself
        if (preg_match('#^(/category/[a-z0-9/-]+?)/page/\d+$#', $p, $m) && isset(self::EXACT[$m[1]])) {
            return self::EXACT[$m[1]];
        }
        foreach (self::PREFIX as $from => $to) {
            if (str_starts_with($p, $from)) {
                return $to;
            }
        }
        return null;
    }
}
