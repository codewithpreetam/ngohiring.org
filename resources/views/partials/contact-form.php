<?php
/** @var array $services @var string|null $preselect @var array|null $only */
$opts = isset($only) ? array_intersect_key($services, array_flip($only)) : $services;
$fid = $fid ?? 'cf';
?>
<form class="form-card" method="post" action="<?= e(url('contact')) ?>" data-ajax-form data-reset>
  <?= public_form_guard('contact') ?>
  <?php if (!empty($heading)): ?><h2 style="font-size:1.35rem;margin-top:0"><?= e($heading) ?></h2><?php endif; ?>
  <div class="row-2">
    <div class="field"><label for="<?= $fid ?>-name">Your name *</label><input class="input" id="<?= $fid ?>-name" name="name" required maxlength="120" autocomplete="name"></div>
    <div class="field"><label for="<?= $fid ?>-email">Email *</label><input class="input" id="<?= $fid ?>-email" type="email" name="email" required maxlength="190" autocomplete="email"></div>
  </div>
  <div class="row-2">
    <div class="field"><label for="<?= $fid ?>-phone">Phone / WhatsApp</label><input class="input" id="<?= $fid ?>-phone" type="tel" name="phone" maxlength="30" autocomplete="tel" inputmode="tel"></div>
    <div class="field"><label for="<?= $fid ?>-org"><?= !empty($careerForm) ? 'Current role / college' : 'Organisation' ?></label><input class="input" id="<?= $fid ?>-org" name="organisation" maxlength="200" autocomplete="organization"></div>
  </div>
  <div class="field"><label for="<?= $fid ?>-svc">I'm interested in</label>
    <select class="select" id="<?= $fid ?>-svc" name="service">
      <?php foreach ($opts as $k => $l): ?><option value="<?= e($k) ?>" <?= ($preselect ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="field"><label for="<?= $fid ?>-msg">Message *</label><textarea class="textarea" id="<?= $fid ?>-msg" name="message" required minlength="10" maxlength="5000" placeholder="<?= !empty($careerForm) ? 'Tell us about your background and goals…' : 'Tell us what you need — roles, timelines, budget…' ?>"></textarea></div>
  <p class="small muted">By sending this form you agree to our <a href="<?= e(url('privacy-policy')) ?>">privacy policy</a>. We only use your details to reply.</p>
  <button class="btn btn--primary btn--lg" type="submit"><?= icon('mail') ?> Send message</button>
  <div class="form-msg" role="status" aria-live="polite"></div>
</form>
