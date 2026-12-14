<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1>Report a listing or content</h1>
    <p>Help us keep the board safe. Genuine employers never ask candidates for money.</p>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:760px">
    <form class="form-card" method="post" action="<?= e(url('report')) ?>" data-ajax-form data-reset>
      <?= public_form_guard('report') ?>
      <div class="field"><label for="rp-url">Link to the listing or page *</label><input class="input" id="rp-url" type="url" name="related_url" required maxlength="1000" value="<?= e($prefill) ?>" placeholder="<?= e(url('jobs')) ?>/…"></div>
      <div class="field"><label for="rp-sub">What's wrong?</label>
        <select class="select" id="rp-sub" name="subject"><option>Job has expired or been filled</option><option>Asks candidates to pay a fee</option><option>Looks fake or a scam</option><option>Incorrect information</option><option>Copyright or content concern</option><option>Other</option></select></div>
      <div class="row-2">
        <div class="field"><label for="rp-name">Your name *</label><input class="input" id="rp-name" name="name" required maxlength="120"></div>
        <div class="field"><label for="rp-email">Email *</label><input class="input" id="rp-email" type="email" name="email" required maxlength="190"></div>
      </div>
      <div class="field"><label for="rp-msg">Details *</label><textarea class="textarea" id="rp-msg" name="message" required minlength="10" maxlength="5000"></textarea></div>
      <button class="btn btn--primary btn--lg" type="submit"><?= icon('flag') ?> Submit report</button>
      <div class="form-msg" role="status" aria-live="polite"></div>
    </form>
  </div>
</section>
