<?php use App\Core\Auth; ?>
<div class="toolbar"><p class="muted grow" style="margin:0">Give each person their own login. Roles: <strong>Super Administrator</strong> (everything incl. team &amp; settings) · <strong>Administrator</strong> (all content, sources, ads, settings) · <strong>Editor</strong> (jobs, posts, opportunities, messages) · <strong>Content Manager</strong> (create, edit &amp; publish content; cannot delete or change settings).</p><a class="btn btn--primary" href="<?= e(admin_url('users/new/edit')) ?>"><?= icon('users') ?> Add team member</a></div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Name</th><th>Role</th><th>2FA</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead>
  <tbody><?php foreach ($users as $u): $self = (int) $u['id'] === (int) $me['id']; ?><tr>
    <td><span class="t"><?= e($u['name']) ?></span><?= $self ? ' <span class="tag">you</span>' : '' ?><div class="sub"><?= e($u['email']) ?></div></td>
    <td><?= e(Auth::ROLES[$u['role']] ?? $u['role']) ?></td>
    <td><?= $u['has2fa'] ? '<span class="st st--green">On</span>' : '<span class="st st--orange">Off</span>' ?></td>
    <td class="sub nowrap"><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : 'never' ?></td>
    <td><?= $u['is_active'] ? ($u['locked_until'] && strtotime($u['locked_until'] . ' UTC') > time() ? '<span class="st st--red">Locked</span>' : '<span class="st st--green">Active</span>') : '<span class="st st--grey">Deactivated</span>' ?></td>
    <td class="nowrap">
      <a class="btn btn--sm" href="<?= e(admin_url('users/' . $u['id'] . '/edit')) ?>">Edit</a>
      <?php if (!$self): ?>
        <details class="more" style="display:inline-block"><summary class="small">More</summary><div style="display:grid;gap:4px;margin-top:4px">
          <?php foreach (['logout' => 'Sign out everywhere', 'unlock' => 'Unlock', 'reset_2fa' => 'Reset 2FA', 'delete' => 'Deactivate'] as $act => $lbl): ?>
            <form method="post" action="<?= e(admin_url('users/' . $u['id'] . '/action')) ?>" <?= $act === 'delete' ? 'data-confirm="Deactivate this team member? They will be signed out immediately."' : '' ?>><?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>"><button class="btn btn--sm <?= $act === 'delete' ? 'btn--danger' : '' ?>" type="submit"><?= $lbl ?></button></form>
          <?php endforeach; ?>
        </div></details>
      <?php endif; ?>
    </td>
  </tr><?php endforeach; ?></tbody>
</table></div>
