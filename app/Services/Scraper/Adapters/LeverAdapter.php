<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * Lever public Postings API (official, unauthenticated).
 * config: { "site": "companyname", "org_name": "Company", "region": "global|eu", "default_country": "IN" }
 */
final class LeverAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        return ['api.lever.co', 'api.eu.lever.co', 'jobs.lever.co', 'jobs.eu.lever.co'];
    }

    public function isCompleteListing(): bool
    {
        return true;
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $site = preg_replace('/[^a-z0-9_-]/i', '', (string) ($source['cfg']['site'] ?? ''));
        if ($site === '') {
            throw new \RuntimeException('Lever site name missing in source config');
        }
        $host = ($source['cfg']['region'] ?? '') === 'eu' ? 'api.eu.lever.co' : 'api.lever.co';
        $res = $http->get("https://{$host}/v0/postings/{$site}?mode=json", ['Accept: application/json']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('Lever API returned HTTP ' . $res['status']);
        }
        $data = json_decode($res['body'], true);
        if (!is_array($data) || !array_is_list($data)) {
            throw new \RuntimeException('Unexpected Lever response');
        }
        $log('info', 'Lever returned ' . count($data) . ' postings');
        foreach (array_slice($data, 0, $limit) as $p) {
            yield ['url' => (string) ($p['hostedUrl'] ?? ''), 'external_id' => 'lever-' . ($p['id'] ?? ''), 'posting' => $this->map($p, $source)];
        }
    }

    public function map(array $p, array $source): array
    {
        $cfg = $source['cfg'];
        $desc = (string) ($p['description'] ?? '');
        foreach ((array) ($p['lists'] ?? []) as $list) {
            $desc .= '<h3>' . e($list['text'] ?? '') . '</h3><ul>' . ($list['content'] ?? '') . '</ul>';
        }
        $desc .= (string) ($p['additional'] ?? '');
        $cat = (array) ($p['categories'] ?? []);
        $locText = (string) ($cat['location'] ?? '');
        $loc = LocationParser::parse($locText, $p['country'] ?? ($cfg['default_country'] ?? null));
        if (($p['workplaceType'] ?? '') === 'remote') {
            $loc['jobLocationType'] = 'TELECOMMUTE';
            if (empty($loc['applicantLocationRequirements']) && !empty($p['country'])) {
                $loc['applicantLocationRequirements'] = [['@type' => 'Country', 'name' => $p['country']]];
            }
        }
        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => (string) ($p['text'] ?? ''),
            'description' => $desc,
            'datePosted' => isset($p['createdAt']) ? gmdate('c', (int) ($p['createdAt'] / 1000)) : null,
            'hiringOrganization' => ['@type' => 'Organization', 'name' => $cfg['org_name'] ?? $source['organisation'] ?? null],
            'url' => $p['hostedUrl'] ?? null,
            'employmentType' => self::commitment((string) ($cat['commitment'] ?? '')),
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'Lever', 'value' => (string) ($p['id'] ?? '')],
            '_apply_url' => $p['applyUrl'] ?? null,
            '_location_text' => $locText,
            '_work_mode' => in_array($p['workplaceType'] ?? '', ['remote', 'hybrid', 'onsite'], true) ? $p['workplaceType'] : null,
        ];
        if (!empty($p['salaryRange']['currency'])) {
            $i = strtolower((string) ($p['salaryRange']['interval'] ?? ''));
            $posting['baseSalary'] = [
                '@type' => 'MonetaryAmount', 'currency' => $p['salaryRange']['currency'],
                'value' => ['@type' => 'QuantitativeValue', 'minValue' => $p['salaryRange']['min'] ?? null, 'maxValue' => $p['salaryRange']['max'] ?? null,
                    'unitText' => match (true) {
                        str_contains($i, 'month') => 'MONTH', str_contains($i, 'week') => 'WEEK', str_contains($i, 'day') => 'DAY',
                        str_contains($i, 'hour') => 'HOUR', default => 'YEAR',
                    }],
            ];
        }
        return array_filter($posting, static fn ($v) => $v !== null && $v !== '') + $loc;
    }

    private static function commitment(string $c): ?string
    {
        $c = strtolower($c);
        return match (true) {
            str_contains($c, 'intern') => 'INTERN',
            str_contains($c, 'part') => 'PART_TIME',
            str_contains($c, 'contract') || str_contains($c, 'consult') => 'CONTRACTOR',
            str_contains($c, 'temp') => 'TEMPORARY',
            str_contains($c, 'volunt') => 'VOLUNTEER',
            str_contains($c, 'full') || str_contains($c, 'permanent') => 'FULL_TIME',
            default => null,
        };
    }
}
