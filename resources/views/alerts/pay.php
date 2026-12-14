<section class="section">
  <div class="container" style="max-width:640px">
    <div class="form-card">
      <span class="kicker">Almost done</span>
      <h1 style="font-size:1.7rem;margin:6px 0 4px">Complete your <?= e($plan['label']) ?></h1>
      <p class="muted">Hi <?= e($a['name']) ?>, your preferences are saved. Pay once to activate your alerts for <?= (int) $plan['days'] ?> days.</p>
      <div class="facts" style="grid-template-columns:1fr 1fr">
        <div class="fact"><?= icon('bell') ?><div><small>Plan</small><b><?= e($plan['label']) ?></b></div></div>
        <div class="fact"><?= icon(money_icon($a['currency'])) ?><div><small>Amount</small><b><?= e(money($a['price'], $a['currency'] ?: 'INR')) ?></b></div></div>
        <div class="fact"><?= icon('mail') ?><div><small>Email</small><b style="word-break:break-all"><?= e($a['email']) ?></b></div></div>
        <div class="fact"><?= icon('clock') ?><div><small>Delivery</small><b><?= e(App\Services\AlertService::FREQUENCIES[$a['frequency']] ?? $a['frequency']) ?></b></div></div>
      </div>
      <?php if ($a['status'] === 'active'): ?>
        <div class="notice notice--success"><?= icon('check-circle') ?><div>This alert is already active. <a href="<?= e(url('job-alerts/manage/' . $a['token'])) ?>">Manage it here</a>.</div></div>
      <?php elseif ($a['status'] !== 'pending_payment'): ?>
        <div class="notice notice--warn"><?= icon('alert') ?><div>This alert is <?= e(str_replace('_', ' ', $a['status'])) ?>. <a href="<?= e(url('job-alerts')) ?>">Create a new alert</a>.</div></div>
      <?php elseif ($configured && $order): ?>
        <button class="btn btn--primary btn--lg btn--block" type="button" data-razorpay
          data-key="<?= e($keyId) ?>" data-order="<?= e($order['id']) ?>" data-amount="<?= (int) $order['amount'] ?>" data-currency="<?= e($order['currency'] ?? 'INR') ?>"
          data-name="<?= e(setting('site_name', 'NGO Hiring')) ?>" data-desc="<?= e($plan['label']) ?>"
          data-email="<?= e($a['email']) ?>" data-contact="<?= e((string) $a['phone']) ?>" data-prefill-name="<?= e($a['name']) ?>"
          data-verify="<?= e(url('job-alerts/verify')) ?>" data-logo="<?= e(url('assets/img/icon-192.png')) ?>">
          <?= icon('shield') ?> Pay <?= e(money($a['price'], $a['currency'] ?: 'INR')) ?> securely
        </button>
        <p class="small muted center" style="margin-top:10px"><?= e(ucfirst(pay_methods($a['currency'] ?: 'INR'))) ?> via Razorpay. We never see your card details.</p>
        <div class="form-msg" data-pay-msg role="status" aria-live="polite"></div>
        <script src="https://checkout.razorpay.com/v1/checkout.js" <?= nonce_attr() ?> defer></script>
      <?php else: ?>
        <div class="notice notice--info"><?= icon('info') ?><div>
          <?php if ($error): ?>Online payment is temporarily unavailable.<?php else: ?>Online payment is being set up.<?php endif; ?>
          Our team has received your request and will contact you at <strong><?= e($a['email']) ?></strong> with payment options<?= ($a['currency'] ?: 'INR') === 'INR' ? ' (UPI / bank transfer)' : '' ?>. Your alert is activated as soon as payment is confirmed.
        </div></div>
        <a class="btn btn--ghost btn--block" href="<?= e(url('contact', ['service' => 'other'])) ?>">Contact us</a>
      <?php endif; ?>
      <p class="small muted" style="margin-top:18px">Need to change something? <a href="<?= e(url('job-alerts/manage/' . $a['token'])) ?>">Manage this request</a> · <a href="<?= e(url('refund-policy')) ?>">Refund policy</a></p>
    </div>
  </div>
</section>
