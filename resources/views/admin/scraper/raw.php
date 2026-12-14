<p class="muted small">Every job page the collector fetched is stored here unchanged, before cleaning. Invalid records show why they were not published.</p>
<form class="toolbar" method="get">
  <select class="in" name="status"><option value="">Any result</option><?php foreach (['valid' => 'Valid', 'invalid' => 'Invalid', 'expired' => 'Expired', 'pending' => 'Pending'] as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <select class="in" name="source"><option value="">Any source</option><?php foreach ($sources as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) $src === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>#</th><th>Title / URL</th><th>Source</th><th>Result</th><th>Problems</th><th>Job</th><th>Fetched</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $errs = json_decode((string) $r['validation_errors'], true) ?: []; ?><tr>
    <td><a href="<?= e(admin_url('raw/' . $r['id'])) ?>"><?= (int) $r['id'] ?></a></td>
    <td><a class="t" href="<?= e(admin_url('raw/' . $r['id'])) ?>"><?= e(str_limit((string) ($r['title'] ?? '(no title)'), 70)) ?></a><div class="sub"><?= e(str_limit($r['source_url'], 80)) ?></div></td>
    <td class="sub"><?= e((string) $r['source_name']) ?></td><td><?= a_status($r['validation_status']) ?></td>
    <td class="sub"><?= e(str_limit(implode('; ', array_map('strval', (array) ($errs['errors'] ?? $errs))), 120)) ?: '—' ?></td>
    <td><?= $r['job_id'] ? '<a href="' . e(admin_url('jobs/' . $r['job_id'] . '/edit')) . '">#' . (int) $r['job_id'] . '</a>' : '—' ?></td>
    <td class="sub nowrap"><?= e(time_ago($r['updated_at'] ?: $r['fetched_at'])) ?></td>
  </tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No records.</td></tr><?php endif; ?>
</tbody></table></div>
<?= a_pager($pg) ?>
