<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">My account</span><h1>Settings</h1><p class="muted">Signed in as <?= e($me['email']) ?><?= $me['google_sub'] ? ' · Google account linked' : '' ?>.</p></div></header>
      <form class="acc-card" method="post" action="<?= e(url('account/settings')) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h2><?= $me['password_hash'] ? 'Change password' : 'Add a password' ?></h2>
        <?php if (!$me['password_hash']): ?><p class="small muted">You sign in with Google. Add a password if you'd also like to sign in with your email.</p><?php endif; ?>
        <?php if ($me['password_hash']): ?><div class="field"><label for="s-cur">Current password</label><input class="input" id="s-cur" type="password" name="current" required autocomplete="current-password"></div><?php endif; ?>
        <div class="row-2">
          <div class="field"><label for="s-new">New password</label><input class="input" id="s-new" type="password" name="new" required minlength="8" autocomplete="new-password"></div>
          <div class="field"><label for="s-con">Confirm</label><input class="input" id="s-con" type="password" name="confirm" required minlength="8" autocomplete="new-password"></div>
        </div>
        <button class="btn btn--primary" type="submit">Save password</button>
      </form>
      <form class="acc-card" method="post" action="<?= e(url('account/settings')) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="prefs">
        <h2>Emails</h2>
        <label class="check"><input type="checkbox" name="marketing_opt_in" value="1" <?= (int) $me['marketing_opt_in'] ? 'checked' : '' ?>> <span>Weekly newsletter: top NGO jobs, fellowships and career tips</span></label>
        <p class="small muted">Account emails (password resets, payment receipts) are always sent. Manage paid alerts in <a href="<?= e(url('account/alerts')) ?>">Job alerts</a>.</p>
        <button class="btn btn--ghost" type="submit">Save preferences</button>
      </form>
      <form class="acc-card" method="post" action="<?= e(url('account/settings')) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="logout_all">
        <h2>Security</h2><p class="small muted">Signed in somewhere you don't recognise? Sign out everywhere else.</p>
        <button class="btn btn--ghost" type="submit">Sign out of other devices</button>
      </form>
      <form class="acc-card acc-danger" method="post" action="<?= e(url('account/settings')) ?>" data-confirm="Delete your account permanently? This cannot be undone.">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <h2>Delete account</h2>
        <p class="small muted">Permanently deletes your profile, CV, saved jobs, application history and Pro requests. Paid alert subscriptions keep running until they expire.</p>
        <div class="field" style="max-width:280px"><label for="s-del">Type DELETE to confirm</label><input class="input" id="s-del" name="confirm_text" required pattern="DELETE" autocomplete="off"></div>
        <button class="btn btn--danger" type="submit">Delete my account</button>
      </form>
    </div>
  </div>
</section>
