<?php /** @var App\Core\Paginator $pg */ if ($pg->pages > 1): ?>
<nav class="pagination" aria-label="Pagination">
  <?php if ($pg->page > 1): ?><a href="<?= e($pg->url($pg->page - 1)) ?>" rel="prev" aria-label="Previous page">‹</a><?php endif; ?>
  <?php foreach ($pg->window() as $p): ?>
    <?php if ($p === '…'): ?><span class="gap">…</span>
    <?php elseif ($p === $pg->page): ?><span class="is-current" aria-current="page"><?= $p ?></span>
    <?php else: ?><a href="<?= e($pg->url((int) $p)) ?>"><?= $p ?></a><?php endif; ?>
  <?php endforeach; ?>
  <?php if ($pg->page < $pg->pages): ?><a href="<?= e($pg->url($pg->page + 1)) ?>" rel="next" aria-label="Next page">›</a><?php endif; ?>
</nav>
<?php endif; ?>
