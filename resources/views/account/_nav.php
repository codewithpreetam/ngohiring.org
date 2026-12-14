<?php
$nav = [
    'dashboard' => ['account', 'home', 'Dashboard'],
    'profile' => ['account/profile', 'id', 'Profile & CV'],
    'suggested' => ['account/suggested', 'sparkle', 'Suggested jobs'],
    'saved' => ['account/saved', 'bookmark', 'Saved jobs'],
    'applied' => ['account/applications', 'briefcase', 'Applications'],
    'alerts' => ['account/alerts', 'bell', 'Job alerts'],
    'pro' => ['account/pro', 'rocket', 'Pro features'],
    'spotlight' => ['account/spotlight', 'star', 'Profile Spotlight'],
    'settings' => ['account/settings', 'gear', 'Settings'],
];
$pct = (int) $progress['percent'];
?>
<aside class="acc-side">
  <div class="acc-me">
    <?php if ($me['photo_url']): ?><img class="acc-photo" src="<?= e($me['photo_url']) ?>" alt="" width="52" height="52" referrerpolicy="no-referrer"><?php else: ?><span class="acc-photo acc-photo--i" style="--h:<?= avatar_hue($me['name']) ?>"><?= e(initials($me['name'])) ?></span><?php endif; ?>
    <div style="min-width:0"><b><?= e($me['name']) ?></b><small><?= e($me['headline'] ?: $me['email']) ?></small></div>
  </div>
  <div class="acc-progress" title="Profile <?= $pct ?>% complete"><span style="width:<?= $pct ?>%"></span></div>
  <small class="muted">Profile <?= $pct ?>% complete<?php if ($pct < 100): ?> · <a href="<?= e(url('account/profile')) ?>">finish it</a><?php endif; ?></small>
  <nav class="acc-nav" aria-label="Account">
    <?php foreach ($nav as $k => [$path, $ic, $label]): ?>
      <a href="<?= e(url($path)) ?>" class="<?= $section === $k ? 'is-active' : '' ?>" <?= $section === $k ? 'aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span><?php if ($k === 'spotlight' && App\Services\CandidateService::isSpotlightLive($me)): ?><em class="chip chip--green chip--sm">Live</em><?php elseif ($k === 'pro' || $k === 'spotlight'): ?><em class="chip chip--orange chip--sm">Pro</em><?php endif; ?></a>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('arrow-right') ?><span>Sign out</span></button></form>
  </nav>
</aside>
