<section class="section--tight" id="newsletter">
  <div class="container">
    <div class="nl-band" data-reveal>
      <div>
        <span class="kicker">Free newsletter</span>
        <h2 style="margin-bottom:8px">Handpicked NGO jobs &amp; fellowships, every week</h2>
        <p class="muted" style="margin:0">Join development professionals who get the best new roles, fellowships and career tips in one short email. No spam — unsubscribe anytime.</p>
      </div>
      <form method="post" action="<?= e(url('newsletter')) ?>" data-ajax-form>
        <?= public_form_guard('newsletter') ?>
        <input type="hidden" name="source" value="<?= e($source ?? 'band') ?>">
        <div class="nl-form">
          <label for="nl-email-<?= e($source ?? 'band') ?>" class="sr-only">Email address</label>
          <input id="nl-email-<?= e($source ?? 'band') ?>" type="email" name="email" required placeholder="Your email address" autocomplete="email">
          <button class="btn btn--primary" type="submit">Subscribe</button>
        </div>
        <label class="consent"><input type="checkbox" name="consent" value="1" required> I agree to receive emails and accept the <a href="<?= e(url('privacy-policy')) ?>">privacy policy</a>.</label>
        <div class="form-msg" role="status" aria-live="polite"></div>
      </form>
    </div>
  </div>
</section>
