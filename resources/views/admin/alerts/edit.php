<?php
use App\Services\AlertService;
/** @var array $a @var array $preview @var string $since @var array $categories @var array $payments */
$act = static fn (string $action, string $label, string $cls = '', string $confirm = '') => '<form method="post" action="' . e(admin_url('alerts/' . $a['id'])) . '" style="display:inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '"><button class="btn btn--sm ' . $cls . '" type="submit">' . $label . '</button></form>';
?>
<p><a href="<?= e(admin_url('alerts')) ?>">← All alerts</a></p>
<div class="grid-2" style="display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr);gap:18px;align-items:start">
  <div class="card">
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
      <div><h2 style="margin:0"><?= e($a['name']) ?></h2><div class="sub"><?= e($a['email']) ?><?= $a['phone'] ? ' · ' . e($a['phone']) : '' ?></div></div>
      <?= a_status($a['status']) ?>
    </div>
    <p class="sub" style="margin:10px 0 14px"><?= e(ucfirst($a['plan'])) ?> pass · <?= e(money($a['price'], $a['currency'] ?: 'INR')) ?> · <?= e(AlertService::FREQUENCIES[$a['frequency']] ?? $a['frequency']) ?> · valid until <?= $a['expires_at'] ? e(format_date($a['expires_at'], 'j M Y')) : '—' ?> · <?= (int) $a['sent_count'] ?> emails sent<?= $a['last_sent_at'] ? ', last ' . e(time_ago($a['last_sent_at'])) : '' ?></p>
    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px">
      <?php if ($a['status'] === 'active'): ?>
        <?= $act('pause', '⏸ Pause alert') ?><?= $act('send_now', 'Send digest now') ?><?= $act('cancel', 'Cancel', 'btn--danger', 'Cancel this alert? The subscriber stops receiving emails.') ?>
      <?php elseif ($a['status'] === 'paused'): ?>
        <?= $act('resume', '▶ Resume alert', 'btn--primary') ?><?= $act('cancel', 'Cancel', 'btn--danger', 'Cancel this alert?') ?>
      <?php elseif ($a['status'] === 'pending_payment'): ?>
        <?= $act('activate_free', 'Activate free', '', 'Activate this alert free of charge?') ?>
      <?php endif; ?>
    </div>
    <form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" style="display:flex;gap:6px;margin:8px 0 0"><?= csrf_field() ?><input type="hidden" name="action" value="extend"><input class="in" type="number" name="days" value="7" min="1" max="365" style="width:80px"><button class="btn btn--sm" type="submit">Extend by days</button></form>

    <h3 style="margin-top:22px">Preferences</h3>
    <form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>" class="alert-prefs-admin">
      <?= csrf_field() ?><input type="hidden" name="action" value="prefs">
      <div class="field"><label for="fq">Frequency</label><select class="in" id="fq" name="frequency"><?php foreach (AlertService::FREQUENCIES as $k => $l): ?><option value="<?= e($k) ?>" <?= $a['frequency'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <?php partial('alerts/_prefs', ['a' => $a, 'categories' => $categories]); ?>
      <button class="btn btn--primary" type="submit">Save preferences</button>
    </form>

    <h3 style="margin-top:22px">Notes</h3>
    <form method="post" action="<?= e(admin_url('alerts/' . $a['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="notes"><textarea class="in" name="admin_notes" rows="3"><?= e((string) $a['admin_notes']) ?></textarea><button class="btn btn--sm" type="submit" style="margin-top:6px">Save notes</button></form>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Next email preview</h2>
    <p class="sub">New listings since <?= e(format_date($since, 'j M Y H:i')) ?> that match these preferences, best match first.</p>
    <?php if (!$preview['jobs'] && !$preview['opps']): ?>
      <p class="muted">Nothing matches yet — no email would be sent right now.</p>
    <?php endif; ?>
    <ol style="padding-left:18px;margin:0">
      <?php foreach ($preview['jobs'] as $j): ?>
        <li style="margin-bottom:10px"><a href="<?= e(job_url($j)) ?>" target="_blank" rel="noopener"><strong><?= e($j['title']) ?></strong></a><div class="sub"><?= e($j['org_name']) ?><?= $j['city'] ? ' · ' . e($j['city']) : '' ?><?= !empty($j['_why']) ? ' · matches: ' . e(implode(', ', $j['_why'])) : '' ?></div></li>
      <?php endforeach; ?>
      <?php foreach ($preview['opps'] as $o): ?><li><strong><?= e($o['title']) ?></strong> <span class="sub">(<?= e($o['type']) ?>)</span></li><?php endforeach; ?>
    </ol>
    <?php if ($payments): ?>
      <h3>Payments</h3>
      <?php foreach ($payments as $p): ?><div class="sub"><?= e(format_date($p['created_at'], 'j M Y')) ?> · <?= e(money($p['amount'], $p['currency'] ?: 'INR')) ?> · <?= e($p['provider']) ?> · <?= a_status($p['status']) ?></div><?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
