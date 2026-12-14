<?php $first = strtok($me['name'], ' '); $pct = (int) $progress['percent']; ?>
<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head">
        <div><span class="kicker">Dashboard</span><h1>Hello, <?= e($first) ?> 👋</h1><p class="muted">Here's what's new for you today.</p></div>
        <a class="btn btn--primary" href="<?= e(url('jobs')) ?>"><?= icon('search') ?> Find jobs</a>
      </header>
      <?php if (!$me['email_verified_at']): ?>
        <div class="notice notice--warn"><?= icon('mail') ?><div>Please confirm your email address — we sent a link to <b><?= e($me['email']) ?></b>.
          <form method="post" action="<?= e(url('account/verify-resend')) ?>" style="display:inline"><?= csrf_field() ?><button class="linklike" type="submit">Resend link</button></form></div></div>
      <?php endif; ?>
      <div class="grid grid-4 acc-stats">
        <a class="stat" href="<?= e(url('account/saved')) ?>"><b><?= (int) $counts['saved'] ?></b><span>Saved jobs</span></a>
        <a class="stat" href="<?= e(url('account/applications')) ?>"><b><?= (int) $counts['applied'] ?></b><span>Applications</span></a>
        <a class="stat" href="<?= e(url('account/alerts')) ?>"><b><?= (int) $counts['alerts'] ?></b><span>Job alerts</span></a>
        <a class="stat" href="<?= e(url('account/pro')) ?>"><b><?= (int) $counts['requests'] ?></b><span>Open Pro requests</span></a>
      </div>
      <?php if ($pct < 100): ?>
      <div class="acc-card acc-complete">
        <div><h2>Complete your profile — <?= $pct ?>%</h2><p class="muted">A complete profile gives you sharper job suggestions and is required for Profile Spotlight.</p>
          <div class="pills"><?php foreach (array_slice($progress['missing'], 0, 6, true) as $label): ?><span class="chip chip--sm"><?= e($label) ?></span><?php endforeach; ?></div></div>
        <a class="btn btn--ghost" href="<?= e(url('account/profile')) ?>">Update profile <?= icon('arrow-right') ?></a>
      </div>
      <?php endif; ?>
      <div class="acc-card">
        <div class="acc-card__head"><h2><?= icon('sparkle') ?> Suggested for you</h2><a href="<?= e(url('account/suggested')) ?>">See all</a></div>
        <?php if (!App\Services\CandidateService::cats($me)): ?><p class="small muted">Tip: choose your cause areas and preferred locations in your <a href="<?= e(url('account/profile')) ?>">profile</a> for better matches.</p><?php endif; ?>
        <?php partial('account/_jobs', ['jobs' => $suggested, 'empty' => 'No suggestions yet — add your preferences to your profile.']); ?>
      </div>
      <div class="acc-card">
        <div class="acc-card__head"><h2><?= icon('bookmark') ?> Recently saved</h2><a href="<?= e(url('account/saved')) ?>">All saved jobs</a></div>
        <?php partial('account/_jobs', ['jobs' => $saved, 'empty' => 'Tap the bookmark on any job to save it here.', 'emptyIcon' => 'bookmark']); ?>
      </div>
      <div class="grid grid-2">
        <a class="acc-promo" href="<?= e(url('account/spotlight')) ?>"><span class="chip chip--orange chip--sm">Pro</span><h3><?= icon('star') ?> Profile Spotlight</h3><p>Get featured on our homepage and candidate directory so NGOs and recruiters can find you.</p></a>
        <a class="acc-promo acc-promo--dark" href="<?= e(url('account/pro')) ?>"><span class="chip chip--sm">Pro</span><h3><?= icon('compass') ?> Mentorship &amp; CV review</h3><p>1:1 mentorship, CV and SOP reviews, mock interviews and career guidance.</p></a>
      </div>
    </div>
  </div>
</section>
