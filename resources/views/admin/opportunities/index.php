<?php use App\Core\Auth; $f = $filters; $types = opportunity_types(); ?>
<div class="tabs">
  <a href="<?= e(admin_url('opportunities')) ?>" class="<?= $f['type'] === '' ? 'is-active' : '' ?>">All</a>
  <?php foreach ($types as $k => $t): ?><a href="<?= e(admin_url('opportunities?type=' . $k)) ?>" class="<?= $f['type'] === $k ? 'is-active' : '' ?>"><?= e($t['label']) ?></a><?php endforeach; ?>
</div>
<form class="toolbar" method="get">
  <?php if ($f['type']): ?><input type="hidden" name="type" value="<?= e($f['type']) ?>"><?php endif; ?>
  <input class="in grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search title or provider">
  <select class="in" name="status"><option value="">Any status</option><?php foreach ($statuses as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
  <?php foreach ($types as $k => $t): ?><a class="btn <?= $k === ($f['type'] ?: 'fellowship') ? 'btn--primary' : '' ?>" href="<?= e(admin_url('opportunities/new?type=' . $k)) ?>">+ <?= e($t['single']) ?></a><?php endforeach; ?>
</form>
<form method="post" action="<?= e(admin_url('opportunities/bulk')) ?>" data-bulk>
  <?= csrf_field() ?>
  <div class="toolbar"><select class="in" name="action" required><option value="">Bulk action…</option><?php if (Auth::can('content.publish')): ?><option value="published">Publish</option><?php endif; ?><option value="draft">Draft</option><option value="closed">Close</option><option value="archived">Archive</option><?php if (Auth::can('content.delete')): ?><option value="delete">Delete</option><?php endif; ?></select><button class="btn" type="submit">Apply</button></div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th><input type="checkbox" data-check-all></th><th>Title</th><th>Type</th><th>Status</th><th>Deadline</th><th>Views</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($items as $o): ?><tr>
        <td><input type="checkbox" name="ids[]" value="<?= (int) $o['id'] ?>"></td>
        <td><a class="t" href="<?= e(admin_url('opportunities/' . $o['id'] . '/edit')) ?>"><?= e($o['title']) ?></a><div class="sub"><?= e($o['provider'] ?? '') ?><?= $o['is_featured'] ? ' · ★ featured' : '' ?><?= $o['is_demo'] ? ' · sample' : '' ?></div></td>
        <td><?= e($types[$o['type']]['single']) ?></td><td><?= a_status($o['status']) ?></td>
        <td class="sub nowrap"><?= $o['deadline'] ? e(format_date($o['deadline'], 'j M Y')) : 'Rolling' ?></td><td><?= (int) $o['views'] ?></td>
        <td class="nowrap"><a class="btn btn--sm" href="<?= e(admin_url('opportunities/' . $o['id'] . '/edit')) ?>">Edit</a> <?php if ($o['status'] === 'published'): ?><a class="btn btn--sm" target="_blank" rel="noopener" href="<?= e(url($types[$o['type']]['path'] . '/' . $o['slug'])) ?>"><?= icon('external') ?></a><?php endif; ?></td>
      </tr><?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="7" class="muted">Nothing here yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</form>
<?= a_pager($pg) ?>
