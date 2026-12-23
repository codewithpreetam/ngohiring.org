<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * Recruitee careers sites (<company>.recruitee.com, or the employer's own domain such as jobs.crisisgroup.org), read
 * through the public offers API every Recruitee careers site publishes at /api/offers/.
 * config: { "careers_host": "jobs.crisisgroup.org", "org_name": "International Crisis Group", "org_website": "https://www.crisisgroup.org" }
 */
final class RecruiteeAdapter implements AdapterInterface
{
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
        $h = strtolower(trim((string) ($cfg['careers_host'] ?? '')));
        if ($h === '' && !empty($cfg['company'])) {
            $h = preg_replace('/[^a-z0-9-]/', '', strtolower((string) $cfg['company'])) . '.recruitee.com';
        }
        return preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $h) ? $h : '';
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $host = self::host($source['cfg']);
        if ($host === '') {
            throw new \RuntimeException('Recruitee source needs "careers_host" (e.g. jobs.example.org) or "company" in its config');
        }
        $res = $http->get('https://' . $host . '/api/offers/', ['Accept: application/json']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('Recruitee API returned HTTP ' . $res['status']);
        }
        $data = json_decode($res['body'], true);
        if (!is_array($data) || !isset($data['offers']) || !is_array($data['offers'])) {
            throw new \RuntimeException('Unexpected Recruitee response');
        }
        $offers = array_values(array_filter($data['offers'], static fn ($o) => ($o['status'] ?? 'published') === 'published'));
        $log('info', 'Recruitee returned ' . count($offers) . ' jobs');
        foreach (array_slice($offers, 0, $limit) as $o) {
            yield ['url' => (string) ($o['careers_url'] ?? ''), 'external_id' => 'recruitee-' . ($o['id'] ?? ''), 'posting' => $this->map($o, $source)];
        }
    }

    public function map(array $o, array $source): array
    {
        $cfg = $source['cfg'];
        $places = [];
        $cc = null;
        foreach ((array) ($o['locations'] ?? []) as $l) {
            $places[] = implode(', ', array_filter([$l['city'] ?? null, $l['state'] ?? null, $l['country'] ?? null]));
            $cc ??= !empty($l['country_code']) ? strtoupper((string) $l['country_code']) : null;
        }
        if (!$places) {
            $places[] = implode(', ', array_filter([$o['city'] ?? null, $o['state_name'] ?? null, $o['country'] ?? null]));
        }
        $cc ??= !empty($o['country_code']) ? strtoupper((string) $o['country_code']) : null;
        $locText = implode('; ', array_values(array_unique(array_filter($places))));
        $loc = LocationParser::parse($locText, $cc ?? ($cfg['default_country'] ?? null));
        $remote = !empty($o['remote']);
        if ($remote) {
            $loc['jobLocationType'] = 'TELECOMMUTE';
            if (empty($loc['applicantLocationRequirements']) && $cc) {
                $loc['applicantLocationRequirements'] = [['@type' => 'Country', 'name' => $cc]];
            }
        }
        $et = strtolower((string) ($o['employment_type_code'] ?? ''));
        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => trim((string) ($o['title'] ?? '')),
            'description' => trim((string) ($o['description'] ?? '') . "\n" . (string) ($o['requirements'] ?? '')),
            'datePosted' => !empty($o['published_at']) ? gmdate('c', (int) strtotime((string) $o['published_at'])) : null,
            'validThrough' => !empty($o['close_at']) ? gmdate('c', (int) strtotime((string) $o['close_at'])) : null,
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $cfg['org_name'] ?? ($o['company_name'] ?? $source['organisation'] ?? null), 'sameAs' => $cfg['org_website'] ?? null]),
            'url' => $o['careers_url'] ?? null,
            'employmentType' => match (true) {
                str_contains($et, 'intern') => 'INTERN',
                str_contains($et, 'freelance') || str_contains($et, 'contract') => 'CONTRACTOR',
                str_contains($et, 'temporary') || str_contains($et, 'fixed') => 'TEMPORARY',
                str_contains($et, 'parttime') || str_contains($et, 'part_time') => 'PART_TIME',
                str_contains($et, 'fulltime') || str_contains($et, 'full_time') => 'FULL_TIME',
                default => null,
            },
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'Recruitee', 'value' => (string) ($o['id'] ?? '')],
            'directApply' => false,
            '_apply_url' => $o['careers_apply_url'] ?? null,
            '_location_text' => $locText,
            '_work_mode' => $remote ? 'remote' : (!empty($o['hybrid']) ? 'hybrid' : (!empty($o['on_site']) ? 'onsite' : null)),
        ];
        return array_filter($posting, static fn ($v) => $v !== null && $v !== '') + $loc;
    }
}
