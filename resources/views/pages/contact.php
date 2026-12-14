<?php $email = public_email(); $phone = (string) setting('contact_phone', ''); ?>
<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1>Contact us</h1>
    <p>Recruitment, advertising, partnerships, career services or feedback — we'd love to hear from you.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="grid" style="grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:36px;align-items:start" data-contact-grid>
      <?php partial('partials/contact-form', ['services' => $services, 'preselect' => $preselect, 'heading' => 'Send us a message']); ?>
      <div>
        <?php if ($email !== ''): ?><div class="side-card"><h3><?= icon('mail') ?> Email</h3><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></div><?php endif; ?>
        <?php if ($phone !== ''): ?><div class="side-card"><h3><?= icon('phone') ?> Phone / WhatsApp</h3><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a></div><?php endif; ?>
        <div class="side-card side-card--cta"><h3><?= icon('calendar') ?> Career guidance</h3><p class="small" style="color:#f1ddd5">Book a 1:1 call with our founder for CV, SOP and career advice.</p><a class="btn btn--accent btn--block" href="<?= e(setting('founder_topmate_url', 'https://topmate.io/kr_preetam_puri')) ?>" target="_blank" rel="noopener">Book on Topmate</a></div>
        <?php $soc = social_links(); if ($soc): ?><div class="side-card"><h3><?= icon('share') ?> Follow us</h3><p class="small muted">Jobs, fellowships and sector updates from Development Wala.</p><div class="socials socials--light"><?php foreach ($soc as $k => $href): ?><a href="<?= e($href) ?>" target="_blank" rel="noopener me" aria-label="<?= e(social_label($k)) ?>" title="<?= e(social_label($k)) ?>"><?= icon($k) ?></a><?php endforeach; ?></div></div><?php endif; ?>
        <div class="side-card"><h3><?= icon('flag') ?> Report a listing</h3><p class="small muted">Spotted a fake, expired or incorrect listing?</p><a class="link-arrow small" href="<?= e(url('report')) ?>">Report it here <?= icon('arrow-right') ?></a></div>
      </div>
    </div>
  </div>
</section>
