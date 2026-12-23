<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * BambooHR careers pages (<company>.bamboohr.com/careers), read through the public JSON the careers page loads.
 * Used by ActionAid International, 350.org and many smaller NGOs.
 * config: { "company": "actionaidinternational", "org_name": "ActionAid International", "org_website": "https://actionaid.org" }
 */
final class BambooHrAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        $c = self::company($source['cfg'] ?? []);
        return $c !== '' ? [$c . '.bamboohr.com'] : [];
    }

    public function isCompleteListing(): bool
    {
        return true;
    }

    private static function company(array $cfg): string
    {
        return strtolower(preg_replace('/[^a-z0-9-]/i', '', (string) ($cfg['company'] ?? '')) ?? '');
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $c = self::company($source['cfg']);
        if ($c === '') {
            throw new \RuntimeException('BambooHR company name missing in source config');
        }
        $base = 'https://' . $c . '.bamboohr.com/careers';
        $res = $http->get($base . '/list', ['Accept: application/json']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('BambooHR careers list returned HTTP ' . $res['status']);
        }
        $data = json_decode($res['body'], true);
        if (!is_array($data) || !isset($data['result']) || !is_array($data['result'])) {
            throw new \RuntimeException('Unexpected BambooHR response');
        }
        $log('info', 'BambooHR returned ' . count($data['result']) . ' jobs');
        foreach (array_slice($data['result'], 0, $limit) as $row) {
            $id = preg_replace('/\D/', '', (string) ($row['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            $res = $http->get($base . '/' . $id . '/detail', ['Accept: application/json']);
            if (in_array($res['status'], [429, 503], true)) {
                $log('warning', 'Site is rate-limiting (HTTP ' . $res['status'] . '); stopping this source until the next run');
                return;
            }
            $j = $res['status'] === 200 ? (json_decode($res['body'], true)['result']['jobOpening'] ?? null) : null;
            if (!is_array($j)) {
                $log('info', 'Job details returned HTTP ' . $res['status'], ['id' => $id]);
                continue;
            }
            $url = $base . '/' . $id;
            yield ['url' => $url, 'external_id' => 'bamboohr-' . $c . '-' . $id, 'posting' => $this->map($j + $row, $source, $url)];
        }
    }

    public function map(array $j, array $source, string $url): array
    {
        $cfg = $source['cfg'];
        $l = (array) ($j['location'] ?? []);
        $a = (array) ($j['atsLocation'] ?? []);
        $country = $l['addressCountry'] ?? ($a['country'] ?? null);
        $locText = implode(', ', array_values(array_unique(array_filter([$l['city'] ?? ($a['city'] ?? null), $l['state'] ?? ($a['state'] ?? null), $country]))));
        $loc = LocationParser::parse($locText, $cfg['default_country'] ?? null);
        // BambooHR location type: 0 on-site, 1 remote, 2 hybrid.
        $lt = (string) ($j['locationType'] ?? '');
        $remote = !empty($j['isRemote']) || $lt === '1';
        if ($remote) {
            $loc['jobLocationType'] = 'TELECOMMUTE';
        }
        $type = trim((string) ($j['employmentStatusLabel'] ?? '') . ' ' . (string) ($j['employmentType'] ?? ''));
        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => trim((string) ($j['jobOpeningName'] ?? '')),
            'description' => (string) ($j['description'] ?? ''),
            'datePosted' => $j['datePosted'] ?? null,
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $cfg['org_name'] ?? $source['organisation'] ?? null, 'sameAs' => $cfg['org_website'] ?? null]),
            'url' => $j['jobOpeningShareUrl'] ?? $url,
            'employmentType' => $type !== '' ? \App\Services\Scraper\Normalizer::statedEmploymentType('Employment type: ' . $type) : null,
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'BambooHR', 'value' => (string) ($j['id'] ?? '')],
            'directApply' => false,
            '_location_text' => $locText,
            '_work_mode' => $remote ? 'remote' : ($lt === '2' ? 'hybrid' : ($lt === '0' ? 'onsite' : null)),
        ];
        return array_filter($posting, static fn ($v) => $v !== null && $v !== '') + $loc;
    }
}
