<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\LocationParser;

/**
 * ReliefWeb Jobs API v2 (UN OCHA): the largest open feed of NGO, UN and INGO jobs, strong in Asia and Africa.
 * Needs a free approved appname: set it once in Settings → Job sources (reliefweb_appname); a source's own
 * config "appname" overrides it.
 * config: { "countries": ["Bangladesh", "Nepal"], "limit": 100 }  (no countries = worldwide)
 */
final class ReliefWebAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        return ['api.reliefweb.int', 'reliefweb.int'];
    }

    public function isCompleteListing(): bool
    {
        return false;
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $cfg = $source['cfg'];
        $app = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) (($cfg['appname'] ?? '') ?: setting('reliefweb_appname', '')));
        if ($app === '') {
            $log('warning', 'ReliefWeb appname not set yet (Settings → Job sources). Skipped.');
            return;
        }
        $body = [
            'limit' => min($limit, (int) ($cfg['limit'] ?? 100), 200),
            'profile' => 'full',
            'sort' => ['date.created:desc'],
        ];
        if (!empty($cfg['countries'])) {
            $body['filter'] = ['field' => 'country.name', 'value' => array_values((array) $cfg['countries']), 'operator' => 'OR'];
        }
        $res = $http->postJson('https://api.reliefweb.int/v2/jobs?appname=' . rawurlencode($app), $body);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('ReliefWeb API returned HTTP ' . $res['status'] . ': ' . mb_substr($res['body'], 0, 200));
        }
        $data = json_decode($res['body'], true);
        foreach ((array) ($data['data'] ?? []) as $row) {
            $f = (array) ($row['fields'] ?? []);
            $url = (string) ($f['url_alias'] ?? $f['url'] ?? '');
            if ($url === '') {
                continue;
            }
            yield ['url' => $url, 'external_id' => 'rw-' . ($row['id'] ?? ''), 'posting' => $this->map($f)];
        }
    }

    public function map(array $f): array
    {
        $country = $f['country'][0]['name'] ?? null;
        $city = $f['city'][0]['name'] ?? null;
        $loc = LocationParser::parse(trim(($city ? $city . ', ' : '') . ($country ?? '')), null);
        $type = strtolower((string) ($f['type'][0]['name'] ?? ''));
        $posting = [
            '@type' => 'JobPosting',
            'title' => (string) ($f['title'] ?? ''),
            'description' => (string) ($f['body-html'] ?? $f['body'] ?? '') . (!empty($f['how_to_apply-html']) ? '<h3>How to apply</h3>' . $f['how_to_apply-html'] : ''),
            'datePosted' => $f['date']['created'] ?? null,
            'validThrough' => $f['date']['closing'] ?? null,
            'hiringOrganization' => ['@type' => 'Organization', 'name' => $f['source'][0]['name'] ?? null, 'sameAs' => $f['source'][0]['homepage'] ?? null],
            'url' => $f['url_alias'] ?? null,
            'employmentType' => str_contains($type, 'intern') ? 'INTERN' : (str_contains($type, 'consult') ? 'CONTRACTOR' : (str_contains($type, 'volunt') ? 'VOLUNTEER' : null)),
            'experienceRequirements' => $f['experience'][0]['name'] ?? null,
        ];
        return array_filter($posting, static fn ($v) => $v !== null && $v !== '') + $loc;
    }
}
