<form class="toolbar" method="get">
  <select class="in" name="level"><option value="">Any level</option><?php foreach (['debug', 'info', 'warning', 'error'] as $l): ?><option value="<?= $l ?>" <?= $level === $l ? 'selected' : '' ?>><?= ucfirst($l) ?></option><?php endforeach; ?></select>
  <select class="in" name="source"><option value="">Any source</option><?php foreach ($sources as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) $src === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Time (IST)</th><th>Level</th><th>Run</th><th>Source</th><th>Message</th></tr></thead><tbody>
  <?php foreach ($logs as $l): ?><tr><td class="sub nowrap"><?= e(format_date($l['created_at'], 'j M H:i:s')) ?></td><td><?= a_status($l['level']) ?></td><td><?= $l['run_id'] ? '<a href="' . e(admin_url('runs/' . $l['run_id'])) . '">#' . (int) $l['run_id'] . '</a>' : '—' ?></td><td class="sub"><?= e((string) $l['source_name']) ?></td><td><?= e($l['message']) ?></td></tr><?php endforeach; ?>
  <?php if (!$logs): ?><tr><td colspan="5" class="muted">No logs.</td></tr><?php endif; ?>
</tbody></table></div>
<?= a_pager($pg) ?>
