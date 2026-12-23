<?php
/** Two ways for organisations to get their jobs here: connect a careers page (admin approves), or post on Development Wala. @var string|null $fid */
$fid = $fid ?? 'cp';
$dwSignup = 'https://developmentwala.org/auth/signup/employer';
$dwPost = 'https://developmentwala.org/dashboard/employer/post';
?>
<div class="connect" id="connect">
  <div class="connect__card connect__card--form">
    <span class="connect__step">Have a careers page?</span>
    <h3>Connect it once. New jobs appear here automatically.</h3>
    <p class="muted small">Send us the page where you list vacancies. After a quick check by our team, every new job you publish there shows up on NGO Hiring within hours, with a link back to your page for applications. Free, with no account needed.</p>
    <form method="post" action="<?= e(url('submit-careers-page')) ?>" data-ajax-form data-reset>
      <?= public_form_guard('careers') ?>
      <div class="row-2">
        <div class="field"><label for="<?= $fid ?>-org">Organisation *</label><input class="input" id="<?= $fid ?>-org" name="organisation" required maxlength="200" autocomplete="organization"></div>
        <div class="field"><label for="<?= $fid ?>-site">Website</label><input class="input" id="<?= $fid ?>-site" name="website" type="url" maxlength="500" placeholder="https://" inputmode="url"></div>
      </div>
      <div class="field"><label for="<?= $fid ?>-url">Careers page address *</label><input class="input" id="<?= $fid ?>-url" name="careers_url" type="url" required maxlength="500" placeholder="https://yourngo.org/careers" inputmode="url" aria-describedby="<?= $fid ?>-url-hint"><small class="hint" id="<?= $fid ?>-url-hint">Pages on Greenhouse, Lever, Ashby, Workable, Recruitee, Personio and BambooHR work too.</small></div>
      <div class="row-2">
        <div class="field"><label for="<?= $fid ?>-name">Your name *</label><input class="input" id="<?= $fid ?>-name" name="name" required maxlength="120" autocomplete="name"></div>
        <div class="field"><label for="<?= $fid ?>-email">Work email *</label><input class="input" id="<?= $fid ?>-email" name="email" type="email" required maxlength="190" autocomplete="email"></div>
      </div>
      <button class="btn btn--primary btn--block" type="submit"><?= icon('link') ?> Submit careers page</button>
      <div class="form-msg" role="status" aria-live="polite"></div>
    </form>
  </div>
  <div class="connect__card connect__card--dw">
    <span class="connect__step">No careers page?</span>
    <h3>Post your jobs and opportunities on Development Wala.</h3>
    <p>Create a free employer account on Development Wala, our partner platform, and post jobs, internships, fellowships, consultancies and grants from one dashboard.</p>
    <ul class="connect__list">
      <li><?= icon('check') ?>Listed on Development Wala <em>and</em> NGO Hiring automatically</li>
      <li><?= icon('check') ?>Shared free on its WhatsApp channel, LinkedIn, Instagram and Facebook</li>
      <li><?= icon('check') ?>Applications go straight to you</li>
    </ul>
    <div class="connect__ctas">
      <a class="btn btn--light btn--lg" href="<?= e($dwSignup) ?>" target="_blank" rel="noopener"><?= icon('briefcase') ?> Post on Development Wala<span class="sr-only"> (opens in a new tab)</span></a>
      <a class="connect__login" href="<?= e($dwPost) ?>" target="_blank" rel="noopener">Already registered? Post a job <?= icon('external') ?><span class="sr-only"> (opens in a new tab)</span></a>
    </div>
  </div>
</div>
