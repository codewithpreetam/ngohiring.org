<?php use App\Services\AlertService; ?>
<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">My account</span><h1>Job alerts</h1><p class="muted">Personalised digests of new jobs, internships, fellowships and grants — sent automatically to <?= e($me['email']) ?>.</p></div>
        <a class="btn btn--primary" href="<?= e(url('job-alerts')) ?>"><?= icon('bell') ?> New alert</a></header>
      <?php if (!$alerts): ?>
        <div class="acc-card"><div class="empty"><?= icon('bell') ?><p>You don't have any job alerts yet. Choose your cause areas and cities, and we'll do the searching for you.</p><a class="btn btn--primary btn--sm" href="<?= e(url('job-alerts')) ?>">Set up an alert</a></div></div>
      <?php else: foreach ($alerts as $a):
          $st = ['active' => 'green', 'pending_payment' => 'orange', 'paused' => 'blue', 'expired' => 'red', 'cancelled' => 'red'][$a['status']] ?? ''; ?>
        <div class="acc-card acc-alert">
          <div>
            <h3><?= e(AlertService::PLANS[$a['plan']]['label'] ?? ucfirst($a['plan'])) ?> <span class="chip chip--<?= $st ?> chip--sm"><?= e(ucfirst(str_replace('_', ' ', $a['status']))) ?></span></h3>
            <p class="small muted"><?= e(AlertService::FREQUENCIES[$a['frequency']] ?? $a['frequency']) ?>
              <?php if ($a['expires_at']): ?> · <?= strtotime($a['expires_at'] . ' UTC') > time() ? 'until' : 'ended' ?> <?= e(format_date($a['expires_at'], 'j M Y')) ?><?php endif; ?>
              <?php if ($a['categories']): ?> · <?= e(str_replace(',', ', ', $a['categories'])) ?><?php endif; ?>
              <?php if ($a['locations']): ?> · <?= e($a['locations']) ?><?php endif; ?></p>
          </div>
          <div class="acc-alert__act">
            <?php if ($a['status'] === 'pending_payment'): ?><a class="btn btn--primary btn--sm" href="<?= e(url('job-alerts/pay/' . $a['token'])) ?>">Complete payment</a><?php endif; ?>
            <?php if (in_array($a['status'], ['expired', 'cancelled'], true)): ?><a class="btn btn--ghost btn--sm" href="<?= e(url('job-alerts')) ?>">Renew</a><?php endif; ?>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('job-alerts/manage/' . $a['token'])) ?>">Manage</a>
          </div>
        </div>
      <?php endforeach; endif; ?>
      <p class="small muted">Prefer something free? Our <a href="<?= e(url('/')) ?>#newsletter">weekly newsletter</a> brings the top NGO jobs and fellowships every week.</p>
    </div>
  </div>
</section>
