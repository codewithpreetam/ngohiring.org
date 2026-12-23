<?php
/**
 * Development Wala's reach, shown to employers (employer page in full, home page compact).
 * Update the figures here when Development Wala's numbers change.
 * @var bool|null $compact
 */
$compact = !empty($compact);
$stats = [
    ['5,00,000+', 'social sector professionals across our network'],
    ['3,00,000+', 'active job seekers in our database'],
    ['1M+', 'impressions a month across all our platforms'],
    ['1,00,000+', 'LinkedIn community members'],
    ['100+', 'organisations supported'],
    ['20+', 'podcasts recorded in 2026 with development sector leaders'],
    ['10+', 'institutional and campus partnerships'],
    ['Global', 'talent network, Asia first'],
];
$points = [
    ['We know the sector', 'We understand programme, field and leadership roles in development work.'],
    ['Screened, not just sourced', 'Every shortlist is assessed for skills, experience and fit with your organisation.'],
    ['With you until joining', 'We coordinate interviews and stay involved until your new hire starts.'],
];
$shown = $compact ? array_slice($stats, 0, 4) : $stats;
$hid = $compact ? 'reach-title-home' : 'reach-title';
?>
<section class="reach" aria-labelledby="<?= $hid ?>">
  <div class="container">
    <div class="reach__head">
      <div>
        <span class="reach__kicker"><i aria-hidden="true"></i>Why Development Wala</span>
        <h2 id="<?= $hid ?>">Our network: a social sector community <em>built for hiring.</em></h2>
      </div>
      <p class="reach__lead">NGO Hiring works with Development Wala. Every opportunity posted on either site reaches this whole community.</p>
    </div>
    <dl class="reach__stats<?= $compact ? ' reach__stats--4' : '' ?>">
      <?php foreach ($shown as [$n, $l]): ?>
        <div class="reach__stat"><dt><?= e($l) ?></dt><dd><?= e($n) ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <div class="reach__free">
      <span class="reach__free-ico"><?= icon('megaphone') ?></span>
      <div>
        <strong>Free promotion for every opportunity</strong>
        <p>All opportunities posted on Development Wala and NGO Hiring are advertised on Development Wala’s platforms <b>for free</b>: the job board, WhatsApp channel, LinkedIn, Instagram and Facebook. Maximum reach means better responses for employers.</p>
      </div>
      <div class="reach__free-cta">
        <a class="btn btn--accent" href="<?= e(url('contact', ['service' => 'advertising'])) ?>"><?= icon('mail') ?> Advertise with us</a>
        <small>Want extra visibility for an opportunity? Contact us.</small>
      </div>
    </div>
    <?php if (!$compact): ?>
      <div class="reach__points">
        <?php foreach ($points as [$t, $d]): ?><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div><?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="reach__more"><a href="<?= e(url('services')) ?>#reach">See all our numbers and employer options <?= icon('arrow-right') ?></a></p>
    <?php endif; ?>
  </div>
</section>
