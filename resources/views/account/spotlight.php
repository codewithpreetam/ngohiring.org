<?php use App\Services\CandidateService as CS;
$price = CS::spotlightPrice(); $priceTxt = CS::spotlightPriceText(); $days = CS::spotlightDays(); $st = $me['spotlight_status']; ?>
<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">Pro feature</span><h1>Profile Spotlight</h1><p class="muted">Stand out to NGOs, foundations and recruiters who hire through <?= e(setting('site_name', 'NGO Hiring')) ?>.</p></div></header>

      <?php if ($live): ?>
        <div class="notice notice--success"><?= icon('star') ?><div><b>You're in the spotlight</b> until <?= e(format_date($me['spotlight_until'], 'j M Y')) ?> · <?= (int) $me['spotlight_views'] ?> profile views so far.
          <a href="<?= e(url('candidates/' . $me['slug'])) ?>" target="_blank">View your public profile</a></div></div>
      <?php elseif ($st === 'paused'): ?>
        <div class="notice notice--info"><?= icon('info') ?><div>Your spotlight is paused. Resume any time before <?= e(format_date($me['spotlight_until'], 'j M Y')) ?>.</div></div>
      <?php elseif ($st === 'expired'): ?>
        <div class="notice notice--warn"><?= icon('clock') ?><div>Your spotlight ended on <?= e(format_date($me['spotlight_until'], 'j M Y')) ?>. Renew below to appear again.</div></div>
      <?php endif; ?>

      <div class="spot-hero acc-card">
        <div>
          <h2>What you get</h2>
          <ul class="ticks">
            <li>Your profile card featured on the <b>homepage</b> and in the <a href="<?= e(url('candidates')) ?>">candidate directory</a></li>
            <li>A public profile page with your headline, experience, skills and summary</li>
            <li>Your CV available to <b>signed-in</b> recruiters — your phone and email stay hidden from anonymous visitors</li>
            <li>A “Spotlight” badge and view counter</li>
            <li>Pause or hide your profile any time</li>
          </ul>
        </div>
        <div class="spot-price"><small>Spotlight for <?= (int) $days ?> days</small><?php [$sd, $sn] = App\Services\Pricing::display('spotlight'); ?><b><?= e($sd) ?></b><?php if ($sn): ?><small><?= e($sn) ?></small><?php endif; ?><small>one-time · no auto-renewal</small><?php if (price_note() !== ''): ?><small><?= e(price_note()) ?></small><?php endif; ?></div>
      </div>

      <?php if ($missing): ?>
        <div class="notice notice--warn"><?= icon('alert') ?><div>Before you can be spotlighted, add: <b><?= e(implode(', ', $missing)) ?></b>. <a href="<?= e(url('account/profile')) ?>">Complete your profile</a></div></div>
      <?php endif; ?>

      <?php if ($st === 'pending_payment'): ?>
        <div class="acc-card">
          <h2>Complete payment</h2>
          <?php if ($configured && $order): ?>
            <button class="btn btn--primary btn--lg" type="button" data-razorpay
              data-key="<?= e($keyId) ?>" data-order="<?= e($order['id']) ?>" data-amount="<?= (int) $order['amount'] ?>" data-currency="<?= e($order['currency'] ?? 'INR') ?>"
              data-name="<?= e(setting('site_name', 'NGO Hiring')) ?>" data-desc="Profile Spotlight · <?= (int) $days ?> days"
              data-email="<?= e($me['email']) ?>" data-contact="<?= e((string) $me['phone']) ?>" data-prefill-name="<?= e($me['name']) ?>"
              data-verify="<?= e(url('job-alerts/verify')) ?>" data-logo="<?= e(url('assets/img/icon-192.png')) ?>"><?= icon('shield') ?> Pay <?= e($priceTxt) ?> securely</button>
            <p class="small muted" style="margin-top:10px"><?= e(ucfirst(pay_methods($order['currency'] ?? null))) ?> via Razorpay.</p>
            <div class="form-msg" data-pay-msg role="status" aria-live="polite"></div>
            <script src="https://checkout.razorpay.com/v1/checkout.js" <?= nonce_attr() ?> defer></script>
          <?php else: ?>
            <p>Thanks — your request is with our team. We'll email <b><?= e($me['email']) ?></b> with <?= App\Services\Region::isIndia() ? 'UPI / bank transfer' : 'payment' ?> details, and switch on your spotlight as soon as payment is confirmed.</p>
          <?php endif; ?>
          <form method="post" action="<?= e(url('account/spotlight')) ?>" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="linklike small" type="submit">Cancel request</button></form>
        </div>
      <?php elseif (!$missing && $st !== 'paused'): ?>
        <form class="acc-card" method="post" action="<?= e(url('account/spotlight')) ?>">
          <?= csrf_field() ?><input type="hidden" name="action" value="buy">
          <h2><?= $live ? 'Extend your spotlight' : 'Get spotlighted' ?></h2>
          <label class="check"><input type="checkbox" name="consent" value="1" required> <span>I agree that my name, photo, headline, city, experience, skills and summary will be shown publicly, and my full profile, CV link, email and phone will be visible to signed-in users of <?= e(setting('site_name', 'NGO Hiring')) ?>, for the spotlight period.</span></label>
          <button class="btn btn--primary btn--lg" type="submit" style="margin-top:12px"><?= icon('star') ?> Continue · <?= e($priceTxt) ?></button>
        </form>
      <?php endif; ?>

      <?php if ($live || $st === 'paused'): ?>
        <form method="post" action="<?= e(url('account/spotlight')) ?>"><?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $live ? 'pause' : 'resume' ?>">
          <button class="btn btn--ghost btn--sm" type="submit"><?= $live ? 'Pause / hide my profile' : 'Resume spotlight' ?></button></form>
      <?php endif; ?>
      <p class="small muted">Questions? See our <a href="<?= e(url('pro')) ?>">Pro features</a> page or <a href="<?= e(url('refund-policy')) ?>">refund policy</a>.</p>
    </div>
  </div>
</section>
