<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Directly-sold promotions (events, courses, fellowships, jobs…) managed in Admin → Promotions.
 * Placements: top_strip (site-wide bar under the header), inline (inside listings and articles),
 * sidebar (job/article sidebars), footer_strip (above the footer).
 */
final class Promotions
{
    public const PLACEMENTS = [
        'top_strip' => 'Announcement strip – top of page',
        'inline' => 'Inline strip – inside job lists & articles',
        'sidebar' => 'Sidebar card – job & article pages',
        'footer_strip' => 'Strip above the footer',
    ];
    public const PAGES = ['all' => 'All pages', 'home' => 'Homepage', 'listing' => 'Job & opportunity listings', 'detail' => 'Job & opportunity pages', 'article' => 'Blog & news', 'page' => 'Other pages'];
    public const THEMES = ['maroon' => 'Maroon', 'orange' => 'Orange', 'brown' => 'Brown', 'green' => 'Green', 'blue' => 'Blue', 'cream' => 'Light'];

    private static ?array $live = null;
    private static array $shown = [];

    /** @return array<string, array[]> live promotions grouped by placement */
    private static function live(): array
    {
        if (self::$live !== null) {
            return self::$live;
        }
        self::$live = [];
        try {
            $rows = DB::all("SELECT * FROM promotions WHERE status = 'active' AND (starts_at IS NULL OR starts_at <= UTC_TIMESTAMP()) AND (ends_at IS NULL OR ends_at > UTC_TIMESTAMP()) ORDER BY priority DESC, id DESC");
        } catch (\Throwable) {
            $rows = [];
        }
        foreach ($rows as $r) {
            self::$live[$r['placement']][] = $r;
        }
        return self::$live;
    }

    private static function pick(string $placement): ?array
    {
        $page = Ads::$pageType ?: 'page';
        foreach (self::live()[$placement] ?? [] as $r) {
            $pages = array_filter(explode(',', (string) $r['pages']));
            if (isset(self::$shown[$r['id']]) || !($pages === [] || in_array('all', $pages, true) || in_array($page, $pages, true))) {
                continue;
            }
            self::$shown[$r['id']] = true;
            return $r;
        }
        return null;
    }

    public static function render(string $placement): string
    {
        $r = self::pick($placement);
        if (!$r) {
            return '';
        }
        $href = $r['url'] ? e(url('promo/' . $r['id'])) : '';
        $dev = $r['device'] === 'desktop' ? ' only-desktop' : ($r['device'] === 'mobile' ? ' only-mobile' : '');
        $theme = isset(self::THEMES[$r['theme']]) ? $r['theme'] : 'maroon';
        $label = e($r['label'] ?: 'Sponsored');
        $link = $href ? '<a class="promo-strip__link" href="' . $href . '" rel="sponsored noopener" target="_blank" aria-label="' . e($r['title']) . '"></a>' : '';
        $cta = $r['cta_label'] && $href ? '<a class="btn btn--' . ($theme === 'cream' ? 'primary' : 'light') . ' btn--sm" href="' . $href . '" rel="sponsored noopener" target="_blank">' . e($r['cta_label']) . '</a>' : '';
        $img = $r['image_url'] ? '<img src="' . e($r['image_url']) . '" alt="" loading="lazy" width="72" height="72">' : '';
        $out = match ($placement) {
            'top_strip', 'footer_strip' => '<div class="promo-strip promo-strip--' . $theme . $dev . '" role="region" aria-label="Sponsored announcement">' . $link
                . '<span class="promo-strip__label">' . $label . '</span><b>' . e($r['title']) . '</b>' . ($r['body'] ? '<span class="promo-strip__body">' . e($r['body']) . '</span>' : '') . $cta
                . ((int) $r['dismissible'] ? '<button type="button" class="promo-strip__x" data-promo-dismiss="' . (int) $r['id'] . '" aria-label="Hide this announcement">' . icon('x') . '</button>' : '') . '</div>',
            'sidebar' => '<div class="promo-card' . $dev . '">' . $link . ($r['image_url'] ? '<img src="' . e($r['image_url']) . '" alt="" loading="lazy" width="640" height="360">' : '')
                . '<div class="promo-card__b"><span class="promo-strip__label" style="justify-self:start;background:var(--orange-50);color:var(--orange-600)">' . $label . '</span><b>' . e($r['title']) . '</b>'
                . ($r['body'] ? '<p class="small muted" style="margin:0">' . e($r['body']) . '</p>' : '') . ($r['cta_label'] && $href ? '<a class="btn btn--primary btn--sm" style="position:relative;z-index:1;justify-self:start" href="' . $href . '" rel="sponsored noopener" target="_blank">' . e($r['cta_label']) . '</a>' : '') . '</div></div>',
            default => '<div class="promo-inline' . ($theme === 'maroon' ? ' promo-inline--maroon' : '') . $dev . '">' . $link . $img . '<div class="promo-inline__body"><span class="promo-strip__label">' . $label . '</span><b>' . e($r['title']) . '</b>'
                . ($r['body'] ? '<p>' . e($r['body']) . '</p>' : '') . '</div>' . ($r['cta_label'] && $href ? '<a class="btn btn--primary btn--sm" href="' . $href . '" rel="sponsored noopener" target="_blank">' . e($r['cta_label']) . '</a>' : '') . '</div>',
        };
        try {
            DB::run('UPDATE promotions SET impressions = impressions + 1 WHERE id = ?', [$r['id']]);
        } catch (\Throwable) {
        }
        return $out;
    }
}
