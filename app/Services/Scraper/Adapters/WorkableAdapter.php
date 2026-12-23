<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * Workable job boards (apply.workable.com/<account>), read through Workable's public job widget API, the feed
 * employers embed on their own careers pages. Used by Trócaire, CIFF, Evidence Action and others.
 * config: { "account": "trocaire", "org_name": "Trócaire", "org_website": "https://www.trocaire.org" }
 */
final class WorkableAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        return ['apply.workable.com'];
    }

    public function isCompleteListing(): bool
    {
        return true;
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $account = preg_replace('/[^a-z0-9_-]/i', '', (string) ($source['cfg']['account'] ?? ''));
        if ($account === '') {
            throw new \RuntimeException('Workable account name missing in source config');
        }
        $res = $http->get('https://apply.workable.com/api/v1/widget/accounts/' . $account . '?details=true', ['Accept: application/json']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('Workable API returned HTTP ' . $res['status']);
        }
        $data = json_decode($res['body'], true);
        if (!is_array($data) || !isset($data['jobs']) || !is_array($data['jobs'])) {
            throw new \RuntimeException('Unexpected Workable response');
        }
        // "Join our talent pool" and similar standing adverts are not vacancies.
        $jobs = array_values(array_filter($data['jobs'], static fn ($j) => !preg_match('/talent\s*(pool|community)/i', ($j['title'] ?? '') . ' ' . ($j['department'] ?? ''))));
        $log('info', 'Workable returned ' . count($jobs) . ' jobs');
        foreach (array_slice($jobs, 0, $limit) as $j) {
            yield ['url' => (string) ($j['url'] ?? $j['shortlink'] ?? ''), 'external_id' => 'workable-' . ($j['shortcode'] ?? ''), 'posting' => $this->map($j, $source)];
        }
    }

    public function map(array $j, array $source): array
    {
        $cfg = $source['cfg'];
        $places = [];
        $cc = null;
        foreach ((array) ($j['locations'] ?? []) as $l) {
            if (!empty($l['hidden'])) {
                continue;
            }
            $places[] = implode(', ', array_filter([$l['city'] ?? null, $l['region'] ?? null, $l['country'] ?? null]));
            $cc ??= !empty($l['countryCode']) ? strtoupper((string) $l['countryCode']) : null;
        }
        if (!$places) {
            $places[] = implode(', ', array_filter([$j['city'] ?? null, $j['state'] ?? null, $j['country'] ?? null]));
        }
        $locText = implode('; ', array_values(array_unique(array_filter($places))));
        $loc = LocationParser::parse($locText, $cc ?? ($cfg['default_country'] ?? null));
        $remote = !empty($j['telecommuting']);
        if ($remote) {
            $loc['jobLocationType'] = 'TELECOMMUTE';
            if (empty($loc['applicantLocationRequirements']) && $cc) {
                $loc['applicantLocationRequirements'] = [['@type' => 'Country', 'name' => $cc]];
            }
        }
        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => trim((string) ($j['title'] ?? '')),
            'description' => (string) ($j['description'] ?? ''),
            'datePosted' => $j['published_on'] ?? ($j['created_at'] ?? null),
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $cfg['org_name'] ?? $source['organisation'] ?? null, 'sameAs' => $cfg['org_website'] ?? null]),
            'url' => $j['url'] ?? ($j['shortlink'] ?? null),
            'employmentType' => !empty($j['employment_type']) ? \App\Services\Scraper\Normalizer::statedEmploymentType('Employment type: ' . $j['employment_type']) : null,
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'Workable', 'value' => (string) ($j['shortcode'] ?? '')],
            'directApply' => false,
            '_apply_url' => $j['application_url'] ?? null,
            '_location_text' => $locText,
            '_work_mode' => $remote ? 'remote' : null,
        ];
        return array_filter($posting, static fn ($v) => $v !== null && $v !== '') + $loc;
    }
}
