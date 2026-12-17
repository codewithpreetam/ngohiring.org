<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * Greenhouse public Job Board API (official, unauthenticated).
 * config: { "board": "givedirectly", "org_name": "GiveDirectly", "org_website": "https://…", "default_country": "IN" (optional) }
 */
final class GreenhouseAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        return ['boards-api.greenhouse.io', 'job-boards.greenhouse.io', 'boards.greenhouse.io'];
    }

    public function isCompleteListing(): bool
    {
        return true;
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $board = preg_replace('/[^a-z0-9_-]/i', '', (string) ($source['cfg']['board'] ?? ''));
        if ($board === '') {
            throw new \RuntimeException('Greenhouse board token missing in source config');
        }
        $res = $http->get('https://boards-api.greenhouse.io/v1/boards/' . $board . '/jobs?content=true', ['Accept: application/json']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('Greenhouse API returned HTTP ' . $res['status']);
        }
        $data = json_decode($res['body'], true);
        if (!is_array($data) || !isset($data['jobs']) || !is_array($data['jobs'])) {
            throw new \RuntimeException('Unexpected Greenhouse response');
        }
        $log('info', 'Greenhouse returned ' . count($data['jobs']) . ' jobs');
        $n = 0;
        foreach ($data['jobs'] as $j) {
            if ($n++ >= $limit) {
                break;
            }
            yield ['url' => (string) $j['absolute_url'], 'external_id' => 'gh-' . $j['id'], 'posting' => $this->map($j, $source)];
        }
    }

    private static function hasCountry(array $loc): bool
    {
        foreach ((array) ($loc['jobLocation'] ?? []) as $p) {
            if (!empty($p['address']['addressCountry'])) {
                return true;
            }
        }
        return !empty($loc['applicantLocationRequirements']);
    }

    public function map(array $j, array $source): array
    {
        $cfg = $source['cfg'];
        $locText = trim((string) ($j['location']['name'] ?? ''));
        $offices = [];
        foreach ((array) ($j['offices'] ?? []) as $o) {
            if (!empty($o['location'])) {
                $offices[] = (string) $o['location'];
            } elseif (!empty($o['name'])) {
                $offices[] = (string) $o['name'];
            }
        }
        $parseText = $locText !== '' ? $locText : implode(', ', $offices);
        if (preg_match('/\bremote\b/i', (string) ($j['title'] ?? '')) && !preg_match('/\bremote\b/i', $parseText)) {
            $parseText .= ' (Remote)';
        }
        $loc = LocationParser::parse($parseText, $cfg['default_country'] ?? null);
        // No country in the location text ("Magarini", "LUKULA AU KONGO CENTRAL")? Use the job's office (e.g. "Kenya", "DRC").
        if ($offices && $locText !== '' && !self::hasCountry($loc)) {
            $withOffice = LocationParser::parse($parseText . ', ' . implode(', ', $offices), $cfg['default_country'] ?? null);
            if (self::hasCountry($withOffice)) {
                $loc = $withOffice;
            }
        }
        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => trim((string) ($j['title'] ?? '')),
            'description' => html_entity_decode((string) ($j['content'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'datePosted' => $j['first_published'] ?? ($j['updated_at'] ?? null),
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => $j['company_name'] ?? ($cfg['org_name'] ?? $source['organisation'] ?? null),
                'sameAs' => $cfg['org_website'] ?? null,
            ]),
            'url' => $j['absolute_url'] ?? null,
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'Greenhouse', 'value' => (string) ($j['id'] ?? '')],
            'directApply' => false,
            '_location_text' => $locText,
        ];
        // The employer's own "Employment Type" field, when the board publishes it (e.g. Permanent, Fixed-term, Intern).
        foreach ((array) ($j['metadata'] ?? []) as $m) {
            if (is_array($m) && strcasecmp(trim((string) ($m['name'] ?? '')), 'Employment Type') === 0 && is_string($m['value'] ?? null)) {
                $et = \App\Services\Scraper\Normalizer::statedEmploymentType('Employment type: ' . $m['value']);
                if ($et) {
                    $posting['employmentType'] = $et;
                }
            }
        }
        if (!empty($j['application_deadline'])) {
            $posting['validThrough'] = $j['application_deadline'];
        }
        return $posting + $loc;
    }
}
