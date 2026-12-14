<section class="section auth-wrap">
  <div class="container" style="max-width:480px">
    <div class="form-card">
      <h1 style="font-size:1.6rem;margin:0 0 6px">Choose a new password</h1>
      <form method="post" action="<?= e(url('reset-password/' . $token)) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="n-pw">New password</label><input class="input" id="n-pw" type="password" name="password" required minlength="8" autocomplete="new-password"><span class="hint">At least 8 characters, with letters and numbers.</span></div>
        <div class="field"><label for="n-pw2">Confirm password</label><input class="input" id="n-pw2" type="password" name="confirm" required minlength="8" autocomplete="new-password"></div>
        <button class="btn btn--primary btn--block btn--lg" type="submit">Save password &amp; sign in</button>
      </form>
    </div>
  </div>
</section>
