<div class="toolbar"><p class="muted grow" style="margin:0">About, privacy, terms, disclaimer and other information pages.</p><a class="btn btn--primary" href="<?= e(admin_url('pages/new/edit')) ?>">+ New page</a></div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Title</th><th>URL</th><th>Footer</th><th>Updated</th><th></th></tr></thead>
  <tbody><?php foreach ($pages as $p): ?><tr>
    <td><a class="t" href="<?= e(admin_url('pages/' . $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a></td>
    <td><a href="<?= e(url($p['slug'])) ?>" target="_blank" rel="noopener">/<?= e($p['slug']) ?></a></td>
    <td><?= $p['show_in_footer'] ? 'Yes' : '—' ?></td><td class="sub"><?= e(time_ago($p['updated_at'])) ?></td>
    <td><a class="btn btn--sm" href="<?= e(admin_url('pages/' . $p['id'] . '/edit')) ?>">Edit</a></td>
  </tr><?php endforeach; ?></tbody>
</table></div>
