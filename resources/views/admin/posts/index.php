<?php use App\Core\Auth; $f = $filters; ?>
<div class="tabs">
  <a href="<?= e(admin_url('posts')) ?>" class="<?= $f['type'] === '' ? 'is-active' : '' ?>">All</a>
  <a href="<?= e(admin_url('posts?type=blog')) ?>" class="<?= $f['type'] === 'blog' ? 'is-active' : '' ?>">Blog</a>
  <a href="<?= e(admin_url('posts?type=news')) ?>" class="<?= $f['type'] === 'news' ? 'is-active' : '' ?>">News</a>
</div>
<form class="toolbar" method="get">
  <?php if ($f['type']): ?><input type="hidden" name="type" value="<?= e($f['type']) ?>"><?php endif; ?>
  <input class="in grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search titles">
  <select class="in" name="status"><option value="">Any status</option><?php foreach ($statuses as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
  <a class="btn btn--primary" href="<?= e(admin_url('posts/new?type=blog')) ?>">+ Blog post</a>
  <a class="btn" href="<?= e(admin_url('posts/new?type=news')) ?>">+ News</a>
</form>
<form method="post" action="<?= e(admin_url('posts/bulk')) ?>" data-bulk>
  <?= csrf_field() ?>
  <div class="toolbar"><select class="in" name="action" required><option value="">Bulk action…</option><?php if (Auth::can('content.publish')): ?><option value="published">Publish</option><?php endif; ?><option value="draft">Draft</option><option value="archived">Archive</option><?php if (Auth::can('content.delete')): ?><option value="delete">Delete</option><?php endif; ?></select><button class="btn" type="submit">Apply</button></div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th><input type="checkbox" data-check-all></th><th>Title</th><th>Type</th><th>Category</th><th>Status</th><th>Publish date</th><th>Views</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($posts as $p): ?><tr>
        <td><input type="checkbox" name="ids[]" value="<?= (int) $p['id'] ?>"></td>
        <td><a class="t" href="<?= e(admin_url('posts/' . $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a><?= $p['is_featured'] ? ' <span class="tag">★</span>' : '' ?><?= $p['is_demo'] ? ' <span class="tag">sample</span>' : '' ?></td>
        <td><?= e(ucfirst($p['type'])) ?></td><td class="sub"><?= e($p['cat'] ?? '—') ?></td><td><?= a_status($p['status']) ?></td>
        <td class="sub nowrap"><?= $p['publish_at'] ? e(format_date($p['publish_at'], 'j M Y H:i')) : '—' ?></td><td><?= (int) $p['views'] ?></td>
        <td class="nowrap"><a class="btn btn--sm" href="<?= e(admin_url('posts/' . $p['id'] . '/edit')) ?>">Edit</a> <?php if ($p['status'] === 'published'): ?><a class="btn btn--sm" target="_blank" rel="noopener" href="<?= e(url(($p['type'] === 'blog' ? 'blog/' : 'news/') . $p['slug'])) ?>"><?= icon('external') ?></a><?php endif; ?></td>
      </tr><?php endforeach; ?>
      <?php if (!$posts): ?><tr><td colspan="8" class="muted">No posts yet. Articles about careers, CVs and fellowships help your site rank.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</form>
<?= a_pager($pg) ?>
