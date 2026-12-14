<?php
$skills = array_filter(array_map('trim', explode(',', (string) $c['skills'])));
$langs = array_filter(array_map('trim', explode(',', (string) $c['languages'])));
$canSee = $viewer !== null;
$next = '/candidates/' . $c['slug'];
?>
<section class="section">
  <div class="container" style="max-width:980px">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <?php if ($preview): ?><div class="notice notice--warn" style="margin-top:14px"><?= icon('info') ?><div>Preview — this profile is not publicly visible right now<?= $isOwner ? '. <a href="' . e(url('account/spotlight')) . '">Activate Profile Spotlight</a>' : '' ?>.</div></div><?php endif; ?>
    <div class="cand-profile">
      <div class="cand-profile__main">
        <div class="cand-hero">
          <?php if ($c['photo_url']): ?><img class="acc-photo acc-photo--xl" src="<?= e($c['photo_url']) ?>" alt="<?= e($c['name']) ?>" width="112" height="112" referrerpolicy="no-referrer"><?php else: ?><span class="acc-photo acc-photo--xl acc-photo--i" style="--h:<?= avatar_hue($c['name']) ?>"><?= e(initials($c['name'])) ?></span><?php endif; ?>
          <div>
            <span class="cand-badge cand-badge--inline"><?= icon('star') ?> Spotlight candidate</span>
            <h1><?= e($c['name']) ?></h1>
            <?php if ($c['headline']): ?><p class="lead" style="margin:4px 0 0"><?= e($c['headline']) ?></p><?php endif; ?>
            <div class="cand-meta" style="margin-top:10px">
              <?php if ($c['city']): ?><span><?= icon('pin') ?><?= e($c['city'] . ($c['state'] ? ', ' . $c['state'] : '')) ?></span><?php endif; ?>
              <?php if ($c['experience_years'] !== null): ?><span><?= icon('briefcase') ?><?= (int) $c['experience_years'] === 0 ? 'Fresher' : (int) $c['experience_years'] . ' years experience' ?></span><?php endif; ?>
              <?php if ((int) $c['open_to_work']): ?><span class="chip chip--green chip--sm">Open to work</span><?php endif; ?>
            </div>
          </div>
        </div>
        <?php if ($c['bio']): ?><div class="acc-card"><h2>About</h2><p style="white-space:pre-line"><?= e($c['bio']) ?></p></div><?php endif; ?>
        <div class="acc-card">
          <h2>Experience &amp; education</h2>
          <dl class="cand-dl">
            <?php if ($c['job_title']): ?><dt>Current / last role</dt><dd><?= e($c['job_title']) ?><?= $c['employer'] ? ' · ' . e($c['employer']) : '' ?></dd><?php endif; ?>
            <?php if ($c['education']): ?><dt>Education</dt><dd><?= e($c['education']) ?></dd><?php endif; ?>
            <?php if ($catNames): ?><dt>Cause areas</dt><dd><?= e(implode(', ', $catNames)) ?></dd><?php endif; ?>
            <?php if ($c['preferred_locations']): ?><dt>Open to locations</dt><dd><?= e($c['preferred_locations']) ?></dd><?php endif; ?>
            <?php if ($c['work_modes']): ?><dt>Work mode</dt><dd><?= e(implode(', ', array_map('work_mode_label', explode(',', $c['work_modes'])))) ?></dd><?php endif; ?>
            <?php if ($langs): ?><dt>Languages</dt><dd><?= e(implode(', ', $langs)) ?></dd><?php endif; ?>
          </dl>
          <?php if ($skills): ?><h3 style="margin-top:18px">Skills</h3><div class="cand-skills"><?php foreach ($skills as $s): ?><span class="chip"><?= e($s) ?></span><?php endforeach; ?></div><?php endif; ?>
        </div>
      </div>
      <aside class="cand-contact acc-card">
        <h2>Contact &amp; CV</h2>
        <?php if ($canSee): ?>
          <ul class="cand-links">
            <li><?= icon('mail') ?><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></li>
            <?php if ($c['phone']): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $c['phone'])) ?>"><?= e($c['phone']) ?></a></li><?php endif; ?>
            <?php if ($c['linkedin_url']): ?><li><?= icon('linkedin') ?><a href="<?= e($c['linkedin_url']) ?>" target="_blank" rel="noopener nofollow">LinkedIn profile</a></li><?php endif; ?>
            <?php if ($c['portfolio_url']): ?><li><?= icon('globe') ?><a href="<?= e($c['portfolio_url']) ?>" target="_blank" rel="noopener nofollow ugc">Portfolio</a></li><?php endif; ?>
          </ul>
          <?php if ($c['cv_path']): ?><a class="btn btn--primary btn--block" href="<?= e(url('candidates/' . $c['slug'] . '/cv')) ?>" target="_blank" rel="noopener nofollow"><?= icon('file') ?> View CV</a><?php endif; ?>
          <p class="tiny muted" style="margin-top:12px">Please contact candidates only about genuine opportunities. Misuse can be <a href="<?= e(url('report', ['url' => url('candidates/' . $c['slug'])])) ?>">reported</a>.</p>
        <?php else: ?>
          <ul class="cand-links cand-links--locked">
            <li><?= icon('mail') ?><span>••••••••@••••.com</span></li>
            <li><?= icon('phone') ?><span>+91 ••••• •••••</span></li>
            <li><?= icon('file') ?><span>CV available</span></li>
          </ul>
          <a class="btn btn--primary btn--block" href="<?= e(url('login', ['next' => $next])) ?>"><?= icon('shield') ?> Sign in to view contact &amp; CV</a>
          <p class="tiny muted center" style="margin-top:10px">Free for recruiters and organisations. <a href="<?= e(url('register', ['next' => $next])) ?>">Create an account</a></p>
        <?php endif; ?>
      </aside>
    </div>
    <div class="spot-cta panel-maroon">
      <div><span class="kicker">Hiring?</span><h2>Let us find your next team member</h2><p>We offer end-to-end recruitment for NGOs, foundations and CSR teams.</p></div>
      <a class="btn btn--light btn--lg" href="<?= e(url('services')) ?>">Recruitment services</a>
    </div>
  </div>
</section>
