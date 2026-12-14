<div class="tabs"><?php foreach (['new' => 'New', 'reviewed' => 'Reviewed', 'actioned' => 'Actioned'] as $k => $l): ?><a href="<?= e(admin_url('reports?status=' . $k)) ?>" class="<?= $status === $k ? 'is-active' : '' ?>"><?= $l ?></a><?php endforeach; ?></div>
<p class="muted small">Visitors report expired, fake or incorrect jobs from the job page. Check the job and act quickly — it protects job seekers and your Google ranking.</p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Job</th><th>Reason</th><th>Details</th><th>Reported</th><th></th></tr></thead>
  <tbody><?php foreach ($rows as $r): ?><tr>
    <td><?php if ($r['title']): ?><a class="t" href="<?= e(admin_url('jobs/' . $r['job_id'] . '/edit')) ?>"><?= e($r['title']) ?></a><div class="sub"><?= e((string) $r['org_name']) ?> · <?= a_status((string) $r['job_status']) ?></div><?php else: ?><span class="muted">Deleted job</span><?php endif; ?></td>
    <td><strong><?= e(str_replace('_', ' ', $r['reason'])) ?></strong></td>
    <td class="sub"><?= e((string) $r['details']) ?><?= $r['email'] ? '<br>' . e($r['email']) : '' ?></td>
    <td class="sub nowrap"><?= e(time_ago($r['created_at'])) ?></td>
    <td class="nowrap"><?php if ($status === 'new'): ?>
      <form method="post" action="<?= e(admin_url('reports/' . $r['id'])) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="close_job"><button class="btn btn--sm btn--danger" type="submit">Close job</button></form>
      <form method="post" action="<?= e(admin_url('reports/' . $r['id'])) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="actioned"><button class="btn btn--sm" type="submit">Fixed</button></form>
      <form method="post" action="<?= e(admin_url('reports/' . $r['id'])) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="reviewed"><button class="btn btn--sm" type="submit">No action</button></form>
    <?php endif; ?></td>
  </tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="5" class="muted">No reports.</td></tr><?php endif; ?></tbody>
</table></div>
