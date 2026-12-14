<?php
declare(strict_types=1);

namespace App\Core;

final class Paginator
{
    public int $page;
    public int $pages;
    public int $offset;

    public function __construct(public int $total, public int $perPage = 20, ?int $page = null)
    {
        $this->pages = max(1, (int) ceil($total / max(1, $perPage)));
        $p = $page ?? (int) ($_GET['page'] ?? 1);
        $this->page = min(max(1, $p), $this->pages);
        $this->offset = ($this->page - 1) * $perPage;
    }

    public function url(int $page): string
    {
        $q = $_GET;
        unset($q['page']);
        if ($page > 1) {
            $q['page'] = $page;
        }
        $path = Request::path();
        return url(ltrim($path, '/'), $q);
    }

    /** @return array<int|string> page numbers with '…' gaps */
    public function window(): array
    {
        $out = [];
        for ($i = 1; $i <= $this->pages; $i++) {
            if ($i === 1 || $i === $this->pages || abs($i - $this->page) <= 2) {
                $out[] = $i;
            } elseif (end($out) !== '…') {
                $out[] = '…';
            }
        }
        return $out;
    }
}
