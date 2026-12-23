<?php
use App\Services\AlertService;
$statusChip = ['active' => 'chip--green', 'pending_payment' => 'chip--orange', 'unconfirmed' => 'chip--orange', 'expired' => '', 'cancelled' => 'chip--red'][$a['status']] ?? '';
?>
<section class="section">
  <div class="container" style="max-width:720px">
    <?php if ($welcome && $a['status'] === 'active'): ?>
      <div class="notice notice--success"><?= icon('check-circle') ?><div><strong>Payment received — your alerts are active!</strong> A confirmation email is on its way.</div></div>
    <?php endif; ?>
    <div class="form-card">
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap">
        <h1 style="font-size:1.6rem;margin:0">Your opportunity alert</h1>
        <span class="chip <?= $statusChip ?>"><?= e(ucwords(str_replace('_', ' ', $a['status']))) ?></span>
      </div>
      <div class="facts">
        <div class="fact"><?= icon('bell') ?><div><small>Plan</small><b><?= e(AlertService::PLANS[$a['plan']]['label'] ?? $a['plan']) ?></b></div></div>
        <div class="fact"><?= icon('clock') ?><div><small>Frequency</small><b><?= e(AlertService::FREQUENCIES[$a['frequency']] ?? $a['frequency']) ?></b></div></div>
        <div class="fact"><?= icon('calendar') ?><div><small>Valid until</small><b><?= $a['plan'] === 'free' ? 'Until you stop it' : ($a['expires_at'] ? e(format_date($a['expires_at'], 'j M Y')) : '—') ?></b></div></div>
        <div class="fact"><?= icon('mail') ?><div><small>Emails sent</small><b><?= (int) $a['sent_count'] ?></b></div></div>
      </div>
      <h2 style="font-size:1.1rem">Preferences</h2>
      <ul class="small">
        <li><strong>Types:</strong> <?= e(implode(', ', array_map(static fn ($t) => AlertService::OPP_TYPES[$t] ?? $t, array_filter(explode(',', (string) $a['opportunity_types']))))) ?: 'All' ?></li>
        <li><strong>Categories:</strong> <?= e($a['categories'] ? str_replace([',', '-'], [', ', ' '], $a['categories']) : 'All') ?></li>
        <li><strong>Locations:</strong> <?= e($a['locations'] ?: 'Anywhere') ?></li>
        <li><strong>Work mode:</strong> <?= e($a['work_modes'] ?: 'Any') ?></li>
        <li><strong>Positions:</strong> <?= e($a['positions'] ?: 'Any') ?></li>
        <?php if ($a['keywords']): ?><li><strong>Keywords:</strong> <?= e($a['keywords']) ?></li><?php endif; ?>
      </ul>
      <?php if (in_array($a['status'], ['active', 'paused', 'pending_payment'], true)): ?>
        <details class="prefs-edit" style="margin:6px 0 16px"><summary class="btn btn--ghost btn--sm"><?= icon('edit') ?> Edit preferences</summary>
          <form method="post" style="margin-top:14px">
            <?= public_form_guard('alert-manage') ?>
            <input type="hidden" name="action" value="prefs">
            <?php partial('alerts/_prefs', ['a' => $a, 'categories' => $categories]); ?>
            <button class="btn btn--primary" type="submit">Save preferences</button>
          </form>
        </details>
      <?php endif; ?>
      <?php if ($a['status'] === 'pending_payment'): ?>
        <a class="btn btn--primary" href="<?= e(url('job-alerts/pay/' . $a['token'])) ?>">Complete payment</a>
      <?php endif; ?>
      <?php if ($a['status'] === 'active'): ?>
        <form method="post" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;margin-top:16px">
          <?= public_form_guard('alert-manage') ?>
          <input type="hidden" name="action" value="frequency">
          <div class="field" style="margin:0"><label for="mf">Change frequency</label>
            <select class="select" id="mf" name="frequency"><?php foreach (AlertService::FREQUENCIES as $k => $l): if (($a['plan'] === 'weekly' && $k === 'monthly') || ($a['plan'] === 'free' && $k !== 'weekly')) continue; ?><option value="<?= e($k) ?>" <?= $a['frequency'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
          <button class="btn btn--ghost" type="submit">Update</button>
        </form>
      <?php endif; ?>
      <?php if (in_array($a['status'], ['active', 'pending_payment'], true)): ?>
        <form method="post" style="margin-top:22px" data-confirm="Stop all alerts? This cannot be undone and the remaining pass is not refunded.">
          <?= public_form_guard('alert-manage') ?>
          <input type="hidden" name="action" value="cancel">
          <button class="btn btn--sm" style="color:var(--red);padding-left:0" type="submit"><?= icon('x') ?> Stop my alerts</button>
        </form>
      <?php elseif (in_array($a['status'], ['expired', 'cancelled'], true)): ?>
        <a class="btn btn--primary" href="<?= e(url('job-alerts')) ?>">Start a new pass</a>
      <?php endif; ?>
    </div>
  </div>
</section>
