<?php $f = $filters; $auto = App\Services\AlertService::autoSend(); $lastRun = @file_get_contents(BASE_PATH . '/storage/cache/last-mail-run'); ?>
<div class="tabs"><a href="<?= e(admin_url('alerts')) ?>" class="is-active">Subscribers</a><a href="<?= e(admin_url('alerts/design')) ?>">Email design</a></div>
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:18px">
  <div><h2 style="margin:0">Automatic sending is <?= $auto ? '<span style="color:var(--green)">ON</span>' : '<span style="color:var(--red)">OFF</span>' ?></h2>
    <p class="small muted" style="margin:4px 0 0"><?= $auto ? 'Every active alert gets its daily, weekly or monthly digest automatically from the hourly mail cron — no manual work.' : 'No digests are sent until you switch this back on. Sign-ups and payments still work.' ?>
    Last mail run: <?= $lastRun ? e(time_ago(date('Y-m-d H:i:s', strtotime(trim($lastRun))))) : 'never — set up the cron job (docs/DEPLOYMENT.md)' ?>.</p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <form method="post" action="<?= e(admin_url('alerts/bulk')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="auto_send"><input type="hidden" name="value" value="<?= $auto ? 0 : 1 ?>"><button class="btn <?= $auto ? 'btn--danger' : 'btn--primary' ?>" type="submit"><?= $auto ? 'Turn off automatic sending' : 'Turn on automatic sending' ?></button></form>
    <form method="post" action="<?= e(admin_url('alerts/bulk')) ?>" data-confirm="Send all digests that are due right now?"><?= csrf_field() ?><input type="hidden" name="action" value="run_now"><button class="btn" type="submit"><?= icon('mail') ?> Send due digests now</button></form>
  </div>
</div>
<div class="grid g4" style="margin-bottom:18px">
  <div class="kpi kpi--green"><b><?= e($revenue['total']) ?></b><span>Total collected (<?= (int) $revenue['n'] ?> payments)</span></div>
  <div class="kpi"><b><?= e(App\Services\AlertService::priceText('weekly', 'INR')) ?> / <?= e(App\Services\AlertService::priceText('monthly', 'INR')) ?></b><span>Weekly / monthly price · outside India <?= e(App\Services\AlertService::priceText('weekly', 'USD')) ?> / <?= e(App\Services\AlertService::priceText('monthly', 'USD')) ?></span><a href="<?= e(admin_url('settings?tab=payments')) ?>">Change →</a></div>
  <div class="kpi"><b><?= App\Services\Razorpay::configured() ? 'Razorpay' : 'Manual' ?></b><span>Payment mode</span><a href="<?= e(admin_url('settings?tab=payments')) ?>">Configure →</a></div>
  <div class="kpi"><b><a href="<?= e(url('job-alerts')) ?>" target="_blank" rel="noopener">/job-alerts</a></b><span>Public sign-up page</span></div>
</div>
<form class="toolbar" method="get">
  <input class="in grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search name, email or phone">
  <select class="in" name="status"><option value="">Any status</option><?php foreach (['unconfirmed' => 'Awaiting email confirmation', 'pending_payment' => 'Awaiting payment', 'active' => 'Active', 'paused' => 'Paused', 'expired' => 'Expired', 'cancelled' => 'Cancelled'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <select class="in" name="plan"><option value="">Any plan</option><option value="free" <?= $f['plan'] === 'free' ? 'selected' : '' ?>>Free alert</option><option value="weekly" <?= $f['plan'] === 'weekly' ? 'selected' : '' ?>>Weekly pass</option><option value="monthly" <?= $f['plan'] === 'monthly' ? 'selected' : '' ?>>Monthly pass</option></select>
  <button class="btn" type="submit">Filter</button>
  <a class="btn" href="<?= e(admin_url('alerts?' . http_build_query(array_filter($f) + ['export' => 1]))) ?>"><?= icon('arrow-down') ?> Export CSV</a>
</form>
<form method="post" action="<?= e(admin_url('alerts/bulk')) ?>" id="alerts-bulk" data-bulk>
  <?= csrf_field() ?>
  <div class="toolbar"><select class="in" name="action" required><option value="">With selected…</option><option value="pause">Pause</option><option value="resume">Resume</option><option value="cancel">Cancel</option></select><button class="btn" type="submit">Apply</button></div>
</form>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th><input type="checkbox" data-check-all form="alerts-bulk"></th><th>Subscriber</th><th>Plan</th><th>Preferences</th><th>Status</th><th>Valid until</th><th>Sent</th><th>Actions</th></tr></thead>
  <tbody><?php foreach ($rows as $a): ?><tr><td><input type="checkbox" name="ids[]" value="<?= (int) $a['id'] ?>" form="alerts-bulk"></td><?php $prefs = array_filter([$a['positions'] ? '🎯 ' . $a['positions'] : '', str_replace(',', ', ', (string) $a['opportunity_types']), str_replace(',', ', ', (string) $a['categories']), str_replace(',', ', ', (string) $a['locations']), str_replace(',', ', ', (string) $a['work_modes']), (string) $a['experience'], (string) $a['keywords']]); ?>
    <td><a href="<?= e(admin_url('alerts/' . $a['id'])) ?>"><strong><?= e($a['name']) ?></strong></a><div class="sub"><?= e($a['email']) ?><?= $a['phone'] ? ' · ' . e($a['phone']) : '' ?></div><?= $a['admin_notes'] ? '<div class="sub">📝 ' . e(str_limit($a['admin_notes'], 60)) . '</div>' : '' ?></td>
    <td><?= e(ucfirst($a['plan'])) ?> · <?= e(money($a['price'], $a['currency'] ?: 'INR')) ?><div class="sub"><?= e($a['frequency']) ?> emails</div></td>
    <td class="sub" style="max-width:260px"><?= e(str_limit(implode(' · ', $prefs), 140)) ?: 'All opportunities' ?></td>
    <td><?= a_status($a['status']) ?></td>
    <td class="sub nowrap"><?= $a['expires_at'] ? e(format_date($a['expires_at'], 'j M Y')) : '—' ?></td>
    <td><?= (int) $a['sent_count'] ?><div class="sub"><?= $a['last_sent_at'] ? e(time_ago($a['last_sent_at'])) : '' ?></div></td>
    <td class="nowrap">
      <a class="btn btn--sm" href="<?= e(admin_url('alerts/' . $a['id'])) ?>">Edit</a>
      <?php if ($a['status'] === 'active'): ?><form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="pause"><button class="btn btn--sm" type="submit" title="Stop emails until resumed">⏸ Pause</button></form><?php elseif ($a['status'] === 'paused'): ?><form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="resume"><button class="btn btn--sm btn--primary" type="submit">▶ Resume</button></form><?php endif; ?>
      <details class="more"><summary class="small">More</summary>
        <div style="display:grid;gap:6px;margin-top:6px;min-width:220px">
          <?php if ($a['status'] === 'pending_payment'): ?><form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" data-confirm="Mark <?= e(money($a['price'], $a['currency'] ?: 'INR')) ?> as received and activate?"><?= csrf_field() ?><input type="hidden" name="action" value="activate"><input class="in" name="note" placeholder="Payment reference (UPI ref…)" style="margin-bottom:4px"><button class="btn btn--sm btn--primary" type="submit">Mark paid &amp; activate</button></form><?php endif; ?>
          <form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" style="display:flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="action" value="extend"><input class="in" type="number" name="days" value="7" min="1" max="365" style="width:70px"><button class="btn btn--sm" type="submit">Extend days</button></form>
          <?php if ($a['status'] === 'pending_payment'): ?><form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" data-confirm="Activate this alert free of charge?"><?= csrf_field() ?><input type="hidden" name="action" value="activate_free"><button class="btn btn--sm" type="submit">Activate free (complimentary)</button></form><?php endif; ?>
          <?php if ($a['status'] === 'paused'): ?><form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="resume"><button class="btn btn--sm btn--primary" type="submit">Resume</button></form><?php endif; ?>
          <?php if ($a['status'] === 'active'): ?><form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="send_now"><button class="btn btn--sm" type="submit">Send digest now</button></form>
          <form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="pause"><button class="btn btn--sm" type="submit">Pause</button></form>
          <form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" data-confirm="Cancel this alert?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn btn--sm btn--danger" type="submit">Cancel</button></form><?php endif; ?>
          <form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="notes"><textarea class="in" name="admin_notes" rows="2" placeholder="Notes"><?= e((string) $a['admin_notes']) ?></textarea><button class="btn btn--sm" type="submit">Save notes</button></form>
          <form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" data-confirm="Delete this alert and its preferences?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn--sm btn--danger" type="submit">Delete</button></form>
        </div>
      </details>
    </td>
  </tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="8" class="muted">No alert sign-ups yet.</td></tr><?php endif; ?></tbody>
</table></div>
<?= a_pager($pg) ?>
<?php if ($payments): ?>
<div class="card" style="margin-top:18px"><h2>Recent payments</h2><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Date</th><th>Subscriber</th><th>Amount</th><th>Provider</th><th>Status</th><th>Reference</th></tr></thead><tbody>
  <?php foreach ($payments as $p): ?><tr><td class="sub nowrap"><?= e(format_date($p['created_at'], 'j M Y H:i')) ?></td><td><?= e((string) $p['name']) ?><div class="sub"><?= e((string) $p['email']) ?></div></td><td><?= e(money($p['amount'], $p['currency'] ?: 'INR')) ?></td><td><?= e($p['provider']) ?></td><td><?= a_status($p['status']) ?></td><td class="sub mono"><?= e((string) ($p['payment_id'] ?: $p['order_id'] ?: $p['notes'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
