<?php
/** "My account" menu in the header for signed-in job seekers. */
$am = $cand;
$amAlerts = (int) App\Core\DB::val("SELECT COUNT(*) FROM job_alerts WHERE email = ? AND status IN ('active','paused','pending_payment')", [$am['email']]);
$amLinks = [
    ['account', 'home', 'Dashboard', null],
    ['account/saved', 'bookmark', 'Saved jobs', 'saved'],
    ['account/alerts', 'bell', 'Job alerts', $amAlerts ?: null],
    ['account/applications', 'briefcase', 'Applications', null],
    ['account/suggested', 'sparkle', 'Suggested jobs', null],
    ['account/profile', 'id', 'Profile & CV', null],
    ['account/settings', 'gear', 'Settings', null],
];
$amPath = App\Core\Request::path();
?>
<details class="acct-drop" data-acct-drop>
  <summary class="btn btn--ghost btn--sm acct-btn" aria-label="My account menu"><span class="acct-av"><?= e(initials($am['name'])) ?></span><span class="acct-label">My account</span> <?= icon('chevron-down') ?></summary>
  <div class="acct-drop__panel" role="menu">
    <div class="acct-drop__me"><b><?= e($am['name']) ?></b><small><?= e($am['email']) ?></small></div>
    <?php foreach ($amLinks as [$p, $ic, $label, $badge]): ?>
      <a role="menuitem" href="<?= e(url($p)) ?>" class="<?= $amPath === '/' . $p ? 'is-on' : '' ?>"><?= icon($ic) ?><span><?= e($label) ?></span><?php if ($badge === 'saved'): ?><span class="acct-drop__n" data-saved-count></span><?php elseif ($badge): ?><span class="acct-drop__n"><?= (int) $badge ?></span><?php endif; ?></a>
    <?php endforeach; ?>
    <a role="menuitem" href="<?= e(url('job-alerts')) ?>" class="acct-drop__cta"><?= icon('bell') ?><span><?= $amAlerts ? 'Create another alert' : 'Set up a job alert' ?></span></a>
    <?php if (session_status() === PHP_SESSION_ACTIVE): ?>
    <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button type="submit" role="menuitem"><?= icon('arrow-right') ?><span>Sign out</span></button></form>
    <?php endif; ?>
  </div>
</details>
