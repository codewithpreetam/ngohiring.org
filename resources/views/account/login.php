<?php
/** @var string $tab 'login'|'register' */
$isReg = $tab === 'register';
$nextQ = $next !== '' ? ['next' => $next] : [];
$gIcon = '<svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>';
?>
<section class="section auth-wrap">
  <div class="container auth-grid">
    <div class="auth-side">
      <span class="eyebrow"><span class="dot"></span>Free for job seekers</span>
      <h1><?= $isReg ? 'Create your free account' : 'Welcome back' ?></h1>
      <p class="lead"><?= $isReg ? 'One account to apply, save and track NGO and development sector jobs across Asia and worldwide.' : 'Sign in to apply for jobs, see your saved jobs and get suggestions that match your profile.' ?></p>
      <ul class="ticks">
        <li>Apply to jobs from NGOs, foundations and CSR teams</li>
        <li>Bookmarks that follow you across devices</li>
        <li>Job suggestions based on your skills, cause areas and city</li>
        <li>Track every job you've applied to</li>
        <li>Request mentorship, CV reviews and Profile Spotlight</li>
      </ul>
      <div class="auth-art" aria-hidden="true"><?php partial('partials/hero-photo', ['photo' => 'student']); ?></div>
    </div>
    <div class="form-card auth-card">
      <div class="auth-tabs" role="tablist">
        <a href="<?= e(url('login', $nextQ)) ?>" class="<?= $isReg ? '' : 'is-active' ?>" <?= $isReg ? '' : 'aria-current="page"' ?>>Sign in</a>
        <a href="<?= e(url('register', $nextQ)) ?>" class="<?= $isReg ? 'is-active' : '' ?>" <?= $isReg ? 'aria-current="page"' : '' ?>>Create account</a>
      </div>
      <?php if (!empty($_GET['apply'])): ?>
        <div class="notice notice--info"><?= icon('info') ?><div>Please sign in to apply. You'll be taken straight to the application afterwards.</div></div>
      <?php endif; ?>
      <?php if ($google): ?>
        <a class="btn btn--google btn--block btn--lg" href="<?= e(url('auth/google', $nextQ)) ?>" rel="nofollow"><?= $gIcon ?> Continue with Google</a>
        <div class="or"><span>or use your email</span></div>
      <?php endif; ?>
      <?php if ($isReg): ?>
      <form method="post" action="<?= e(url('register')) ?>" autocomplete="on">
        <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="field"><label for="r-name">Full name</label><input class="input" id="r-name" name="name" required maxlength="120" autocomplete="name"></div>
        <div class="field"><label for="r-email">Email</label><input class="input" id="r-email" type="email" name="email" required maxlength="190" autocomplete="email" inputmode="email"></div>
        <div class="field"><label for="r-pw">Password</label>
          <div class="pw-wrap"><input class="input" id="r-pw" type="password" name="password" required minlength="8" autocomplete="new-password"><button type="button" class="pw-toggle" data-pw-toggle aria-label="Show password"><?= icon('search') ?></button></div>
          <span class="hint">At least 8 characters, with letters and numbers.</span></div>
        <label class="check"><input type="checkbox" name="newsletter" value="1" checked> <span>Send me the free weekly newsletter with top NGO jobs and fellowships</span></label>
        <label class="check"><input type="checkbox" name="terms" value="1" required> <span>I agree to the <a href="<?= e(url('terms')) ?>" target="_blank">terms</a> and <a href="<?= e(url('privacy-policy')) ?>" target="_blank">privacy policy</a></span></label>
        <button class="btn btn--primary btn--block btn--lg" type="submit" style="margin-top:14px">Create free account</button>
      </form>
      <p class="small muted center" style="margin-top:16px">Already registered? <a href="<?= e(url('login', $nextQ)) ?>">Sign in</a></p>
      <?php else: ?>
      <form method="post" action="<?= e(url('login')) ?>" autocomplete="on">
        <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field"><label for="l-email">Email</label><input class="input" id="l-email" type="email" name="email" required maxlength="190" autocomplete="username" inputmode="email"></div>
        <div class="field"><label for="l-pw">Password <a class="small" style="float:right;font-weight:600" href="<?= e(url('forgot-password')) ?>">Forgot password?</a></label>
          <div class="pw-wrap"><input class="input" id="l-pw" type="password" name="password" required autocomplete="current-password"><button type="button" class="pw-toggle" data-pw-toggle aria-label="Show password"><?= icon('search') ?></button></div></div>
        <button class="btn btn--primary btn--block btn--lg" type="submit">Sign in</button>
      </form>
      <p class="small muted center" style="margin-top:16px">New here? <a href="<?= e(url('register', $nextQ)) ?>">Create a free account</a></p>
      <?php endif; ?>
      <p class="tiny muted center" style="margin-top:10px"><?= icon('shield') ?> We never share your email or phone without your permission.</p>
    </div>
  </div>
</section>
