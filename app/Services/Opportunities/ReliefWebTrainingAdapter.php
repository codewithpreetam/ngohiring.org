<?php
declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Core\Http;
use App\Data\Geo;

/**
 * ReliefWeb trainings & events (UN OCHA API v2): humanitarian and development workshops,
 * courses, conferences and webinars. Uses the same free appname as the ReliefWeb jobs feed
 * (Settings → Job sources); skipped until it is set.
 */
final class ReliefWebTrainingAdapter implements AdapterInterface
{
    public function hosts(array $cfg): array
    {
        return ['api.reliefweb.int'];
    }

    public function fetch(array $cfg, Http $http, callable $log, int $max): iterable
    {
        $app = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) (($cfg['appname'] ?? '') ?: setting('reliefweb_appname', '')));
        if ($app === '') {
            $log('warning', 'ReliefWeb appname not set yet (Settings → Job sources). Skipped.');
            return;
        }
        $body = ['limit' => min(200, $max), 'profile' => 'full', 'sort' => ['date.created:desc'],
            'filter' => ['field' => 'status', 'value' => ['published', 'to-review']]];
        $res = $http->postJson('https://api.reliefweb.int/v2/training?appname=' . rawurlencode($app), $body, ['Accept: application/json']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('ReliefWeb API returned HTTP ' . $res['status'] . ': ' . mb_substr((string) $res['body'], 0, 200));
        }
        foreach ((array) (json_decode((string) $res['body'], true)['data'] ?? []) as $item) {
            if ($row = self::map((array) ($item['fields'] ?? []), (string) ($item['id'] ?? ''))) {
                yield $row;
            }
        }
    }

    public static function map(array $f, string $id): ?array
    {
        $title = trim((string) ($f['title'] ?? ''));
        $url = (string) ($f['url_alias'] ?? $f['url'] ?? '');
        if ($title === '' || $id === '' || $url === '') {
            return null;
        }
        $d = (array) ($f['date'] ?? []);
        $start = !empty($d['start']) ? Importer::dateFrom((string) $d['start'], '00:00:00') : null;
        $end = !empty($d['end']) ? Importer::dateFrom((string) $d['end']) : $start;
        $reg = !empty($d['registration']) ? Importer::dateFrom((string) $d['registration']) : null;
        $countries = array_values(array_filter(array_map(static fn ($c) => (string) ($c['name'] ?? ''), (array) ($f['country'] ?? []))));
        $formats = array_map(static fn ($x) => strtolower((string) ($x['name'] ?? '')), (array) ($f['format'] ?? []));
        $online = in_array('online', $formats, true);
        $onsite = (bool) array_diff($formats, ['online']);
        $kinds = implode(', ', array_map(static fn ($x) => (string) ($x['name'] ?? ''), (array) ($f['type'] ?? [])));
        $org = (string) ($f['source'][0]['name'] ?? '');
        $cc = $countries ? Geo::countryCode(\App\Services\Tenders::countryName($countries[0])) : null;
        $desc = (string) ($f['body-html'] ?? $f['body'] ?? '');
        $how = (string) ($f['how_to_register-html'] ?? $f['how_to_register'] ?? '');
        $link = (string) ($f['event_url'] ?? '');
        return [
            'type' => 'event',
            'external_id' => 'rwt-' . preg_replace('/\D/', '', $id),
            'title' => $title,
            'provider' => $org ?: null,
            'overview' => Text::summary(($kinds !== '' ? $kinds . '. ' : '') . strip_tags($desc), 300),
            'description' => Text::html($desc . ($how !== '' ? '<h3>How to register</h3>' . $how : '')),
            'location' => $online && !$countries ? 'Online' : (implode(', ', array_slice($countries, 0, 3)) ?: null),
            'country_code' => $cc,
            'event_start' => $start,
            'event_end' => $end,
            'event_mode' => $online && $onsite ? 'hybrid' : ($online ? 'online' : ($onsite ? 'in-person' : null)),
            'deadline' => $reg ?? $end ?? $start,
            'apply_url' => preg_match('#^https?://#', $link) ? $link : $url,
            'source_url' => $url,
            'notice_type' => $kinds !== '' ? mb_substr($kinds, 0, 60) : null,
        ];
    }
}
