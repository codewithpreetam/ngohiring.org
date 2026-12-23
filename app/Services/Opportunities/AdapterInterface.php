<?php
declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Core\Http;

/** An opportunity source: yields rows for Importer::save (type, external_id, title, …). */
interface AdapterInterface
{
    /** Hosts the adapter may contact. */
    public function hosts(array $cfg): array;

    /**
     * @param callable(string,string):void $log
     * @return iterable<array>
     */
    public function fetch(array $cfg, Http $http, callable $log, int $max): iterable;
}
