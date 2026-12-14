<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;

/**
 * Each adapter turns one source's native format into schema.org JobPosting arrays.
 * Adapters are isolated: a layout change in one source cannot break another.
 */
interface AdapterInterface
{
    /**
     * @param array    $source  sources row (config decoded into $source['cfg'])
     * @param callable $log     fn(string $level, string $message, array $context = [])
     * @return \Generator<array{url:string, external_id:?string, posting:array}>
     */
    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator;

    /** Hosts this adapter needs to reach (merged into the SSRF allowlist). */
    public function hosts(array $source): array;

    /** True if one fetch returns the source's complete current listing (enables "no longer listed" closure). */
    public function isCompleteListing(): bool;
}
