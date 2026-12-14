<div class="toolbar">
  <p class="muted grow" style="margin:0">Last cron: <strong><?= $cron ? e(format_date($cron, 'j M Y, H:i')) . ' IST' : 'never' ?></strong>. Schedule: 02:00 &amp; 14:00 UTC (07:30 &amp; 19:30 IST).</p>
  <a class="btn" href="<?= e(admin_url('logs')) ?>"><?= icon('code') ?> All logs</a>
  <form method="post" action="<?= e(admin_url('scraper/run')) ?>" data-busy="Running all enabled sources…"><?= csrf_field() ?><button class="btn btn--primary" type="submit"><?= icon('rocket') ?> Run all now</button></form>
</div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Run</th><th>Status</th><th>Sources</th><th>Found</th><th>Valid</th><th>Invalid</th><th>New</th><th>Updated</th><th>Dupes</th><th>Expired</th><th>Errors</th><th>Started</th><th>Duration</th></tr></thead>
  <tbody><?php foreach ($runs as $r): $dur = $r['finished_at'] ? strtotime($r['finished_at']) - strtotime($r['started_at']) : null; ?><tr>
    <td><a class="t" href="<?= e(admin_url('runs/' . $r['id'])) ?>">#<?= (int) $r['id'] ?></a><div class="sub"><?= e($r['trigger_type']) ?><?= $r['admin_name'] ? ' · ' . e($r['admin_name']) : '' ?><?= $r['source_name'] ? ' · ' . e($r['source_name']) : '' ?></div></td>
    <td><?= a_status($r['status']) ?></td><td><?= (int) $r['sources_processed'] ?></td><td><?= (int) $r['items_found'] ?></td><td><?= (int) $r['items_valid'] ?></td><td><?= (int) $r['items_invalid'] ?></td><td><?= (int) $r['items_published'] ?></td><td><?= (int) $r['items_updated'] ?></td><td><?= (int) $r['items_duplicate'] ?></td><td><?= (int) $r['expired'] ?></td><td class="<?= $r['errors'] ? 'bad' : '' ?>"><?= (int) $r['errors'] ?></td>
    <td class="sub nowrap"><?= e(format_date($r['started_at'], 'j M H:i')) ?></td><td class="sub"><?= $dur !== null ? $dur . 's' : '…' ?></td>
  </tr><?php endforeach; ?><?php if (!$runs): ?><tr><td colspan="13" class="muted">No runs yet.</td></tr><?php endif; ?></tbody>
</table></div>
<?= a_pager($pg) ?>
