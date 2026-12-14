<section class="section auth-wrap">
  <div class="container" style="max-width:480px">
    <div class="form-card">
      <h1 style="font-size:1.6rem;margin:0 0 6px">Forgot your password?</h1>
      <p class="muted">Enter the email you registered with and we'll send you a link to choose a new password.</p>
      <form method="post" action="<?= e(url('forgot-password')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="f-email">Email</label><input class="input" id="f-email" type="email" name="email" required maxlength="190" autocomplete="email"></div>
        <button class="btn btn--primary btn--block btn--lg" type="submit">Send reset link</button>
      </form>
      <p class="small muted center" style="margin-top:16px"><a href="<?= e(url('login')) ?>">Back to sign in</a></p>
    </div>
  </div>
</section>
