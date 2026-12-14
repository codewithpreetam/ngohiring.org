<div class="grid g4" style="margin-bottom:18px">
  <div class="kpi"><b><?= a_status($run['status']) ?></b><span><?= e($run['trigger_type']) ?><?= $run['source_name'] ? ' · ' . e($run['source_name']) : '' ?></span></div>
  <div class="kpi"><b><?= (int) $run['items_found'] ?></b><span>Found (<?= (int) $run['items_valid'] ?> valid, <?= (int) $run['items_invalid'] ?> invalid)</span></div>
  <div class="kpi kpi--green"><b><?= (int) $run['items_published'] ?></b><span>New jobs · <?= (int) $run['items_updated'] ?> updated</span></div>
  <div class="kpi"><b><?= (int) $run['items_duplicate'] ?></b><span>Duplicates · <?= (int) $run['expired'] ?> expired</span></div>
</div>
<p class="small muted">Started <?= e(format_date($run['started_at'], 'j M Y H:i:s')) ?> IST<?= $run['finished_at'] ? ' · finished ' . e(format_date($run['finished_at'], 'H:i:s')) : '' ?></p>
<div class="tabs">
  <a href="<?= e(admin_url('runs/' . $run['id'])) ?>" class="<?= !$level ? 'is-active' : '' ?>">All</a>
  <?php foreach (['info', 'warning', 'error', 'debug'] as $l): ?><a href="<?= e(admin_url('runs/' . $run['id'] . '?level=' . $l)) ?>" class="<?= $level === $l ? 'is-active' : '' ?>"><?= ucfirst($l) ?></a><?php endforeach; ?>
</div>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Time</th><th>Level</th><th>Source</th><th>Message</th></tr></thead><tbody>
  <?php foreach ($logs as $l): ?><tr><td class="sub nowrap"><?= e(format_date($l['created_at'], 'H:i:s')) ?></td><td><?= a_status($l['level']) ?></td><td class="sub"><?= e((string) $l['source_name']) ?></td><td><?= e($l['message']) ?><?php if ($l['context'] && $l['context'] !== '[]' && $l['context'] !== 'null'): ?><details class="more"><summary class="small">details</summary><pre class="code"><?= e((string) $l['context']) ?></pre></details><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$logs): ?><tr><td colspan="4" class="muted">No log entries.</td></tr><?php endif; ?>
</tbody></table></div>
