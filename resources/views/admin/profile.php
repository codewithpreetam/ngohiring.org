<?php if ($weak): ?><div class="notice notice--error"><?= icon('alert') ?><div><strong>Please change your password now.</strong> Short or common passwords can be guessed in seconds.</div></div><?php endif; ?>
<div class="grid g2">
  <div>
    <div class="card"><h2>Your details</h2>
      <form method="post" action="<?= e(admin_url('profile')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="details">
        <?= a_input('name', 'Name', $me['name'], ['required' => true]) ?>
        <p class="small muted">Email: <?= e($me['email']) ?> · Role: <?= e(App\Core\Auth::ROLES[$me['role']] ?? $me['role']) ?></p>
        <button class="btn" type="submit">Save</button></form></div>
    <div class="card"><h2>Profile picture</h2>
      <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
        <?= admin_avatar($me, 64) ?>
        <form method="post" action="<?= e(admin_url('profile')) ?>" enctype="multipart/form-data" class="toolbar" style="margin:0;flex:1"><?= csrf_field() ?><input type="hidden" name="action" value="avatar">
          <input class="in grow" type="file" name="avatar" accept="image/png,image/jpeg,image/webp,image/gif" required>
          <button class="btn btn--primary" type="submit">Upload</button></form>
      </div>
      <p class="small muted" style="margin:10px 0 0">Shown at the top of the admin pages. PNG, JPG, WebP or GIF up to 4 MB, a square image works best. Without a picture, the website's icon is shown.</p>
      <?php if (!empty($me['avatar_url'])): ?><form method="post" action="<?= e(admin_url('profile')) ?>" style="margin:8px 0 0"><?= csrf_field() ?><input type="hidden" name="action" value="avatar"><input type="hidden" name="remove" value="1"><button class="btn btn--sm" type="submit">Remove picture</button></form><?php endif; ?>
    </div>
    <div class="card"><h2>Change password</h2>
      <form method="post" action="<?= e(admin_url('profile')) ?>" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="password">
        <?= a_input('current', 'Current password', '', ['type' => 'password', 'required' => true]) ?>
        <?= a_input('new', 'New password (10+ characters, letters and numbers)', '', ['type' => 'password', 'required' => true, 'minlength' => 10]) ?>
        <?= a_input('confirm', 'Confirm new password', '', ['type' => 'password', 'required' => true, 'minlength' => 10]) ?>
        <button class="btn btn--primary" type="submit">Change password</button></form></div>
  </div>
  <div class="card"><h2>Two-factor authentication</h2>
    <?php if (!empty($me['totp_secret'])): ?>
      <p><span class="st st--green">On</span> You'll be asked for a 6-digit code from your authenticator app at sign-in.</p>
      <form method="post" action="<?= e(admin_url('profile')) ?>" data-confirm="Turn off two-factor authentication?"><?= csrf_field() ?><input type="hidden" name="action" value="disable2fa"><?= a_input('current', 'Your password', '', ['type' => 'password', 'required' => true]) ?><button class="btn btn--danger" type="submit">Turn off 2FA</button></form>
    <?php elseif ($secret): ?>
      <ol class="small" style="padding-left:18px;line-height:1.7"><li>Open Google Authenticator, Microsoft Authenticator, 1Password or Authy.</li><li>Add an account → <strong>enter a setup key</strong> and type this key (time-based):</li></ol>
      <p class="mono" style="font-size:1.1rem;letter-spacing:.12em;background:#fcfaf7;border:1px dashed var(--line-2);border-radius:10px;padding:12px;word-break:break-all"><?= e(trim(chunk_split($secret, 4, ' '))) ?></p>
      <p class="small muted">Or on a phone, tap: <a href="<?= e($uri) ?>">open in authenticator app</a></p>
      <form method="post" action="<?= e(admin_url('profile')) ?>" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="enable2fa"><?= a_input('code', 'Enter the 6-digit code shown in the app', '', ['required' => true, 'inputmode' => 'numeric', 'maxlength' => 7]) ?><button class="btn btn--primary" type="submit">Verify &amp; turn on</button></form>
    <?php else: ?>
      <p><span class="st st--orange">Off</span> Add a second step to sign-in so a stolen password isn't enough to take over your site.</p>
      <a class="btn btn--primary" href="<?= e(admin_url('profile?setup2fa=1')) ?>"><?= icon('shield') ?> Set up 2FA</a>
    <?php endif; ?>
  </div>
</div>
