<?php
declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Core\Http;
use App\Services\Tenders;

/** World Bank procurement notices: expressions of interest, invitations for bids, prequalification. */
final class WorldBankAdapter implements AdapterInterface
{
    public function hosts(array $cfg): array
    {
        return ['search.worldbank.org'];
    }

    public function fetch(array $cfg, Http $http, callable $log, int $max): iterable
    {
        foreach (array_keys(Tenders::NOTICE_TYPES) as $type) {
            $url = Tenders::API . '?' . http_build_query(['format' => 'json', 'rows' => min(500, $max), 'srt' => 'noticedate', 'order' => 'desc',
                'notice_type_exact' => $type, 'notice_status' => 'Published', 'fl' => Tenders::FIELDS]);
            $res = $http->get($url, ['Accept: application/json']);
            if ($res['status'] !== 200) {
                $log('warning', 'HTTP ' . $res['status'] . ' for ' . $type);
                continue;
            }
            foreach ((array) (json_decode((string) $res['body'], true)['procnotices'] ?? []) as $n) {
                if ($row = Tenders::map((array) $n)) {
                    yield $row;
                }
            }
        }
    }
}
