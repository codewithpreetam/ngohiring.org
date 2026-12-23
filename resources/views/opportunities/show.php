<?php use App\Services\Ads;
$dl = days_left($o['deadline']);
$fund = $o['funding_amount'] ? money($o['funding_amount'], $o['currency'] ?: 'INR') : null;
$applyHref = $o['apply_url'] && preg_match('#^https?://#i', $o['apply_url']) ? $o['apply_url'] : null;
$share = rawurlencode(url($meta['path'] . '/' . $o['slug']));
$sections = ['description' => 'Overview', 'eligibility' => 'Eligibility', 'benefits' => 'Benefits', 'beneficiaries' => 'Who can benefit'];
?>
<div class="container">
  <div style="padding-top:20px"><?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?></div>
  <div class="banner-wrap banner-wrap--tight"><?= App\Services\Promotions::carousel() ?></div>
  <div class="detail">
    <article>
      <header class="job-head">
        <span class="opp-card__type"><?= e($meta['single']) ?><?= $o['category_name'] ? ' · ' . e($o['category_name']) : '' ?><?php if ($o['is_demo']): ?> <span class="demo-tag">Sample</span><?php endif; ?></span>
        <h1><?= e($o['title']) ?></h1>
        <?php if ($o['provider']): ?><div class="opp-by"><?= org_logo(App\Services\Logos\Logos::forOpportunity($o) ?: null, (string) $o['provider'], 'org-logo--md') ?><p class="muted" style="margin:0">by <?php $oSlug = !empty($o['organisation_id']) ? App\Core\DB::val('SELECT slug FROM organisations WHERE id = ?', [$o['organisation_id']]) : null; ?><?php if ($oSlug): ?><a href="<?= e(url('organisations/' . $oSlug)) ?>"><strong><?= e($o['provider']) ?></strong></a><?php else: ?><strong><?= e($o['provider']) ?></strong><?php endif; ?></p></div><?php endif; ?>
        <?php if (!$open): ?><div class="notice notice--warn"><?= icon('alert') ?><div><strong>Applications for this <?= e(strtolower($meta['single'])) ?> are closed.</strong> Browse <a href="<?= e(url($meta['path'])) ?>">open <?= e(str_replace('rfps', 'RFPs', strtolower($meta['label']))) ?></a>.</div></div><?php endif; ?>
        <div class="facts">
          <div class="fact"><?= icon('calendar') ?><div><small><?= $o['type'] === 'event' ? 'Register by' : 'Deadline' ?></small><b><?= $o['deadline'] ? e(format_date($o['deadline'], 'j M Y')) : 'Rolling / not stated' ?></b><?php if ($dl !== null && $dl >= 0 && $dl <= 14): ?><div class="small" style="color:var(--red);font-weight:700"><?= $dl ?> day<?= $dl === 1 ? '' : 's' ?> left</div><?php endif; ?></div></div>
          <?php if ($o['type'] === 'event' && !empty($o['event_start'])): ?><div class="fact"><?= icon('calendar') ?><div><small>Dates</small><b><?= e(event_dates($o['event_start'], $o['event_end'])) ?></b></div></div><?php endif; ?>
          <?php if (!empty($o['event_mode'])): ?><div class="fact"><?= icon('video') ?><div><small>Format</small><b><?= e(ucfirst($o['event_mode'])) ?></b></div></div><?php endif; ?>
          <?php if ($fund): ?><div class="fact"><?= icon(money_icon($o['currency'] ?? 'INR')) ?><div><small>Funding / award</small><b><?= e($fund) ?></b></div></div><?php endif; ?>
          <?php if ($o['location']): ?><div class="fact"><?= icon('pin') ?><div><small>Location</small><b><?= e($o['location']) ?></b></div></div><?php endif; ?>
          <?php if (!empty($o['notice_type'])): ?><div class="fact"><?= icon('file') ?><div><small>Notice</small><b><?= e($o['notice_type']) ?></b></div></div><?php endif; ?>
          <?php if (!empty($o['reference_no'])): ?><div class="fact"><?= icon('id') ?><div><small>Reference</small><b style="overflow-wrap:anywhere"><?= e($o['reference_no']) ?></b></div></div><?php endif; ?>
          <?php if (!empty($o['procurement_method'])): ?><div class="fact"><?= icon('scale') ?><div><small>Method</small><b><?= e($o['procurement_method']) ?></b></div></div><?php endif; ?>
          <?php if ($o['opening_date']): ?><div class="fact"><?= icon('clock') ?><div><small>Opens</small><b><?= e(format_date($o['opening_date'], 'j M Y')) ?></b></div></div><?php endif; ?>
        </div>
        <?php if ($open && $applyHref): ?>
          <div class="apply-row"><a class="btn btn--primary btn--lg" href="<?= e($applyHref) ?>" target="_blank" rel="nofollow noopener"><?= $o['type'] === 'tender' ? 'Official notice &amp; documents' : ($o['type'] === 'event' ? 'Register / event website' : 'Apply / official website') ?> <?= icon('external') ?></a>
            <?php partial('partials/share-btn', ['url' => url($meta['path'] . '/' . $o['slug']), 'title' => $o['title']]); ?></div>
          <p class="leaving-note"><?= icon('shield') ?> Always verify details on the official website. Never pay anyone to apply.</p>
        <?php else: ?>
          <div class="apply-row"><?php partial('partials/share-btn', ['url' => url($meta['path'] . '/' . $o['slug']), 'title' => $o['title']]); ?></div>
        <?php endif; ?>
      </header>
      <?= Ads::slot('job_detail_top') ?>
      <div class="prose">
        <?php if ($o['overview']): ?><p class="lead" style="font-size:1.1rem"><?= e($o['overview']) ?></p><?php endif; ?>
        <?php foreach ($sections as $k => $h): if (trim(plain_text((string) $o[$k])) === '') continue; ?>
          <h2><?= e($h) ?></h2><?= $o[$k] ?>
        <?php endforeach; ?>
        <?php if ($o['source_url']): ?><p class="small muted">Source: <a href="<?= e($o['source_url']) ?>" target="_blank" rel="nofollow noopener"><?= e(parse_url($o['source_url'], PHP_URL_HOST) ?: 'official website') ?></a>. Last reviewed <?= e(format_date($o['review_date'] ?: $o['updated_at'], 'j M Y')) ?>.</p><?php endif; ?>
        <?php if ($tags): ?><div class="link-cloud" style="margin-top:16px"><?php foreach ($tags as $t): ?><span class="chip chip--sm">#<?= e($t['name']) ?></span><?php endforeach; ?></div><?php endif; ?>
      </div>
      <?= Ads::slot('job_detail_bottom') ?>
      <div class="share" style="margin-top:18px">
        <a href="https://wa.me/?text=<?= rawurlencode($o['title']) ?>%20<?= $share ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><?= icon('whatsapp') ?></a>
        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $share ?>" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><?= icon('linkedin') ?></a>
        <button type="button" data-copy="<?= e(url($meta['path'] . '/' . $o['slug'])) ?>" aria-label="Copy link"><?= icon('copy') ?></button>
      </div>
      <?php if ($related): ?>
        <h2 style="font-size:1.3rem;margin-top:36px">More <?= e(str_replace('rfps', 'RFPs', strtolower($meta['label']))) ?></h2>
        <div class="grid grid-2"><?php foreach ($related as $r) { partial('opportunities/card', ['o' => $r]); } ?></div>
      <?php endif; ?>
    </article>
    <aside><div class="side-sticky">
      <?= App\Services\Promotions::render('sidebar') ?>
      <?= Ads::slot('sidebar') ?>
      <?php if ($o['type'] === 'tender'): ?>
      <div class="side-card side-card--cta">
        <h3><?= icon('briefcase') ?> Issuing a tender or RFP?</h3>
        <p class="small" style="color:#f1ddd5">Post it free on Development Wala and it appears here too, promoted across Development Wala's channels.</p>
        <a class="btn btn--accent btn--block" href="https://developmentwala.org/dashboard/employer/post" target="_blank" rel="noopener">Post an RFP free</a>
      </div>
      <div class="side-card"><h3 style="font-size:1rem"><?= icon('briefcase') ?> Working as a consultant?</h3><p class="small muted">See individual consultancy assignments from NGOs and UN agencies.</p><a class="btn btn--ghost btn--sm btn--block" href="<?= e(url('contract-ngo-jobs')) ?>">Consultancy jobs</a></div>
      <?php elseif ($o['type'] === 'event'): ?>
      <div class="side-card side-card--cta">
        <h3><?= icon('calendar') ?> Hosting a social sector event?</h3>
        <p class="small" style="color:#f1ddd5">List your conference, webinar or training free on Development Wala and it appears here too.</p>
        <a class="btn btn--accent btn--block" href="https://developmentwala.org/dashboard/employer/post" target="_blank" rel="noopener">List an event free</a>
      </div>
      <?php else: ?>
      <div class="side-card side-card--cta">
        <h3><?= icon('pen') ?> Need help with your application?</h3>
        <p class="small" style="color:#f1ddd5">Get expert SOP and essay guidance for fellowships and scholarships.</p>
        <a class="btn btn--accent btn--block" href="<?= e(url('career-services')) ?>">SOP guidance</a>
      </div>
      <?php endif; ?>
      <div class="side-card"><h3><?= icon('bell') ?> Get <?= e(str_replace('rfps', 'RFPs', strtolower($meta['label']))) ?> by email</h3><p class="small muted">Free weekly email alerts. Stop any time.</p><a class="btn btn--ghost btn--block" href="<?= e(url('job-alerts')) ?>">Create alert</a></div>
    </div></aside>
  </div>
</div>
