<?php use App\Core\Auth; $new = !$u['id']; ?>
<form method="post" action="<?= e(admin_url('users/save')) ?>" class="card" style="max-width:640px" autocomplete="off">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
  <?= a_input('name', 'Full name', $u['name'], ['required' => true, 'maxlength' => 120]) ?>
  <?= a_input('email', 'Email (used to sign in)', $u['email'], ['type' => 'email', 'required' => true, 'maxlength' => 190]) ?>
  <?= a_input('role', 'Role', $u['role'], ['type' => 'select', 'options' => Auth::ROLES]) ?>
  <div class="fld"><label for="f-password"><?= $new ? 'Temporary password' : 'New password (leave empty to keep)' ?><?= $new ? ' <b class="req">*</b>' : '' ?></label>
    <div style="display:flex;gap:6px"><input class="in" id="f-password" name="password" type="text" minlength="10" <?= $new ? 'required' : '' ?> autocomplete="new-password"><button class="btn btn--sm" type="button" data-gen-password="#f-password">Generate</button></div>
    <small class="hint">At least 10 characters with letters and numbers. Share it privately; they should change it after signing in.</small></div>
  <?= a_input('is_active', 'Active', $u['is_active'], ['type' => 'checkbox']) ?>
  <?php if ($new): ?><?= a_input('send_invite', 'Email them a sign-in link (password is not included)', 1, ['type' => 'checkbox']) ?><?php endif; ?>
  <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $new ? 'Add team member' : 'Save' ?></button>
  <a class="btn" href="<?= e(admin_url('users')) ?>">Cancel</a>
</form>
