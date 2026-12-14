<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Services\Region;

/** The flag menu: /region?cc=KE&back=/jobs remembers the visitor's country for a year and returns them to the page. */
final class RegionController extends Controller
{
    public function set(): void
    {
        $cc = strtoupper(Request::str('cc', 2, 'get'));
        $back = Request::str('back', 500, 'get');
        if (!preg_match('#^/(?!/)[^\\\\\s]*$#', $back)) {
            $back = '/';
        }
        if (Region::valid($cc)) {
            setcookie(Region::COOKIE, $cc, ['expires' => time() + 365 * 86400, 'path' => '/', 'secure' => Request::isHttps(), 'httponly' => false, 'samesite' => 'Lax']);
        }
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        redirect(rtrim(url('/'), '/') . $back);
    }
}
