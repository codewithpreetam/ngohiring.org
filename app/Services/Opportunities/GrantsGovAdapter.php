<?php
declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Core\DB;
use App\Core\Http;
use App\Data\Geo;

/**
 * Grants.gov (official US federal API). Only international, social-sector funders:
 * the State Department (embassies, democracy & human rights, trafficking, education
 * exchanges), the Labor Department's international labour bureau, and similar.
 */
final class GrantsGovAdapter implements AdapterInterface
{
    private const SEARCH = 'https://api.grants.gov/v1/api/search2';
    private const DETAIL = 'https://api.grants.gov/v1/api/fetchOpportunity';
    public const AGENCIES = ['DOS', 'DOL-ILAB', 'USAID', 'IAF', 'USADF', 'MCC', 'PC'];

    public function hosts(array $cfg): array
    {
        return ['api.grants.gov'];
    }

    public function fetch(array $cfg, Http $http, callable $log, int $max): iterable
    {
        $http->respectRobots = false; // a public JSON API (no robots.txt); we only call the documented endpoints
        $details = (int) ($cfg['details_per_run'] ?? 25);
        $agencies = (array) ($cfg['agencies'] ?? self::AGENCIES);
        // The API's agency filter wants exact sub-agency codes (DOS-KHM, DOS-ECA…), so read the open list and filter here.
        for ($start = 0; $start < 5000; $start += 1000) {
            $res = $http->postJson(self::SEARCH, ['rows' => 1000, 'startRecordNum' => $start, 'oppStatuses' => 'forecasted|posted'], ['Accept: application/json']);
            if ($res['status'] !== 200) {
                $log('warning', 'search HTTP ' . $res['status']);
                break;
            }
            $data = (array) (json_decode((string) $res['body'], true)['data'] ?? []);
            $hits = (array) ($data['oppHits'] ?? []);
            foreach ($hits as $h) {
                $code = (string) ($h['agencyCode'] ?? '');
                $ok = false;
                foreach ($agencies as $a) {
                    $ok = $ok || $code === $a || str_starts_with($code, $a . '-');
                }
                if (!$ok) {
                    continue;
                }
                $row = self::mapHit((array) $h);
                if (!$row) {
                    continue;
                }
                // Full text: fetched once for new grants (a few per run), kept afterwards.
                $known = DB::val('SELECT 1 FROM opportunities WHERE external_id = ?', [$row['external_id']]);
                if (!$known) {
                    if ($details-- <= 0) {
                        continue; // next run
                    }
                    $d = $http->postJson(self::DETAIL, ['opportunityId' => (int) $h['id']], ['Accept: application/json']);
                    $syn = $d['status'] === 200 ? (array) (json_decode((string) $d['body'], true)['data']['synopsis'] ?? []) : [];
                    $row = self::withDetail($row, $syn);
                } else {
                    unset($row['description'], $row['overview']);
                }
                yield $row;
            }
            if (count($hits) < 1000 || $start + 1000 >= (int) ($data['hitCount'] ?? 0)) {
                break;
            }
        }
    }

    public static function mapHit(array $h): ?array
    {
        $id = (int) ($h['id'] ?? 0);
        $title = trim(html_entity_decode((string) ($h['title'] ?? ''), ENT_QUOTES | ENT_HTML5));
        if (!$id || $title === '' || preg_match('/^(Notice of Intent|Special Notice)/i', $title)) {
            return null;
        }
        $close = (string) ($h['closeDate'] ?? '');
        $deadline = null;
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $close, $m) && (int) $m[3] < 2090) {
            $deadline = sprintf('%04d-%02d-%02d 23:59:00', $m[3], $m[1], $m[2]);
        }
        // Many embassy programmes stay "posted" for years with no closing date: keep only recent ones.
        $opened = preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) ($h['openDate'] ?? ''), $om) ? strtotime("{$om[3]}-{$om[1]}-{$om[2]} UTC") : 0;
        if ($deadline === null && $opened < time() - 365 * 86400) {
            return null;
        }
        $agency = trim((string) ($h['agency'] ?? ''));
        $cc = Importer::countryIn($title . ' ' . $agency);
        $url = 'https://www.grants.gov/search-results-detail/' . $id;
        $overview = ($agency ?: 'A US government agency') . ' funding opportunity ' . ($h['number'] ?? '') . '.';
        return [
            'type' => Text::fundingType($title),
            'external_id' => 'gg-' . $id,
            'title' => $title,
            'provider' => $agency !== '' ? $agency : 'US Government',
            'overview' => $overview,
            'description' => '<p>' . e($overview) . ' Read the full notice of funding opportunity on Grants.gov.</p>',
            'location' => $cc ? Geo::COUNTRIES[$cc][0] : 'International',
            'country_code' => $cc,
            'deadline' => $deadline,
            'opening_date' => preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) ($h['openDate'] ?? ''), $o) ? "{$o[3]}-{$o[1]}-{$o[2]}" : null,
            'notice_type' => ($h['oppStatus'] ?? '') === 'forecasted' ? 'Forecast' : null,
            'reference_no' => (string) ($h['number'] ?? '') ?: null,
            'apply_url' => $url,
            'source_url' => $url,
        ];
    }

    public static function withDetail(array $row, array $s): array
    {
        if (!$s) {
            return $row;
        }
        $desc = (string) ($s['synopsisDesc'] ?? '');
        if ($desc !== '') {
            $row['description'] = Text::html($desc);
            $row['overview'] = Text::summary($desc, 300);
        }
        // "responseDateStr": "2029-05-07-00-00-00" is the closing date when the search list has none.
        if (empty($row['deadline']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) ($s['responseDateStr'] ?? ''), $m) && (int) $m[1] < 2090) {
            $row['deadline'] = "{$m[1]}-{$m[2]}-{$m[3]} 23:59:00";
        }
        $elig = trim((string) ($s['applicantEligibilityDesc'] ?? ''));
        if ($elig !== '') {
            $row['eligibility'] = Text::html($elig);
        }
        $ceiling = (float) preg_replace('/[^0-9.]/', '', (string) ($s['awardCeiling'] ?? ''));
        if ($ceiling > 0) {
            $row['funding_amount'] = $ceiling;
            $row['currency'] = 'USD';
        }
        return $row;
    }
}
