<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * Personio careers pages (<company>.jobs.personio.com), read through the public XML job feed Personio publishes for
 * job boards at /xml. Used by FSC, the IKEA Foundation and many European NGOs.
 * config: { "company": "fsc", "org_name": "Forest Stewardship Council (FSC)", "default_country": "DE" }
 */
final class PersonioAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        $c = self::company($source['cfg'] ?? []);
        return $c !== '' ? [$c . '.jobs.personio.com', $c . '.jobs.personio.de'] : [];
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
            throw new \RuntimeException('Personio company name missing in source config');
        }
        $base = 'https://' . $c . '.jobs.personio.com';
        $res = $http->get($base . '/xml?language=en', ['Accept: application/xml']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('Personio feed returned HTTP ' . $res['status']);
        }
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($res['body'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_use_internal_errors($prev);
        if (!$xml) {
            throw new \RuntimeException('Personio feed is not valid XML');
        }
        $positions = $xml->xpath('//position') ?: [];
        $log('info', 'Personio returned ' . count($positions) . ' jobs');
        foreach (array_slice($positions, 0, $limit) as $p) {
            $id = preg_replace('/\D/', '', (string) $p->id);
            if ($id === '') {
                continue;
            }
            $url = $base . '/job/' . $id;
            yield ['url' => $url, 'external_id' => 'personio-' . $c . '-' . $id, 'posting' => $this->map($p, $source, $url)];
        }
    }

    public function map(\SimpleXMLElement $p, array $source, string $url): array
    {
        $cfg = $source['cfg'];
        $desc = '';
        foreach ($p->jobDescriptions->jobDescription ?? [] as $d) {
            $name = trim((string) $d->name);
            $value = trim((string) $d->value);
            if ($value !== '') {
                $desc .= ($name !== '' ? '<h3>' . e($name) . '</h3>' : '') . $value;
            }
        }
        $offices = [trim((string) $p->office)];
        foreach ($p->additionalOffices->office ?? [] as $o) {
            $offices[] = trim((string) $o);
        }
        $locText = implode('; ', array_values(array_unique(array_filter($offices))));
        $loc = LocationParser::parse($locText, $cfg['default_country'] ?? null);
        $low = strtolower($locText);
        $work = str_contains($low, 'remote') ? 'remote' : (str_contains($low, 'hybrid') ? 'hybrid' : null);
        $type = strtolower(trim((string) $p->employmentType . ' ' . (string) $p->schedule));
        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => trim((string) $p->name),
            'description' => $desc,
            'datePosted' => trim((string) $p->createdAt) !== '' ? gmdate('c', (int) strtotime((string) $p->createdAt)) : null,
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $cfg['org_name'] ?? $source['organisation'] ?? null, 'sameAs' => $cfg['org_website'] ?? null]),
            'url' => $url,
            'employmentType' => match (true) {
                str_contains($type, 'intern') || str_contains($type, 'trainee') => 'INTERN',
                str_contains($type, 'freelance') => 'CONTRACTOR',
                str_contains($type, 'part-time') || str_contains($type, 'part_time') => 'PART_TIME',
                str_contains($type, 'temporary') => 'TEMPORARY',
                str_contains($type, 'permanent') || str_contains($type, 'full-time') => 'FULL_TIME',
                default => null,
            },
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'Personio', 'value' => (string) $p->id],
            'directApply' => false,
            '_apply_url' => trim((string) ($p->applyUrl ?? '')) ?: null,
            '_location_text' => $locText,
            '_work_mode' => $work,
        ];
        return array_filter($posting, static fn ($v) => $v !== null && $v !== '') + $loc;
    }
}
