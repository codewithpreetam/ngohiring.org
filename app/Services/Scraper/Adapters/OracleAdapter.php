<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * Oracle Recruiting Cloud (Oracle Fusion HCM "Candidate Experience") career sites, read through the public,
 * unauthenticated REST API the career site itself uses. Used by Save the Children, CRS, NRC, IOM, UNFPA and others.
 * Careers page looks like https://<host>/hcmUI/CandidateExperience/en/sites/<site>/requisitions
 * config: { "host": "hcri.fa.em2.oraclecloud.com", "site": "CX_1", "org_name": "Save the Children International",
 *           "org_website": "https://www.savethechildren.net", "countries": ["IN"] (optional ISO filter) }
 */
final class OracleAdapter implements AdapterInterface
{
    private const PAGE = 100;

    public function hosts(array $source): array
    {
        $h = self::host($source['cfg'] ?? []);
        return $h !== '' ? [$h] : [];
    }

    public function isCompleteListing(): bool
    {
        return true;
    }

    private static function host(array $cfg): string
    {
        $h = strtolower(trim((string) ($cfg['host'] ?? '')));
        return preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)*\.oraclecloud\.com$/', $h) ? $h : '';
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $cfg = $source['cfg'];
        $host = self::host($cfg);
        $site = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($cfg['site'] ?? ''));
        if ($host === '' || $site === '') {
            throw new \RuntimeException('Oracle source needs "host" (…oraclecloud.com) and "site" (e.g. CX_1) in its config');
        }
        $api = 'https://' . $host . '/hcmRestApi/resources/latest/';
        $countries = array_map('strtoupper', array_filter((array) ($cfg['countries'] ?? [])));
        $list = [];
        $total = null;
        for ($offset = 0; $offset < 2000; $offset += self::PAGE) {
            $res = $http->get($api . 'recruitingCEJobRequisitions?onlyData=true&expand=requisitionList.secondaryLocations&finder=findReqs;siteNumber='
                . $site . ',limit=' . self::PAGE . ',offset=' . $offset . ',sortBy=POSTING_DATES_DESC', ['Accept: application/json']);
            if ($res['status'] !== 200) {
                throw new \RuntimeException('Oracle job search returned HTTP ' . $res['status']);
            }
            $data = json_decode($res['body'], true);
            $page = $data['items'][0] ?? null;
            if (!is_array($page) || !isset($page['requisitionList']) || !is_array($page['requisitionList'])) {
                throw new \RuntimeException('Unexpected Oracle job search response');
            }
            $total ??= (int) ($page['TotalJobsCount'] ?? 0);
            foreach ($page['requisitionList'] as $r) {
                if (!empty($r['Id'])) {
                    $list[(string) $r['Id']] = $r;
                }
            }
            if (count($page['requisitionList']) < self::PAGE || count($list) >= $total) {
                break;
            }
        }
        $log('info', 'Oracle career site returned ' . count($list) . ' of ' . (int) $total . ' jobs');
        $n = 0;
        foreach ($list as $id => $r) {
            if ($countries && !in_array(strtoupper((string) ($r['PrimaryLocationCountry'] ?? '')), $countries, true)) {
                continue;
            }
            if ($n++ >= $limit) {
                break;
            }
            $res = $http->get($api . 'recruitingCEJobRequisitionDetails?expand=all&onlyData=true&finder=ById;Id=%22' . rawurlencode((string) $id) . '%22,siteNumber=' . $site, ['Accept: application/json']);
            if (in_array($res['status'], [429, 503], true)) {
                $log('warning', 'Site is rate-limiting (HTTP ' . $res['status'] . '); stopping this source until the next run');
                return;
            }
            $d = $res['status'] === 200 ? (json_decode($res['body'], true)['items'][0] ?? null) : null;
            if (!is_array($d)) {
                $log('info', 'Job details returned HTTP ' . $res['status'], ['id' => $id]);
                continue;
            }
            $url = 'https://' . $host . '/hcmUI/CandidateExperience/en/sites/' . $site . '/job/' . rawurlencode((string) $id);
            yield ['url' => $url, 'external_id' => 'oracle-' . $site . '-' . $id, 'posting' => $this->map($d + $r, $source, $url)];
        }
    }

    public function map(array $j, array $source, string $url): array
    {
        $cfg = $source['cfg'];
        $cc = strtoupper(trim((string) ($j['PrimaryLocationCountry'] ?? '')));
        $places = [trim((string) ($j['PrimaryLocation'] ?? ''))];
        foreach ((array) ($j['secondaryLocations'] ?? []) as $s) {
            if (!empty($s['Name'])) {
                $places[] = (string) $s['Name'];
            }
        }
        $locText = implode('; ', array_values(array_unique(array_filter($places))));
        $loc = LocationParser::parse($locText, $cc !== '' ? $cc : ($cfg['default_country'] ?? null));
        $wt = strtolower((string) ($j['WorkplaceTypeCode'] ?? '') . ' ' . (string) ($j['WorkplaceType'] ?? ''));
        $work = match (true) {
            str_contains($wt, 'remote') => 'remote',
            str_contains($wt, 'hybrid') => 'hybrid',
            str_contains($wt, 'site') || str_contains($wt, 'office') => 'onsite',
            default => null,
        };
        if ($work === 'remote') {
            $loc['jobLocationType'] = 'TELECOMMUTE';
            if (empty($loc['applicantLocationRequirements']) && $cc !== '') {
                $loc['applicantLocationRequirements'] = [['@type' => 'Country', 'name' => $cc]];
            }
        }
        // The description is split into up to four parts; keep the employer's order.
        $desc = '';
        foreach (['ExternalDescriptionStr', 'ExternalResponsibilitiesStr', 'ExternalQualificationsStr', 'CorporateDescriptionStr'] as $k) {
            $part = trim((string) ($j[$k] ?? ''));
            if ($part !== '' && !str_contains($desc, $part)) {
                $desc .= ($desc !== '' ? "\n" : '') . $part;
            }
        }
        $schedule = trim((string) ($j['JobSchedule'] ?? '') . ' ' . (string) ($j['WorkerType'] ?? '') . ' ' . (string) ($j['ContractType'] ?? ''));
        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => trim((string) ($j['Title'] ?? '')),
            'description' => $desc,
            'datePosted' => $j['ExternalPostedStartDate'] ?? ($j['PostedDate'] ?? null),
            'validThrough' => $j['ExternalPostedEndDate'] ?? ($j['PostingEndDate'] ?? null),
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $cfg['org_name'] ?? $source['organisation'] ?? null, 'sameAs' => $cfg['org_website'] ?? null]),
            'url' => $url,
            'employmentType' => $schedule !== '' ? \App\Services\Scraper\Normalizer::statedEmploymentType('Employment type: ' . $schedule) : null,
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'Oracle Recruiting', 'value' => (string) ($j['Id'] ?? '')],
            'directApply' => false,
            '_location_text' => $locText,
            '_work_mode' => $work,
        ];
        return array_filter($posting, static fn ($v) => $v !== null && $v !== '') + $loc;
    }
}
