<?php
declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Core\Http;
use App\Data\Geo;

/**
 * EU Funding & Tenders portal (official public search API). Only the social-sector part:
 * EuropeAid calls for proposals and tenders in partner countries, and calls from the citizens'
 * values, humanitarian, solidarity, migration, health, justice, social and Erasmus capacity-building
 * programmes, plus info days and events for those programmes. Research, space, energy and
 * industry calls are left out.
 */
final class EuFundingAdapter implements AdapterInterface
{
    private const API = 'https://api.tech.ec.europa.eu/search-api/prod/rest/search';
    private const OPEN = ['31094501', '31094502']; // forthcoming, open
    /** Social-sector call codes. */
    public const TOPIC_RE = '/^(CERV|ESC|HUMA|AMIF|EU4H|JUST|SOCPL|ESF|EUSF|ERASMUS-(EDU-\d{4}-CB|YOUTH|JMO|SPORT)|ERASMUS-LS|ERASMUS-EDU-\d{4}-PI-ALL-INNO-EDU-ENTERP)/';
    /** Programmes whose events count as social-sector. */
    public const EVENT_RE = '/Citizens, Equality, Rights|\bCERV\b|Erasmus|Solidarity Corps|Humanitarian|Global Europe|NDICI|Asylum|Migration|EU4Health|Justice|Social Fund|ESF|Employment and Social|Neighbourhood|Development Cooperation|Pre-Accession/i';
    public const PAGE = 'https://ec.europa.eu/info/funding-tenders/opportunities/portal/screen/opportunities/topic-details/';

    public function hosts(array $cfg): array
    {
        return ['api.tech.ec.europa.eu'];
    }

    public function fetch(array $cfg, Http $http, callable $log, int $max): iterable
    {
        $http->respectRobots = false; // a public JSON API (no robots.txt); we only call the documented search endpoint
        $n = 0;
        // 1. EuropeAid calls for proposals and tenders (type 2).
        foreach ($this->search($http, ['bool' => ['must' => [['terms' => ['type' => ['2']]], ['terms' => ['status' => self::OPEN]]]]], 3, $log) as $r) {
            if ($row = self::mapEuropeAid($r)) {
                $n++;
                yield $row;
            }
        }
        // 2. Social-sector topics and cascade calls (types 1 and 8).
        foreach ($this->search($http, ['bool' => ['must' => [['terms' => ['type' => ['1', '8']]], ['terms' => ['status' => self::OPEN]]]]], 15, $log) as $r) {
            if ($row = self::mapTopic($r)) {
                $n++;
                yield $row;
            }
        }
        // 3. Events (info days, brokerage events, webinars) for those programmes.
        if (($cfg['events'] ?? true) && $n < $max) {
            foreach ($this->search($http, ['bool' => ['must' => [['terms' => ['DATASOURCE' => ['SEDIA-EVENTS-PROD']]], ['terms' => ['language' => ['en']]]]]], 4, $log, 'es_SortDate') as $r) {
                if ($row = self::mapEvent($r)) {
                    yield $row;
                }
            }
        }
    }

    /** Pages of results (100 each). */
    private function search(Http $http, array $query, int $pages, callable $log, ?string $sort = null): iterable
    {
        for ($p = 1; $p <= $pages; $p++) {
            $parts = ['query' => json_encode($query), 'languages' => '["en"]'];
            if ($sort) {
                $parts['sort'] = json_encode(['order' => 'DESC', 'field' => $sort]);
            }
            $boundary = 'ngoh' . bin2hex(random_bytes(8));
            $body = '';
            foreach ($parts as $name => $json) {
                $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$name}\"; filename=\"{$name}.json\"\r\nContent-Type: application/json\r\n\r\n{$json}\r\n";
            }
            $body .= "--{$boundary}--\r\n";
            $res = $http->request('POST', self::API . '?' . http_build_query(['apiKey' => 'SEDIA', 'text' => '***', 'pageSize' => 100, 'pageNumber' => $p]), $body,
                ['Content-Type: multipart/form-data; boundary=' . $boundary, 'Accept: application/json']);
            if ($res['status'] !== 200) {
                $log('warning', 'EU search HTTP ' . $res['status']);
                return;
            }
            $d = json_decode((string) $res['body'], true);
            $results = (array) ($d['results'] ?? []);
            yield from $results;
            if (count($results) < 100 || $p * 100 >= (int) ($d['totalResults'] ?? 0)) {
                return;
            }
        }
    }

    private static function m(array $r, string $k): string
    {
        $v = $r['metadata'][$k] ?? null;
        return trim(is_array($v) ? (string) ($v[0] ?? '') : (string) $v);
    }

    /** "EuropeAid/187607/DD/ACT/UZ" → grant in Uzbekistan; SER/SUP/WKS → tender. */
    public static function mapEuropeAid(array $r): ?array
    {
        $id = self::m($r, 'identifier');
        if (!str_starts_with($id, 'EuropeAid/')) {
            return null;
        }
        $parts = explode('/', $id);
        $kind = strtoupper($parts[3] ?? '');
        $cc = strtoupper((string) end($parts));
        $cc = strlen($cc) === 2 && isset(Geo::COUNTRIES[$cc]) ? $cc : null;
        $country = $cc ? Geo::COUNTRIES[$cc][0] : null;
        $isTender = in_array($kind, ['SER', 'SUP', 'WKS'], true);
        $title = self::m($r, 'title');
        if (!Text::isSocial($title)) {
            return null; // institution-building contracts (banking, customs, statistics…) are not social-sector
        }
        $budget = (float) self::m($r, 'budget');
        $ref = self::m($r, 'REFERENCE');
        $url = self::m($r, 'url') ?: self::PAGE . rawurlencode($ref);
        $what = $isTender ? 'EU tender (' . ['SER' => 'services', 'SUP' => 'supplies', 'WKS' => 'works'][$kind] . ')' : 'EU call for proposals';
        $overview = $what . ($country ? ' in ' . $country : '') . ' published by the European Union under its external cooperation programmes (EuropeAid). Reference ' . $id . '.';
        $desc = self::m($r, 'description');
        return [
            'type' => $isTender ? 'tender' : Text::fundingType($title),
            'external_id' => 'eu-' . substr(preg_replace('/[^A-Za-z0-9]/', '', $ref ?: $id) ?? '', 0, 70),
            'title' => $title,
            'provider' => 'European Union (EuropeAid)',
            'overview' => $overview,
            'description' => Text::html($desc !== '' ? $desc : '<p>' . e($overview) . ' Read the guidelines and documents on the EU Funding &amp; Tenders portal.</p>'),
            'location' => $country,
            'country_code' => $cc,
            'deadline' => Importer::dateFrom(self::m($r, 'deadlineDate')),
            'opening_date' => substr(self::m($r, 'startDate'), 0, 10) ?: null,
            'funding_amount' => $budget > 0 ? $budget : null,
            'currency' => $budget > 0 ? 'EUR' : null,
            'notice_type' => $isTender ? 'Request for proposals' : null,
            'reference_no' => $id,
            'apply_url' => $url,
            'source_url' => $url,
        ];
    }

    /** A programme topic or cascade call, kept only for social-sector programmes. */
    public static function mapTopic(array $r): ?array
    {
        $id = self::m($r, 'identifier');
        if ($id === '' || !preg_match(self::TOPIC_RE, $id)) {
            return null;
        }
        // Some calls carry only their code as a title: use the first readable name.
        $title = '';
        foreach (self::m($r, 'type') === '8' ? ['callTitle', 'title', 'caName'] : ['title', 'callTitle', 'caName'] as $k) {
            $t = self::m($r, $k);
            if ($t !== '' && !preg_match('/^[A-Z0-9][A-Za-z0-9-]*$/', $t) && $t !== 'true') {
                $title = $t;
                break;
            }
        }
        if ($title === '') {
            return null;
        }
        $desc = self::m($r, 'descriptionByte') ?: self::m($r, 'description');
        $url = self::m($r, 'url') ?: self::PAGE . rawurlencode($id);
        $budget = (float) self::m($r, 'budget');
        $cc = Importer::countryIn($title);
        // Erasmus capacity-building calls name a world region ("…: Asia", "…in Sub-Saharan Africa").
        $region = null;
        $where = 'EU member states and eligible countries';
        foreach (['/\b(South[- ]East |Central )?Asia\b|Pacific/i' => 'asia', '/Africa/i' => 'africa', '/Latin America|Caribbean/i' => 'latin-america', '/Middle East|Mediterranean|Neighbo(u)?rhood South/i' => 'middle-east'] as $re => $slug) {
            if (!$cc && preg_match($re, $title, $rm)) {
                $region = $slug;
                $where = 'Partner countries: ' . trim($rm[0]);
                break;
            }
        }
        return [
            'type' => Text::fundingType($title),
            'external_id' => 'eu-' . substr(preg_replace('/[^A-Za-z0-9]/', '', $id) ?? '', 0, 70),
            'title' => $title,
            'provider' => 'European Commission',
            'overview' => Text::summary($desc, 300) ?: 'EU funding call ' . $id . '.',
            'description' => Text::html($desc),
            'location' => $cc ? Geo::COUNTRIES[$cc][0] : $where,
            'country_code' => $cc,
            'region' => $cc ? null : ($region ?? 'europe'),
            'deadline' => Importer::dateFrom(self::m($r, 'deadlineDate')),
            'opening_date' => substr(self::m($r, 'startDate'), 0, 10) ?: null,
            'funding_amount' => $budget > 0 ? $budget : null,
            'currency' => $budget > 0 ? 'EUR' : null,
            'reference_no' => $id,
            'apply_url' => $url,
            'source_url' => $url,
        ];
    }

    /** An info day or event for a social-sector programme that has not ended. */
    public static function mapEvent(array $r): ?array
    {
        $programmes = implode('; ', (array) ($r['metadata']['esST_programmes'] ?? []));
        $title = self::m($r, 'title');
        if (!preg_match(self::EVENT_RE, $programmes . ' ' . $title) || self::m($r, 'language') !== 'en') {
            return null;
        }
        $end = Importer::dateFrom(self::m($r, 'esDA_endDate'));
        $start = Importer::dateFrom(self::m($r, 'startDate'), '00:00:00');
        if (!$end && !$start) {
            return null;
        }
        $desc = self::m($r, 'description');
        $url = self::m($r, 'url');
        $details = self::m($r, 'esIN_detailsUrl');
        return [
            'type' => 'event',
            'external_id' => 'euev-' . preg_replace('/[^0-9A-Za-z]/', '', self::m($r, 'REFERENCE') ?: self::m($r, 'esNU_id')),
            'title' => $title,
            'provider' => 'European Commission',
            'overview' => Text::summary($desc, 300),
            'description' => Text::html($desc . ($programmes !== '' ? '<p><strong>Programmes:</strong> ' . e($programmes) . '</p>' : '')),
            'location' => 'Online / Europe',
            'region' => 'europe',
            'event_start' => $start,
            'event_end' => $end ?? $start,
            'event_mode' => preg_match('/online|webinar|virtual/i', $title . ' ' . $desc) ? 'online' : null,
            'deadline' => $end ?? $start,
            'apply_url' => preg_match('#^https://#', $details) ? $details : $url,
            'source_url' => $url,
        ];
    }
}
