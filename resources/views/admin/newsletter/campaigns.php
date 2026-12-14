<div class="tabs"><a href="<?= e(admin_url('newsletter')) ?>">Subscribers</a><a href="<?= e(admin_url('newsletter/campaigns')) ?>" class="is-active">Campaigns</a></div>
<div class="toolbar">
  <p class="muted grow" style="margin:0"><?= number_format($audience) ?> active subscribers. Emails are sent in batches by the mail cron (hourly) to protect your sending reputation.</p>
  <form method="post" action="<?= e(admin_url('newsletter/campaigns/0/action')) ?>" data-busy="Sending…"><?= csrf_field() ?><input type="hidden" name="action" value="process"><button class="btn" type="submit">Send next batch now</button></form>
  <a class="btn btn--primary" href="<?= e(admin_url('newsletter/campaigns/new')) ?>">+ New campaign</a>
</div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Subject</th><th>Status</th><th>Recipients</th><th>Sent</th><th>Failed</th><th>Waiting</th><th>Date</th><th></th></tr></thead>
  <tbody><?php foreach ($rows as $c): ?><tr>
    <td><a class="t" href="<?= e(admin_url('newsletter/campaigns/' . $c['id'])) ?>"><?= e($c['subject']) ?></a><?php if (!empty($c['parent_id'])): ?><div class="sub">Sent by automation #<?= (int) $c['parent_id'] ?></div><?php endif; ?></td>
    <td><?= a_status($c['status']) ?></td><td><?= (int) $c['recipients_total'] ?></td><td><?= (int) $c['sent_count'] ?></td><td class="<?= $c['failed_count'] ? 'bad' : '' ?>"><?= (int) $c['failed_count'] ?></td><td><?= (int) $c['pending'] ?></td>
    <td class="sub nowrap"><?php if ($c['status'] === 'recurring' && $c['next_run_at']): ?>🔁 Next <?= e(format_date($c['next_run_at'], 'j M, g:i a')) ?> IST<?php elseif ($c['status'] === 'scheduled' && $c['scheduled_at']): ?>⏰ <?= e(format_date($c['scheduled_at'], 'j M, g:i a')) ?> IST<?php else: ?><?= e(format_date($c['sent_at'] ?: $c['created_at'], 'j M Y')) ?><?php endif; ?></td>
    <td class="nowrap">
      <form method="post" action="<?= e(admin_url('newsletter/campaigns/' . $c['id'] . '/action')) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="duplicate"><button class="btn btn--sm" type="submit">Duplicate</button></form>
      <?php if (in_array($c['status'], ['queued', 'sending'], true)): ?><form method="post" action="<?= e(admin_url('newsletter/campaigns/' . $c['id'] . '/action')) ?>" style="display:inline" data-confirm="Stop sending this campaign?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn btn--sm btn--danger" type="submit">Cancel</button></form><?php endif; ?>
    </td>
  </tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="8" class="muted">No campaigns yet.</td></tr><?php endif; ?></tbody>
</table></div>
