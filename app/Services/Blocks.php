<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Sanitizer;
use DOMDocument;
use DOMElement;

/**
 * Drag-and-drop content blocks shared by the newsletter builder and the page builder.
 * Blocks are stored as JSON, cleaned on save (normalize) and rendered either as email-safe tables or as web HTML.
 */
final class Blocks
{
    public const TYPES = [
        'heading' => 'Heading', 'text' => 'Text', 'image' => 'Image', 'button' => 'Button', 'columns' => 'Columns',
        'jobs' => 'Latest opportunities', 'media' => 'Podcast / video', 'quote' => 'Quote', 'divider' => 'Divider',
        'spacer' => 'Spacer', 'html' => 'Custom code',
    ];
    private const MAX = 60;

    /* ---------------- Cleaning ---------------- */

    /** @return list<array<string,mixed>> */
    public static function normalize(string $json): array
    {
        $raw = json_decode($json, true);
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach (array_slice(array_values($raw), 0, self::MAX) as $b) {
            if (!is_array($b) || !isset(self::TYPES[$b['type'] ?? ''])) {
                continue;
            }
            $out[] = self::clean($b);
        }
        return $out;
    }

    private static function clean(array $b): array
    {
        $s = static fn (string $k, int $max = 300) => mb_substr(trim(strip_tags((string) ($b[$k] ?? ''))), 0, $max);
        $pick = static fn (string $k, array $allowed, string $def) => in_array($b[$k] ?? '', $allowed, true) ? $b[$k] : $def;
        $int = static fn (string $k, int $lo, int $hi, int $def) => max($lo, min($hi, (int) ($b[$k] ?? $def) ?: $def));
        $align = $pick('align', ['left', 'center', 'right'], 'left');
        return match ($b['type']) {
            'heading' => ['type' => 'heading', 'text' => $s('text', 200), 'kicker' => $s('kicker', 80), 'size' => $pick('size', ['xl', 'lg', 'md'], 'lg'), 'align' => $align],
            'text' => ['type' => 'text', 'html' => Sanitizer::html(mb_substr((string) ($b['html'] ?? ''), 0, 200000)), 'align' => $align],
            'image' => ['type' => 'image', 'src' => self::url($b['src'] ?? ''), 'alt' => $s('alt', 200), 'link' => self::url($b['link'] ?? ''), 'caption' => $s('caption', 300), 'width' => $int('width', 20, 100, 100), 'align' => $pick('align', ['left', 'center', 'right'], 'center')],
            'button' => ['type' => 'button', 'label' => $s('label', 80) ?: 'Learn more', 'url' => self::url($b['url'] ?? ''), 'style' => $pick('style', ['primary', 'accent', 'outline', 'whatsapp'], 'primary'), 'align' => $pick('align', ['left', 'center', 'right', 'full'], 'center')],
            'columns' => ['type' => 'columns', 'cols' => array_map(static fn ($c) => [
                'img' => self::url(is_array($c) ? ($c['img'] ?? '') : ''),
                'title' => mb_substr(trim(strip_tags((string) (is_array($c) ? ($c['title'] ?? '') : ''))), 0, 120),
                'html' => Sanitizer::html(mb_substr((string) (is_array($c) ? ($c['html'] ?? '') : ''), 0, 20000)),
                'btn' => mb_substr(trim(strip_tags((string) (is_array($c) ? ($c['btn'] ?? '') : ''))), 0, 60),
                'url' => self::url(is_array($c) ? ($c['url'] ?? '') : ''),
            ], array_slice(array_values(is_array($b['cols'] ?? null) ? $b['cols'] : []), 0, 4)) ?: [['img' => '', 'title' => '', 'html' => '', 'btn' => '', 'url' => ''], ['img' => '', 'title' => '', 'html' => '', 'btn' => '', 'url' => '']]],
            'jobs' => ['type' => 'jobs', 'title' => $s('title', 120), 'count' => $int('count', 1, 20, 7), 'days' => $int('days', 1, 60, 7),
                'jtype' => array_key_exists($b['jtype'] ?? '', JobQuery::TYPES) ? $b['jtype'] : '', 'category' => preg_match('/^[a-z0-9-]{1,80}$/', (string) ($b['category'] ?? '')) ? $b['category'] : '',
                'remote' => !empty($b['remote']) ? 1 : 0, 'featured' => !empty($b['featured']) ? 1 : 0, 'more' => $s('more', 60)],
            'media' => ['type' => 'media', 'kicker' => $s('kicker', 60), 'title' => $s('title', 200), 'text' => $s('text', 600), 'img' => self::url($b['img'] ?? ''), 'url' => self::url($b['url'] ?? ''), 'btn' => $s('btn', 60) ?: 'Listen now'],
            'quote' => ['type' => 'quote', 'text' => $s('text', 800), 'author' => $s('author', 120)],
            'divider' => ['type' => 'divider'],
            'spacer' => ['type' => 'spacer', 'height' => $int('height', 4, 120, 24)],
            'html' => ['type' => 'html', 'code' => self::code((string) ($b['code'] ?? ''))],
        };
    }

    /** Allow https, mailto, tel and site-relative links only. */
    public static function url(mixed $u): string
    {
        $u = trim((string) $u);
        if ($u === '') {
            return '';
        }
        if (preg_match('#^(https?://|mailto:|tel:)#i', $u)) {
            return mb_substr($u, 0, 800);
        }
        if (str_starts_with($u, '/') && !str_starts_with($u, '//')) {
            return mb_substr($u, 0, 800);
        }
        if (preg_match('#^[a-z0-9.-]+\.[a-z]{2,}(/.*)?$#i', $u)) {
            return 'https://' . mb_substr($u, 0, 790);
        }
        return '';
    }

    /** Custom code for trusted admins: keeps markup, inline styles and https iframes; removes scripts, event handlers and javascript: URLs. */
    public static function code(string $html): string
    {
        $html = trim(mb_substr($html, 0, 100000));
        if ($html === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__r">' . $html . '</div>', LIBXML_NONET | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__r');
        if (!$root) {
            return '';
        }
        $kill = [];
        foreach ($root->getElementsByTagName('*') as $el) {
            /** @var DOMElement $el */
            $tag = strtolower($el->tagName);
            if (in_array($tag, ['script', 'base', 'meta', 'link', 'object', 'embed', 'applet', 'frame', 'frameset'], true)) {
                $kill[] = $el;
                continue;
            }
            foreach (iterator_to_array($el->attributes) as $a) {
                $n = strtolower($a->name);
                $v = strtolower(preg_replace('/\s+/', '', $a->value) ?? '');
                if (str_starts_with($n, 'on') || (in_array($n, ['href', 'src', 'action', 'formaction', 'xlink:href', 'data'], true) && (str_starts_with($v, 'javascript:') || str_starts_with($v, 'vbscript:') || (str_starts_with($v, 'data:') && !str_starts_with($v, 'data:image/'))))
                    || ($n === 'style' && (str_contains($v, 'expression(') || str_contains($v, 'javascript:')))) {
                    $el->removeAttribute($a->name);
                }
            }
            if ($tag === 'iframe' && !preg_match('#^https://#i', (string) $el->getAttribute('src'))) {
                $kill[] = $el;
            }
        }
        foreach ($kill as $el) {
            $el->parentNode?->removeChild($el);
        }
        $out = '';
        foreach ($root->childNodes as $c) {
            $out .= $doc->saveHTML($c);
        }
        return trim($out);
    }

    /* ---------------- Data ---------------- */

    /** Jobs for a "Latest opportunities" block, cached per request. */
    public static function jobs(array $b): array
    {
        static $memo = [];
        $key = md5(json_encode([$b['count'], $b['days'], $b['jtype'], $b['category'], $b['remote'], $b['featured']]));
        if (isset($memo[$key])) {
            return $memo[$key];
        }
        $f = ['since' => gmdate('Y-m-d H:i:s', time() - (int) $b['days'] * 86400)];
        if ($b['jtype']) {
            $f['type'] = [$b['jtype']];
        }
        if ($b['category']) {
            $f['category'] = [$b['category']];
        }
        if ($b['remote']) {
            $f['mode'] = ['remote'];
        }
        if ($b['featured']) {
            $f['featured'] = 1;
        }
        try {
            $rows = JobQuery::fromFilters($f)->fetch((int) $b['count']);
        } catch (\Throwable) {
            $rows = [];
        }
        return $memo[$key] = $rows;
    }

    public static function jobsLink(array $b): string
    {
        $q = [];
        if ($b['jtype']) {
            $q['type[]'] = $b['jtype'];
        }
        if ($b['category']) {
            $q['category[]'] = $b['category'];
        }
        if ($b['remote']) {
            $q['mode[]'] = 'remote';
        }
        return url('jobs', $q);
    }

    private static function abs(string $u): string
    {
        return str_starts_with($u, '/') ? rtrim(base_url(), '/') . $u : $u;
    }

    private static function place(array $j): string
    {
        if (($j['work_mode'] ?? '') === 'remote') {
            return 'Remote' . ($j['country_name'] ? ' · ' . $j['country_name'] : '');
        }
        return implode(', ', array_filter([$j['city'] ?? '', ($j['country_code'] ?? '') === 'IN' ? ($j['state'] ?? '') : ($j['country_name'] ?? '')]));
    }

    private static function deadline(array $j): string
    {
        $d = days_left($j['valid_through'] ?? null);
        if ($d === null) {
            return 'Posted ' . time_ago($j['date_posted'] ?? null);
        }
        return $d <= 0 ? 'Closes today' : ($d === 1 ? '1 day left' : $d . ' days left');
    }

    /* ---------------- Email rendering ---------------- */

    /** Email rows for the blocks. With $name = null the {{name}} placeholder is left for the caller. */
    public static function email(array $blocks, ?string $name = ''): string
    {
        $h = '';
        foreach ($blocks as $b) {
            $h .= self::emailBlock($b);
        }
        return $name === null ? $h : str_replace(['{{name}}', '{{ name }}'], e($name !== '' ? $name : 'there'), $h);
    }

    private static function emailBlock(array $b): string
    {
        $pad = 'padding:0 32px 18px';
        $al = static fn ($a) => in_array($a, ['center', 'right'], true) ? $a : 'left';
        switch ($b['type']) {
            case 'heading':
                $size = ['xl' => 30, 'lg' => 24, 'md' => 19][$b['size']] ?? 24;
                return '<tr><td class="nl-pad" style="' . $pad . ';text-align:' . $al($b['align']) . '">'
                    . ($b['kicker'] !== '' ? '<div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;font-weight:700;color:#c95a06;margin:0 0 6px">' . e($b['kicker']) . '</div>' : '')
                    . '<h2 style="margin:0;font-family:Georgia,\'Times New Roman\',serif;font-size:' . $size . 'px;line-height:1.25;color:#5a0718">' . e($b['text']) . '</h2></td></tr>';
            case 'text':
                $html = preg_replace(['#<p>#', '#<h2>#', '#<h3>#', '#<a #', '#<ul>#', '#<ol>#', '#<li>#', '#<img #'], [
                    '<p style="margin:0 0 12px">', '<h2 style="font-size:20px;color:#5a0718;margin:18px 0 8px">', '<h3 style="font-size:17px;color:#5a0718;margin:16px 0 6px">',
                    '<a style="color:#a8430a;font-weight:600" ', '<ul style="margin:0 0 12px;padding-left:20px">', '<ol style="margin:0 0 12px;padding-left:20px">', '<li style="margin:0 0 6px">', '<img style="max-width:100%;height:auto" ',
                ], $b['html']) ?? $b['html'];
                return '<tr><td class="nl-pad" style="' . $pad . ';font-size:15px;line-height:1.6;color:#341c0e;text-align:' . $al($b['align']) . '">' . $html . '</td></tr>';
            case 'image':
                if ($b['src'] === '') {
                    return '';
                }
                $w = (int) round(536 * $b['width'] / 100);
                $img = '<img src="' . e(self::abs($b['src'])) . '" alt="' . e($b['alt']) . '" width="' . $w . '" style="display:inline-block;width:100%;max-width:' . $w . 'px;height:auto;border:0;border-radius:10px">';
                if ($b['link'] !== '') {
                    $img = '<a href="' . e(self::abs($b['link'])) . '">' . $img . '</a>';
                }
                return '<tr><td class="nl-pad" style="' . $pad . ';text-align:' . $al($b['align']) . '">' . $img
                    . ($b['caption'] !== '' ? '<div style="font-size:12px;color:#7a6a5c;margin-top:6px">' . e($b['caption']) . '</div>' : '') . '</td></tr>';
            case 'button':
                return '<tr><td class="nl-pad" style="' . $pad . ';text-align:' . ($b['align'] === 'full' ? 'center' : $al($b['align'])) . '">' . self::emailButton($b['label'], $b['url'] ?: url('jobs'), $b['style'], $b['align'] === 'full') . '</td></tr>';
            case 'columns':
                $n = count($b['cols']);
                $w = (int) floor(100 / $n);
                $cells = '';
                foreach ($b['cols'] as $c) {
                    $cell = ($c['img'] !== '' ? '<img src="' . e(self::abs($c['img'])) . '" alt="" width="' . (int) (520 / $n) . '" style="width:100%;height:auto;border-radius:8px;display:block;margin:0 0 10px">' : '')
                        . ($c['title'] !== '' ? '<div style="font-weight:700;font-size:16px;color:#5a0718;margin:0 0 6px">' . e($c['title']) . '</div>' : '')
                        . '<div style="font-size:14px;line-height:1.55;color:#341c0e">' . preg_replace('#<p>#', '<p style="margin:0 0 8px">', $c['html']) . '</div>'
                        . ($c['btn'] !== '' && $c['url'] !== '' ? '<a href="' . e(self::abs($c['url'])) . '" style="color:#a8430a;font-weight:700;font-size:14px;text-decoration:none">' . e($c['btn']) . ' →</a>' : '');
                    $cells .= '<td class="nl-col" width="' . $w . '%" valign="top" style="padding:0 8px 12px;width:' . $w . '%">' . $cell . '</td>';
                }
                return '<tr><td style="padding:0 24px 8px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>' . $cells . '</tr></table></td></tr>';
            case 'jobs':
                $jobs = self::jobs($b);
                $out = '<tr><td class="nl-pad" style="padding:0 32px 6px">';
                if ($b['title'] !== '') {
                    $out .= '<div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;font-weight:700;color:#c95a06;margin:4px 0 10px">' . e($b['title']) . '</div>';
                }
                if (!$jobs) {
                    return $out . '<p style="color:#7a6a5c;font-size:14px;margin:0 0 14px">No new listings in the last ' . (int) $b['days'] . ' days — <a href="' . e(url('jobs')) . '" style="color:#a8430a">browse all open roles</a>.</p></td></tr>';
                }
                foreach ($jobs as $j) {
                    $logo = (string) ($j['logo_url'] ?? '');
                    $badge = $logo !== ''
                        ? '<img src="' . e(self::abs($logo)) . '" alt="" width="44" height="44" style="display:block;width:44px;height:44px;border-radius:10px;border:1px solid #eadfce;object-fit:contain;background:#fff">'
                        : '<div style="width:44px;height:44px;border-radius:10px;background:#f6e9dc;color:#5a0718;font-weight:800;font-size:15px;line-height:44px;text-align:center">' . e(initials((string) $j['org_name'])) . '</div>';
                    $chip = '<span style="display:inline-block;background:#f3eadf;color:#5a0718;border-radius:999px;padding:2px 9px;font-size:11px;font-weight:700;margin-right:6px">' . e(employment_label($j['employment_type'] ?? null) ?: 'Job') . '</span>';
                    $out .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #eee3d5;border-radius:12px;margin:0 0 10px;background:#fff"><tr>'
                        . '<td width="60" valign="top" style="padding:12px 0 12px 12px;width:60px">' . $badge . '</td>'
                        . '<td valign="top" style="padding:12px 14px 12px 4px"><a href="' . e(job_url($j)) . '" style="color:#341c0e;font-weight:700;font-size:15px;line-height:1.35;text-decoration:none">' . e($j['title']) . '</a>'
                        . '<div style="font-size:13px;color:#6b5a4c;margin:2px 0 6px">' . e($j['org_name']) . '</div>'
                        . '<div style="font-size:12px;color:#7a6a5c">' . $chip . e(self::place($j)) . ' &nbsp;·&nbsp; ' . e(self::deadline($j)) . '</div></td></tr></table>';
                }
                return $out . '<p style="margin:6px 0 14px"><a href="' . e(self::jobsLink($b)) . '" style="color:#a8430a;font-weight:700;font-size:14px;text-decoration:none">' . e($b['more'] ?: 'See all opportunities') . ' →</a></p></td></tr>';
            case 'media':
                $img = $b['img'] !== '' ? '<td class="nl-col" width="38%" valign="top" style="padding:0 14px 0 0;width:38%"><a href="' . e(self::abs($b['url'] ?: url('/'))) . '"><img src="' . e(self::abs($b['img'])) . '" alt="" width="190" style="width:100%;height:auto;border-radius:10px;display:block"></a></td>' : '';
                return '<tr><td class="nl-pad" style="' . $pad . '"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbf6ef;border-radius:14px"><tr><td style="padding:16px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>' . $img
                    . '<td class="nl-col" valign="top">' . ($b['kicker'] !== '' ? '<div style="font-size:11px;letter-spacing:.14em;text-transform:uppercase;font-weight:700;color:#c95a06;margin:0 0 4px">' . e($b['kicker']) . '</div>' : '')
                    . '<div style="font-weight:700;font-size:17px;color:#341c0e;line-height:1.3;margin:0 0 6px">' . e($b['title']) . '</div>'
                    . ($b['text'] !== '' ? '<div style="font-size:14px;color:#5f4d40;line-height:1.5;margin:0 0 10px">' . nl2br(e($b['text'])) . '</div>' : '')
                    . ($b['url'] !== '' ? self::emailButton($b['btn'], $b['url'], 'primary', false, true) : '') . '</td></tr></table></td></tr></table></td></tr>';
            case 'quote':
                return '<tr><td class="nl-pad" style="' . $pad . '"><div style="border-left:4px solid #c95a06;padding:6px 0 6px 16px;font-family:Georgia,serif;font-size:17px;line-height:1.5;color:#341c0e;font-style:italic">' . nl2br(e($b['text']))
                    . ($b['author'] !== '' ? '<div style="font-family:Arial,sans-serif;font-style:normal;font-size:13px;color:#7a6a5c;margin-top:8px">— ' . e($b['author']) . '</div>' : '') . '</div></td></tr>';
            case 'divider':
                return '<tr><td style="padding:6px 32px 22px"><div style="border-top:1px solid #eadfce;font-size:0;line-height:0">&nbsp;</div></td></tr>';
            case 'spacer':
                return '<tr><td style="height:' . (int) $b['height'] . 'px;font-size:0;line-height:0">&nbsp;</td></tr>';
            case 'html':
                return $b['code'] !== '' ? '<tr><td class="nl-pad" style="' . $pad . '">' . $b['code'] . '</td></tr>' : '';
        }
        return '';
    }

    public static function emailButton(string $label, string $href, string $style, bool $full, bool $small = false): string
    {
        [$bg, $fg, $bd] = match ($style) {
            'accent' => ['#c95a06', '#ffffff', '#c95a06'],
            'outline' => ['#ffffff', '#5a0718', '#5a0718'],
            'whatsapp' => ['#25D366', '#ffffff', '#25D366'],
            default => ['#5a0718', '#ffffff', '#5a0718'],
        };
        $pad = $small ? '9px 18px' : '13px 26px';
        $icon = $style === 'whatsapp' ? '<img src="' . e(url('assets/img/email/whatsapp.png')) . '" alt="" width="20" height="20" style="display:inline-block;width:20px;height:20px;vertical-align:-4px;margin-right:8px;border:0">' : '';
        return '<a href="' . e(self::abs($href)) . '" style="display:' . ($full ? 'block' : 'inline-block') . ';background:' . $bg . ';color:' . $fg . ';border:2px solid ' . $bd . ';border-radius:999px;padding:' . $pad
            . ';font-weight:700;font-size:' . ($small ? 14 : 15) . 'px;text-decoration:none;text-align:center;mso-padding-alt:0">' . $icon . e($label) . '</a>';
    }

    /* ---------------- Web rendering ---------------- */

    public static function web(array $blocks): string
    {
        $h = '';
        foreach ($blocks as $b) {
            $h .= self::webBlock($b);
        }
        return '<div class="blk-page">' . $h . '</div>';
    }

    private static function webBlock(array $b): string
    {
        $al = static fn ($a) => in_array($a, ['center', 'right'], true) ? ' blk--' . $a : '';
        switch ($b['type']) {
            case 'heading':
                $tag = $b['size'] === 'md' ? 'h3' : 'h2';
                return '<div class="blk blk-h blk-h--' . e($b['size']) . $al($b['align']) . '">' . ($b['kicker'] !== '' ? '<span class="eyebrow">' . e($b['kicker']) . '</span>' : '') . '<' . $tag . '>' . e($b['text']) . '</' . $tag . '></div>';
            case 'text':
                return '<div class="blk blk-text' . $al($b['align']) . '">' . $b['html'] . '</div>';
            case 'image':
                if ($b['src'] === '') {
                    return '';
                }
                $img = '<img src="' . e($b['src']) . '" alt="' . e($b['alt']) . '" loading="lazy" decoding="async">';
                if ($b['link'] !== '') {
                    $img = '<a href="' . e($b['link']) . '">' . $img . '</a>';
                }
                return '<figure class="blk blk-img' . $al($b['align']) . '" style="--w:' . (int) $b['width'] . '%">' . $img . ($b['caption'] !== '' ? '<figcaption>' . e($b['caption']) . '</figcaption>' : '') . '</figure>';
            case 'button':
                $cls = ['primary' => 'btn--primary', 'accent' => 'btn--accent', 'outline' => 'btn--ghost', 'whatsapp' => 'btn--wa'][$b['style']] ?? 'btn--primary';
                $ext = preg_match('#^https?://#', $b['url']) && !str_starts_with($b['url'], base_url()) ? ' target="_blank" rel="noopener"' : '';
                return '<p class="blk blk-btn' . ($b['align'] === 'full' ? ' blk-btn--full' : $al($b['align'])) . '"><a class="btn ' . $cls . '" href="' . e($b['url'] ?: url('jobs')) . '"' . $ext . '>'
                    . ($b['style'] === 'whatsapp' ? icon('whatsapp') : '') . e($b['label']) . '</a></p>';
            case 'columns':
                $h = '<div class="blk blk-cols blk-cols--' . count($b['cols']) . '">';
                foreach ($b['cols'] as $c) {
                    $h .= '<div class="blk-col">' . ($c['img'] !== '' ? '<img src="' . e($c['img']) . '" alt="" loading="lazy" decoding="async">' : '')
                        . ($c['title'] !== '' ? '<h3>' . e($c['title']) . '</h3>' : '') . '<div class="blk-text">' . $c['html'] . '</div>'
                        . ($c['btn'] !== '' && $c['url'] !== '' ? '<a class="blk-col__link" href="' . e($c['url']) . '">' . e($c['btn']) . ' →</a>' : '') . '</div>';
                }
                return $h . '</div>';
            case 'jobs':
                $jobs = self::jobs($b);
                $h = '<section class="blk blk-jobs">' . ($b['title'] !== '' ? '<h2>' . e($b['title']) . '</h2>' : '');
                if (!$jobs) {
                    return $h . '<p class="muted">New listings appear here as soon as they are published. <a href="' . e(url('jobs')) . '">Browse all open roles</a>.</p></section>';
                }
                ob_start();
                echo '<div class="grid grid-3">';
                foreach ($jobs as $j) {
                    partial('partials/job-card', ['job' => $j]);
                }
                echo '</div>';
                return $h . ob_get_clean() . '<p><a class="btn btn--ghost" href="' . e(self::jobsLink($b)) . '">' . e($b['more'] ?: 'See all opportunities') . '</a></p></section>';
            case 'media':
                return '<div class="blk blk-media">' . ($b['img'] !== '' ? '<img src="' . e($b['img']) . '" alt="" loading="lazy" decoding="async">' : '') . '<div>'
                    . ($b['kicker'] !== '' ? '<span class="eyebrow">' . e($b['kicker']) . '</span>' : '') . '<h3>' . e($b['title']) . '</h3>'
                    . ($b['text'] !== '' ? '<p>' . nl2br(e($b['text'])) . '</p>' : '')
                    . ($b['url'] !== '' ? '<a class="btn btn--primary btn--sm" href="' . e($b['url']) . '" target="_blank" rel="noopener">' . e($b['btn']) . '</a>' : '') . '</div></div>';
            case 'quote':
                return '<blockquote class="blk blk-quote"><p>' . nl2br(e($b['text'])) . '</p>' . ($b['author'] !== '' ? '<cite>— ' . e($b['author']) . '</cite>' : '') . '</blockquote>';
            case 'divider':
                return '<hr class="blk blk-hr">';
            case 'spacer':
                return '<div class="blk-spacer" style="height:' . (int) $b['height'] . 'px" aria-hidden="true"></div>';
            case 'html':
                return '<div class="blk blk-code">' . $b['code'] . '</div>';
        }
        return '';
    }

    /** Categories for the jobs block selector. */
    public static function categoryOptions(): array
    {
        try {
            return DB::all("SELECT slug, name FROM categories WHERE kind = 'job' ORDER BY sort_order, name");
        } catch (\Throwable) {
            return DB::all("SELECT slug, name FROM categories WHERE kind = 'job' ORDER BY name");
        }
    }
}
