<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * Ashby public Job Posting API (official, unauthenticated): https://developers.ashbyhq.com/docs/public-job-posting-api
 * config: { "board": "idinsight", "org_name": "IDinsight", "default_country": "IN" (optional) }
 */
final class AshbyAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        return ['api.ashbyhq.com', 'jobs.ashbyhq.com'];
    }

    public function isCompleteListing(): bool
    {
        return true;
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $board = preg_replace('/[^a-z0-9_.-]/i', '', (string) ($source['cfg']['board'] ?? ''));
        if ($board === '') {
            throw new \RuntimeException('Ashby job board name missing in source config');
        }
        $res = $http->get('https://api.ashbyhq.com/posting-api/job-board/' . $board . '?includeCompensation=true', ['Accept: application/json']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('Ashby API returned HTTP ' . $res['status']);
        }
        $data = json_decode($res['body'], true);
        if (!is_array($data) || !isset($data['jobs']) || !is_array($data['jobs'])) {
            throw new \RuntimeException('Unexpected Ashby response');
        }
        $jobs = array_values(array_filter($data['jobs'], static fn ($j) => ($j['isListed'] ?? true) !== false));
        $log('info', 'Ashby returned ' . count($jobs) . ' listed jobs');
        foreach (array_slice($jobs, 0, $limit) as $j) {
            yield ['url' => (string) ($j['jobUrl'] ?? ''), 'external_id' => 'ashby-' . ($j['id'] ?? ''), 'posting' => $this->map($j, $source)];
        }
    }

    public function map(array $j, array $source): array
    {
        $cfg = $source['cfg'];
        $places = [];
        $addr = $j['address']['postalAddress'] ?? null;
        $places[] = is_array($addr) && !empty($addr['addressCountry'])
            ? implode(', ', array_filter([$addr['addressLocality'] ?? null, $addr['addressRegion'] ?? null, $addr['addressCountry'] ?? null]))
            : (string) ($j['location'] ?? '');
        foreach ((array) ($j['secondaryLocations'] ?? []) as $s) {
            $a = $s['address']['postalAddress'] ?? null;
            $places[] = is_array($a) && !empty($a['addressCountry'])
                ? implode(', ', array_filter([$a['addressLocality'] ?? null, $a['addressRegion'] ?? null, $a['addressCountry'] ?? null]))
                : (string) ($s['location'] ?? '');
        }
        $locText = implode('; ', array_filter(array_unique($places)));
        $loc = LocationParser::parse($locText, $cfg['default_country'] ?? null);
        $mode = strtolower((string) ($j['workplaceType'] ?? ''));
        $work = match (true) {
            str_contains($mode, 'remote') => 'remote',
            str_contains($mode, 'hybrid') => 'hybrid',
            str_contains($mode, 'site') => 'onsite',
            default => null,
        };
        if ($work === 'remote') {
            $loc['jobLocationType'] = 'TELECOMMUTE';
        }
        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => (string) ($j['title'] ?? ''),
            'description' => (string) ($j['descriptionHtml'] ?? ''),
            'datePosted' => !empty($j['publishedAt']) ? gmdate('c', (int) strtotime((string) $j['publishedAt'])) : null,
            'hiringOrganization' => ['@type' => 'Organization', 'name' => $cfg['org_name'] ?? $source['organisation'] ?? null, 'sameAs' => $cfg['org_website'] ?? null],
            'url' => $j['jobUrl'] ?? null,
            'employmentType' => match (strtolower((string) ($j['employmentType'] ?? ''))) {
                'fulltime' => 'FULL_TIME', 'parttime' => 'PART_TIME', 'intern' => 'INTERN', 'contract' => 'CONTRACTOR', 'temporary' => 'TEMPORARY', default => null,
            },
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'Ashby', 'value' => (string) ($j['id'] ?? '')],
            '_apply_url' => $j['applyUrl'] ?? null,
            '_location_text' => $locText,
            '_work_mode' => $work,
        ];
        // Pay only when the employer chose to show it.
        if (!empty($j['shouldDisplayCompensationOnJobPostings'])) {
            foreach ((array) ($j['compensation']['summaryComponents'] ?? []) as $c) {
                if (strtolower((string) ($c['compensationType'] ?? '')) === 'salary' && !empty($c['currencyCode']) && (isset($c['minValue']) || isset($c['maxValue']))) {
                    $int = strtolower((string) ($c['interval'] ?? ''));
                    $posting['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => $c['currencyCode'], 'value' => [
                        '@type' => 'QuantitativeValue', 'minValue' => $c['minValue'] ?? null, 'maxValue' => $c['maxValue'] ?? null,
                        'unitText' => str_contains($int, 'month') ? 'MONTH' : (str_contains($int, 'hour') ? 'HOUR' : (str_contains($int, 'week') ? 'WEEK' : (str_contains($int, 'day') ? 'DAY' : 'YEAR'))),
                    ]];
                    break;
                }
            }
        }
        return array_filter($posting, static fn ($v) => $v !== null && $v !== '') + $loc;
    }
}
