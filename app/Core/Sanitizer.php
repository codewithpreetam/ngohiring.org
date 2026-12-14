<?php
declare(strict_types=1);

namespace App\Core;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allowlist HTML sanitiser built on DOMDocument.
 * Drops scripts, styles, event handlers, iframes, forms, tracking pixels and unsafe URLs.
 */
final class Sanitizer
{
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'sub' => [], 'sup' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'pre' => [], 'code' => [],
        'a' => ['href', 'title'], 'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        'figure' => [], 'figcaption' => [], 'span' => [], 'div' => [],
    ];
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'form', 'input', 'button', 'select', 'textarea', 'head', 'title', 'meta', 'link', 'base', 'frame', 'frameset', 'applet', 'audio', 'video', 'canvas'];
    private const RENAME = ['h1' => 'h2', 'h6' => 'h5', 'dl' => 'ul', 'dt' => 'li', 'dd' => 'li', 'section' => 'div', 'article' => 'div', 'header' => 'div', 'footer' => 'div', 'main' => 'div', 'font' => 'span', 'center' => 'div'];

    public static function html(?string $html, bool $allowImages = true): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        if (strlen($html) > 500000) {
            $html = substr($html, 0, 500000);
        }
        // Plain text with newlines -> paragraphs.
        if (!preg_match('/<[a-z][^>]*>/i', $html)) {
            $paras = preg_split("/\n\s*\n/", str_replace("\r", '', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?: [];
            return implode("\n", array_map(static fn ($p) => '<p>' . nl2br(e(trim($p)), false) . '</p>', array_filter($paras, static fn ($p) => trim($p) !== '')));
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__root');
        if (!$root) {
            return e(strip_tags($html));
        }
        self::clean($root, $doc, $allowImages);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        // Collapse empty paragraphs and excessive breaks.
        $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#i', '', $out) ?? $out;
        $out = preg_replace('#(<br>\s*){3,}#i', '<br><br>', $out) ?? $out;
        return trim($out);
    }

    private static function clean(DOMNode $node, DOMDocument $doc, bool $allowImages): void
    {
        $children = [];
        foreach ($node->childNodes as $c) {
            $children[] = $c;
        }
        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true) || ($tag === 'img' && !$allowImages)) {
                $node->removeChild($child);
                continue;
            }
            if (isset(self::RENAME[$tag])) {
                $new = $doc->createElement(self::RENAME[$tag]);
                while ($child->firstChild) {
                    $new->appendChild($child->firstChild);
                }
                $node->replaceChild($new, $child);
                $child = $new;
                $tag = self::RENAME[$tag];
            }
            if (!isset(self::ALLOWED[$tag])) {
                // Unwrap unknown element but keep its children.
                self::clean($child, $doc, $allowImages);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            $allowedAttrs = self::ALLOWED[$tag];
            $attrs = [];
            foreach ($child->attributes as $a) {
                $attrs[] = $a->name;
            }
            foreach ($attrs as $name) {
                if (!in_array(strtolower($name), $allowedAttrs, true)) {
                    $child->removeAttribute($name);
                }
            }
            if ($tag === 'a') {
                $href = self::safeUrl($child->getAttribute('href'), true);
                if ($href === null) {
                    $child->removeAttribute('href');
                } else {
                    $child->setAttribute('href', $href);
                    if (preg_match('#^https?://#i', $href) && parse_url($href, PHP_URL_HOST) !== parse_url(base_url(), PHP_URL_HOST)) {
                        $child->setAttribute('rel', 'nofollow noopener noreferrer');
                        $child->setAttribute('target', '_blank');
                    }
                }
            }
            if ($tag === 'img') {
                $src = self::safeUrl($child->getAttribute('src'), false);
                $w = $child->getAttribute('width');
                $h = $child->getAttribute('height');
                // Drop 1x1 tracking pixels.
                if ($src === null || ($w !== '' && (int) $w <= 2) || ($h !== '' && (int) $h <= 2)) {
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('src', $src);
                $child->setAttribute('loading', 'lazy');
                if (!$child->hasAttribute('alt')) {
                    $child->setAttribute('alt', '');
                }
            }
            foreach (['colspan', 'rowspan', 'width', 'height'] as $num) {
                if ($child->hasAttribute($num) && !ctype_digit($child->getAttribute($num))) {
                    $child->removeAttribute($num);
                }
            }
            self::clean($child, $doc, $allowImages);
        }
    }

    public static function safeUrl(string $url, bool $allowMailto): ?string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $url = preg_replace('/[\x00-\x20\x7F]+/', '', $url) ?? '';
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        if (str_starts_with($url, '#')) {
            return $url;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        if ($allowMailto && $scheme === 'mailto' && filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL)) {
            return $url;
        }
        return null;
    }

    /** Validates an absolute http(s) URL for storage. */
    public static function url(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        $u = self::safeUrl($url, false);
        return ($u !== null && preg_match('#^https?://#i', $u)) ? mb_substr($u, 0, 1000) : null;
    }
}
