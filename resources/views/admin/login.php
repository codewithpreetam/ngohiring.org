<?php $nonce = App\Core\Security::nonce(); ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Sign in · <?= e(setting('site_name', 'NGO Hiring')) ?> Admin</title>
<link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml"><link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body>
<div class="login">
  <div class="login__box">
    <img src="<?= e(asset('img/logo-400.png')) ?>" alt="<?= e(setting('site_name', 'NGO Hiring')) ?>" width="192" height="72">
    <?php foreach (flashes() as $f): ?><div class="notice notice--<?= $f['type'] === 'error' ? 'error' : 'ok' ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <?php if ($step === '2fa'): ?>
      <h1>Two-factor verification</h1>
      <p class="muted small" style="text-align:center">Enter the 6-digit code from your authenticator app.</p>
      <form method="post" action="<?= e(admin_url('2fa')) ?>" autocomplete="off">
        <?= csrf_field() ?>
        <div class="fld"><label for="code">Authentication code</label><input class="in" id="code" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus autocomplete="one-time-code"></div>
        <button class="btn btn--primary" type="submit">Verify</button>
      </form>
      <form method="post" action="<?= e(admin_url('2fa/cancel')) ?>" style="text-align:center;margin-top:12px"><?= csrf_field() ?><button class="btn btn--link small" type="submit">Use a different account</button></form>
    <?php else: ?>
      <h1>Admin sign in</h1>
      <form method="post" action="<?= e(admin_url('login')) ?>">
        <?= csrf_field() ?>
        <div class="fld"><label for="email">Email</label><input class="in" id="email" type="email" name="email" required autocomplete="username" autofocus maxlength="190"></div>
        <div class="fld"><label for="password">Password</label><input class="in" id="password" type="password" name="password" required autocomplete="current-password" maxlength="200"></div>
        <button class="btn btn--primary" type="submit">Sign in</button>
      </form>
      <p class="muted small" style="text-align:center;margin-top:16px">Protected area. Repeated failed attempts lock the account for 15 minutes.</p>
    <?php endif; ?>
    <p class="small" style="text-align:center"><a href="<?= e(url('/')) ?>">← Back to website</a></p>
  </div>
</div>
</body></html>
