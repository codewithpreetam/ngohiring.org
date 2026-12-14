<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Request;
use App\Core\Security;
use App\Services\JobQuery;

final class ApiController extends Controller
{
    /** Typeahead for the search box: job titles, organisations, locations, categories. */
    public function suggest(): void
    {
        if (!Security::rateLimit('suggest:' . Request::ipHash(), 120, 300)) {
            $this->json(['items' => []], 429);
            return;
        }
        $q = trim((string) (is_string($_GET['q'] ?? null) ? $_GET['q'] : ''));
        $kind = ($_GET['kind'] ?? '') === 'location' ? 'location' : 'keyword';
        if (mb_strlen($q) < 2 || mb_strlen($q) > 60) {
            $this->json(['items' => []]);
            return;
        }
        $like = str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $any = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $v = JobQuery::VISIBLE;
        $items = [];
        if ($kind === 'location') {
            foreach (DB::all("SELECT MAX(city) label, COUNT(*) n FROM jobs j WHERE {$v} AND city LIKE ? GROUP BY city_slug ORDER BY n DESC LIMIT 6", [$like]) as $r) {
                $items[] = ['label' => $r['label'], 'type' => 'City', 'n' => (int) $r['n']];
            }
            foreach (DB::all("SELECT MAX(state) label, COUNT(*) n FROM jobs j WHERE {$v} AND state LIKE ? GROUP BY state_slug ORDER BY n DESC LIMIT 3", [$like]) as $r) {
                $items[] = ['label' => $r['label'], 'type' => 'State', 'n' => (int) $r['n']];
            }
            foreach (DB::all('SELECT name label FROM countries WHERE name LIKE ? LIMIT 3', [$like]) as $r) {
                $items[] = ['label' => $r['label'], 'type' => 'Country'];
            }
            if (stripos('remote', $q) === 0) {
                $items[] = ['label' => 'Remote', 'type' => 'Work mode'];
            }
        } else {
            foreach (DB::all("SELECT title label, COUNT(*) n FROM jobs j WHERE {$v} AND title LIKE ? GROUP BY title ORDER BY n DESC LIMIT 5", [$any]) as $r) {
                $items[] = ['label' => $r['label'], 'type' => 'Job title'];
            }
            foreach (DB::all('SELECT name label, slug FROM organisations WHERE name LIKE ? LIMIT 4', [$any]) as $r) {
                $items[] = ['label' => $r['label'], 'type' => 'Organisation', 'url' => url('organisations/' . $r['slug'])];
            }
            foreach (DB::all("SELECT name label, slug FROM categories WHERE kind = 'job' AND (name LIKE ? OR keywords LIKE ?) LIMIT 3", [$any, $any]) as $r) {
                $items[] = ['label' => $r['label'], 'type' => 'Category', 'url' => url($r['slug'] . '-jobs')];
            }
        }
        header('Cache-Control: public, max-age=300');
        $this->json(['items' => $items]);
    }
}
