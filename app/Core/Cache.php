<?php
declare(strict_types=1);

namespace App\Core;

/** Clears cached settings and generated cache files after admin changes. */
final class Cache
{
    public static function flush(): void
    {
        Settings::flush();
        PageCache::flush();
        foreach (glob(BASE_PATH . '/storage/cache/*.php') ?: [] as $f) {
            @unlink($f);
        }
    }
}
