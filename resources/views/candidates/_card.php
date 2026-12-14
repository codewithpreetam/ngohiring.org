<?php /** @var array $c */ ?>
<article class="cand-card">
  <span class="cand-badge"><?= icon('star') ?> Spotlight</span>
  <div class="cand-card__top">
    <?php if ($c['photo_url']): ?><img class="acc-photo acc-photo--md" src="<?= e($c['photo_url']) ?>" alt="" width="60" height="60" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="acc-photo acc-photo--md acc-photo--i" style="--h:<?= avatar_hue($c['name']) ?>"><?= e(initials($c['name'])) ?></span><?php endif; ?>
    <div style="min-width:0">
      <h3><a href="<?= e(url('candidates/' . $c['slug'])) ?>"><?= e($c['name']) ?></a></h3>
      <p class="cand-head"><?= e((string) $c['headline']) ?></p>
    </div>
  </div>
  <div class="cand-meta">
    <?php if ($c['city']): ?><span><?= icon('pin') ?><?= e($c['city']) ?></span><?php endif; ?>
    <?php if ($c['experience_years'] !== null): ?><span><?= icon('briefcase') ?><?= (int) $c['experience_years'] === 0 ? 'Fresher' : (int) $c['experience_years'] . '+ yrs' ?></span><?php endif; ?>
    <?php if ((int) $c['open_to_work']): ?><span class="chip chip--green chip--sm">Open to work</span><?php endif; ?>
  </div>
  <?php $sk = array_slice(array_filter(array_map('trim', explode(',', (string) $c['skills']))), 0, 4); if ($sk): ?>
    <div class="cand-skills"><?php foreach ($sk as $s): ?><span class="chip chip--sm"><?= e($s) ?></span><?php endforeach; ?></div>
  <?php endif; ?>
  <a class="btn btn--ghost btn--sm btn--block" href="<?= e(url('candidates/' . $c['slug'])) ?>">View profile</a>
</article>
