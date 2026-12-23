<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Request;
use App\Core\Security;

/** Google AdSense + custom ad placements controlled from Admin > Ads. */
final class Ads
{
    private static ?array $slots = null;
    public static string $pageType = 'page';

    public static function enabled(): bool
    {
        if (setting('ads_enabled', '0') !== '1') {
            return false;
        }
        $path = Request::path();
        foreach (array_filter(array_map('trim', preg_split('/[,\r\n]+/', (string) setting('ads_excluded_paths', '')) ?: [])) as $ex) {
            $ex = rtrim($ex, '*');
            if ($ex !== '' && str_starts_with($path, $ex)) {
                return false;
            }
        }
        return true;
    }

    public static function client(): string
    {
        $c = trim((string) setting('adsense_client', ''));
        return preg_match('/^ca-pub-\d{10,20}$/', $c) ? $c : '';
    }

    /** <head> loader. Loading the script once also enables Auto ads if switched on in AdSense. */
    public static function headScript(): string
    {
        if (!self::enabled() || self::client() === '') {
            return '';
        }
        $n = e(Security::nonce());
        return '<script nonce="' . $n . '">window.adsbygoogle=window.adsbygoogle||[];try{if(localStorage.getItem("ngoh_consent")!=="all"){window.adsbygoogle.requestNonPersonalizedAds=1;}}catch(e){}</script>'
            // The ad script (about 150 KB of JavaScript) loads after the page: on the visitor's first scroll, tap or key, or 4 s after
            // load. The page itself shows at full speed; ad slots are filled a moment later.
            . '<script nonce="' . $n . '">(function(){var d=0,ev=["scroll","pointerdown","keydown","touchstart","mousemove"];function go(){if(d)return;d=1;ev.forEach(function(x){removeEventListener(x,go,{passive:true})});var s=document.createElement("script");s.async=true;s.crossOrigin="anonymous";s.src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . e(self::client()) . '";document.head.appendChild(s)}ev.forEach(function(x){addEventListener(x,go,{passive:true,once:true})});addEventListener("load",function(){setTimeout(go,4000)})})();</script>';
        // No enable_page_level_ads push: the loader above already turns on Auto ads (switched on or off in AdSense itself), and
        // pushing it again throws "Only one 'enable_page_level_ads' allowed per page" on every page.
    }

    public static function autoAds(): bool
    {
        return setting('adsense_auto_ads', '0') === '1';
    }

    /** Site-ownership tag for connecting the AdSense account. Shown whenever a publisher ID is saved, even with ads off. */
    public static function verifyMeta(): string
    {
        return self::client() !== '' ? '<meta name="google-adsense-account" content="' . e(self::client()) . '">' : '';
    }

    private static function slots(): array
    {
        if (self::$slots === null) {
            self::$slots = [];
            try {
                foreach (DB::all('SELECT * FROM ad_slots WHERE enabled = 1') as $s) {
                    self::$slots[$s['placement']] = $s;
                }
            } catch (\Throwable) {
            }
        }
        return self::$slots;
    }

    public static function slot(string $placement, string $extraClass = ''): string
    {
        if (!self::enabled()) {
            return '';
        }
        $s = self::slots()[$placement] ?? null;
        if (!$s) {
            return '';
        }
        $pages = array_map('trim', explode(',', (string) $s['pages']));
        if (!in_array('all', $pages, true) && !in_array(self::$pageType, $pages, true)) {
            return '';
        }
        $device = $s['device'] !== 'all' ? ' ad--' . $s['device'] . '-only' : '';
        $label = e((string) setting('ads_label', 'Advertisement'));
        $html = '';
        if ($s['ad_type'] === 'custom' && trim((string) $s['custom_html']) !== '') {
            // Admin-supplied code: inject the CSP nonce into its <script> tags.
            $html = preg_replace('/<script\b(?![^>]*\bnonce=)/i', '<script nonce="' . e(Security::nonce()) . '"', (string) $s['custom_html']) ?? '';
        } elseif ($s['ad_type'] === 'adsense' && self::client() !== '' && preg_match('/^\d{6,20}$/', (string) $s['adsense_slot'])) {
            $fmt = (string) $s['ad_format'];
            $attrs = 'class="adsbygoogle" style="display:block' . ($fmt === 'fluid' ? ';text-align:center' : '') . '" data-ad-client="' . e(self::client()) . '" data-ad-slot="' . e($s['adsense_slot']) . '"';
            $attrs .= match ($fmt) {
                'fluid' => ' data-ad-format="fluid" data-ad-layout="in-article"',
                'rectangle' => ' data-ad-format="rectangle"',
                'horizontal' => ' data-ad-format="horizontal" data-full-width-responsive="true"',
                'vertical' => ' data-ad-format="vertical"',
                default => ' data-ad-format="auto" data-full-width-responsive="true"',
            };
            $html = '<ins ' . $attrs . '></ins><script nonce="' . e(Security::nonce()) . '">(adsbygoogle=window.adsbygoogle||[]).push({});</script>';
        }
        if ($html === '') {
            return '';
        }
        return '<aside class="ad ad--' . e($placement) . $device . ' ' . e($extraClass) . '" aria-label="' . $label . '"><span class="ad__label">' . $label . '</span>' . $html . '</aside>';
    }

    public static function adsTxt(): string
    {
        $lines = [];
        $c = self::client();
        if ($c !== '') {
            $lines[] = 'google.com, ' . str_replace('ca-', '', $c) . ', DIRECT, f08c47fec0942fa0';
        }
        $extra = trim((string) setting('ads_txt_extra', ''));
        if ($extra !== '') {
            $lines[] = $extra;
        }
        return implode("\n", $lines) . "\n";
    }
}
