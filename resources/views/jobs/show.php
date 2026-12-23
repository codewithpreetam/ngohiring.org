<?php
use App\Services\Ads;

/** @var array $job */
$sal = salary_text($job);
$salApprox = $sal ? salary_approx($job) : '';
$dl = days_left($job['valid_through']);
$applyHref = ($job['apply_url'] || $job['source_url']) ? url('go/' . (int) $job['id']) : null;
$applyMail = $job['apply_email'] && filter_var($job['apply_email'], FILTER_VALIDATE_EMAIL) ? $job['apply_email'] : null;
$hasFull = $job['full_description_allowed'] && trim(plain_text((string) $job['description'])) !== '';
$share = rawurlencode(job_url($job));
$shareText = rawurlencode($job['title'] . ' at ' . $job['org_name']);
$host = $job['apply_url'] ? (parse_url($job['apply_url'], PHP_URL_HOST) ?: '') : (parse_url((string) $job['source_url'], PHP_URL_HOST) ?: '');
?>
<div class="container">
  <div style="padding-top:20px"><?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?></div>
  <div class="banner-wrap banner-wrap--tight"><?= App\Services\Promotions::carousel() ?></div>
  <div class="detail">
    <div>
      <article>
        <header class="job-head">
          <div class="job-head__org">
            <?= org_logo($org['logo_url'] ?? null, $job['org_name'], 'org-logo--lg') ?>
            <div>
              <?php if ($org): ?><a href="<?= e(url('organisations/' . $org['slug'])) ?>"><?= e($job['org_name']) ?></a><?php if (!empty($org['is_verified'])): ?> <span class="chip chip--sm chip--green"><?= icon('check-circle') ?> Verified</span><?php endif; ?>
              <?php else: ?><strong><?= e($job['org_name']) ?></strong><?php endif; ?>
              <div class="small muted">Posted <?= e(time_ago($job['date_posted'])) ?><?php if ($job['is_demo']): ?> · <span class="demo-tag">Sample listing</span><?php endif; ?></div>
            </div>
          </div>
          <h1><?= e($job['title']) ?></h1>
          <div class="job-card__chips">
            <?php if ($job['work_mode']): ?><span class="chip <?= $job['work_mode'] === 'remote' ? 'chip--green' : '' ?>"><?= e(work_mode_label($job['work_mode'])) ?></span><?php endif; ?>
            <?php if ($job['employment_type']): ?><span class="chip"><?= e(employment_label($job['employment_type'])) ?></span><?php endif; ?>
            <?php if ($job['is_urgent']): ?><span class="chip chip--red">Urgent hiring</span><?php endif; ?>
            <?php foreach ($cats as $c): ?><a class="chip chip--maroon" href="<?= e(url($c['slug'] . '-jobs')) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
          </div>

          <?php if (!$active): ?>
            <div class="notice notice--warn"><?= icon('alert') ?><div><strong>This job is no longer accepting applications.</strong> <?= $job['closed_reason'] && $job['closed_reason'] !== 'Closed by admin' ? e($job['closed_reason']) . '. ' : '' ?>See <a href="#similar">similar open jobs</a> below or <a href="<?= e(url('job-alerts')) ?>">set up an alert</a>.</div></div>
          <?php endif; ?>

          <div class="facts">
            <div class="fact"><?= icon('pin') ?><div><small>Location</small><b><?= e($loc ?: ($job['work_mode'] === 'remote' ? 'Remote' : 'Not specified')) ?></b><?php if (count($locations) > 1): ?><div class="small muted">+<?= count($locations) - 1 ?> more location<?= count($locations) > 2 ? 's' : '' ?></div><?php endif; ?></div></div>
            <?php if ($job['experience_text']): ?><div class="fact"><?= icon('briefcase') ?><div><small>Experience</small><b><?= e($job['experience_text']) ?></b></div></div><?php endif; ?>
            <div class="fact"><?= icon(money_icon($sal ? $job['salary_currency'] : App\Services\Region::currency())) ?><div><small>Salary</small><b><?= e($sal ?: 'Not disclosed') ?></b><?php if ($salApprox): ?><small title="Approximate conversion for comparison only"><?= e($salApprox) ?></small><?php endif; ?></div></div>
            <div class="fact"><?= icon('calendar') ?><div><small>Apply by</small><b><?= $job['valid_through'] ? e(format_date($job['valid_through'], 'j M Y')) : 'Open until filled' ?></b><?php if ($dl !== null && $dl >= 0 && $dl <= 7): ?><div class="small" style="color:var(--red);font-weight:700"><?= $dl === 0 ? 'Closes today' : $dl . ' day' . ($dl === 1 ? '' : 's') . ' left' ?></div><?php endif; ?></div></div>
            <?php if ($job['education']): ?><div class="fact"><?= icon('graduation') ?><div><small>Education</small><b><?= e($job['education']) ?></b></div></div><?php endif; ?>
            <?php if ($job['vacancies']): ?><div class="fact"><?= icon('users') ?><div><small>Openings</small><b><?= (int) $job['vacancies'] ?></b></div></div><?php endif; ?>
          </div>

          <?php if ($active): ?>
          <div class="apply-row">
            <?php if ($applyHref): ?><a class="btn btn--primary btn--lg" href="<?= e($applyHref) ?>" target="_blank" rel="nofollow noopener" data-apply>Apply on <?= e($host ?: 'employer site') ?> <?= icon('external') ?></a><?php endif; ?>
            <?php if ($applyMail): ?><a class="btn btn--ghost btn--lg" href="<?= e(url('go/' . (int) $job['id'], ['m' => 1])) ?>" rel="nofollow"><?= icon('mail') ?> Apply by email</a><?php endif; ?>
            <button class="btn btn--ghost btn--lg save-btn-lg" type="button" data-save data-job='<?= e(json_encode(['id' => (int) $job['id'], 't' => $job['title'], 'o' => $job['org_name'], 'u' => job_url($job), 'l' => $loc], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>'><?= icon('bookmark') ?> <span data-save-label>Save</span></button>
            <?php partial('partials/share-btn', ['url' => job_url($job), 'title' => $job['title'] . ($job['org_name'] ? ' – ' . $job['org_name'] : '')]); ?>
          </div>
          <p class="leaving-note"><?= icon('shield') ?> You will apply on the organisation's own website. Genuine employers never charge application fees.</p>
          <?php endif; ?>
        </header>

        <?= Ads::slot('job_detail_top') ?>

        <div class="prose">
          <?php if ($hasFull): ?>
            <h2>About the role</h2>
            <?= $job['description'] ?>
            <?php if ($job['responsibilities']): ?><h2>Responsibilities</h2><?= $job['responsibilities'] ?><?php endif; ?>
            <?php if ($job['requirements']): ?><h2>Requirements</h2><?= $job['requirements'] ?><?php endif; ?>
            <?php if ($job['qualifications']): ?><h2>Qualifications</h2><?= $job['qualifications'] ?><?php endif; ?>
          <?php else: ?>
            <h2>Job summary</h2>
            <p><?= e($job['summary'] ?: str_limit(plain_text((string) $job['description']), 420)) ?></p>
            <div class="notice notice--info"><?= icon('info') ?><div>This is a summary. Read the <strong>full job description, eligibility and application instructions</strong> on <?= e($job['org_name']) ?>'s website<?php if ($applyHref && $active): ?> — <a href="<?= e($applyHref) ?>" target="_blank" rel="nofollow noopener">view full job description</a><?php endif; ?>.</div></div>
          <?php endif; ?>

          <h3>Job details</h3>
          <ul>
            <li><strong>Organisation:</strong> <?= e($job['org_name']) ?></li>
            <li><strong>Role:</strong> <?= e($job['title']) ?></li>
            <?php if ($locations): ?><li><strong>Location<?= count($locations) > 1 ? 's' : '' ?>:</strong> <?= e(implode('; ', array_map(static fn ($l) => implode(', ', array_filter([$l['city'], $l['state'], $l['country_code']])), $locations))) ?></li><?php endif; ?>
            <?php if ($job['employment_type']): ?><li><strong>Employment type:</strong> <?= e(employment_label($job['employment_type'])) ?></li><?php endif; ?>
            <li><strong>Date posted:</strong> <?= e(format_date($job['date_posted'], 'j F Y')) ?></li>
            <?php if ($job['valid_through']): ?><li><strong>Application deadline:</strong> <?= e(format_date($job['valid_through'], 'j F Y')) ?></li><?php endif; ?>
          </ul>

          <?php if ($sources): ?>
            <p class="small muted" style="margin-top:24px"><?= icon('link') ?> Source: <?php foreach ($sources as $i => $s): ?><?= $i ? ', ' : '' ?><?= e($s['organisation'] ?: $s['name']) ?><?php endforeach; ?>. Listing information is provided by the employer; <?= e(setting('site_name', 'NGO Hiring')) ?> is not the recruiter for this role. Last checked <?= e(format_date($job['last_checked_at'] ?: $job['updated_at'], 'j M Y')) ?>.</p>
          <?php endif; ?>
        </div>

        <?= Ads::slot('job_detail_bottom') ?>

        <div class="side-card" style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
          <div class="share" aria-label="Share this job">
            <a href="https://wa.me/?text=<?= $shareText ?>%20<?= $share ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><?= icon('whatsapp') ?></a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $share ?>" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><?= icon('linkedin') ?></a>
            <a href="https://twitter.com/intent/tweet?text=<?= $shareText ?>&amp;url=<?= $share ?>" target="_blank" rel="noopener" aria-label="Share on X"><?= icon('twitter') ?></a>
            <a href="https://t.me/share/url?url=<?= $share ?>&amp;text=<?= $shareText ?>" target="_blank" rel="noopener" aria-label="Share on Telegram"><?= icon('telegram') ?></a>
            <button type="button" data-copy="<?= e(job_url($job)) ?>" aria-label="Copy link"><?= icon('copy') ?></button>
          </div>
          <details>
            <summary class="small" style="cursor:pointer;color:var(--muted)"><?= icon('flag') ?> Report this job</summary>
            <form method="post" action="<?= e(url('jobs/' . (int) $job['id'] . '/report')) ?>" data-ajax-form style="margin-top:12px;min-width:min(420px,80vw)">
              <?= public_form_guard('report') ?>
              <div class="field"><label for="rr">Reason</label>
                <select class="select" id="rr" name="reason" required>
                  <option value="expired">Job has expired / filled</option><option value="broken_link">Apply link is broken</option>
                  <option value="incorrect">Information is incorrect</option><option value="payment">Asks candidates for money</option>
                  <option value="fake">Looks fake or a scam</option><option value="other">Other</option>
                </select></div>
              <div class="field"><label for="rd">Details (optional)</label><textarea class="textarea" id="rd" name="details" maxlength="2000" style="min-height:80px"></textarea></div>
              <div class="field"><label for="re">Your email (optional)</label><input class="input" type="email" id="re" name="email" maxlength="190"></div>
              <button class="btn btn--sm btn--primary" type="submit">Send report</button>
              <div class="form-msg" role="status" aria-live="polite"></div>
            </form>
          </details>
        </div>
      </article>

      <?php if ($similar): ?>
        <section id="similar" style="margin-top:36px">
          <h2 style="font-size:1.3rem">Similar jobs you may like</h2>
          <div class="list-jobs"><?php foreach ($similar as $s) { partial('partials/job-card', ['job' => $s]); } ?></div>
        </section>
      <?php endif; ?>

      <div class="related-links">
        <div><h3>Explore more</h3><div class="link-cloud">
          <?php if ($job['city_slug']): ?><a href="<?= e(url('jobs-in-' . $job['city_slug'])) ?>">NGO jobs in <?= e($job['city']) ?></a><?php endif; ?>
          <?php if ($job['state_slug'] && $job['state'] !== $job['city']): ?><a href="<?= e(url('jobs-in-' . $job['state_slug'])) ?>">Jobs in <?= e($job['state']) ?></a><?php endif; ?>
          <?php foreach ($cats as $c): ?><a href="<?= e(url($c['slug'] . '-jobs')) ?>"><?= e($c['name']) ?> jobs</a><?php if ($job['city_slug']): ?><a href="<?= e(url($c['slug'] . '-jobs-in-' . $job['city_slug'])) ?>"><?= e($c['name']) ?> jobs in <?= e($job['city']) ?></a><?php endif; ?><?php endforeach; ?>
          <?php if ($org): ?><a href="<?= e(url('organisations/' . $org['slug'])) ?>">All jobs at <?= e($org['name']) ?></a><?php endif; ?>
          <?php if ($job['work_mode'] === 'remote'): ?><a href="<?= e(url('remote-ngo-jobs')) ?>">Remote NGO jobs</a><?php endif; ?>
        </div></div>
      </div>
    </div>

    <aside>
      <div class="side-sticky">
        <?php if ($org): ?>
        <div class="side-card">
          <div style="display:flex;gap:12px;align-items:center;margin-bottom:10px"><?= org_logo($org['logo_url'], $org['name']) ?><div><h3 style="margin:0"><?= e($org['name']) ?></h3><?php if ($org['org_type']): ?><span class="small muted"><?= e($org['org_type']) ?></span><?php endif; ?></div></div>
          <?php if ($org['description']): ?><p class="small muted"><?= e(str_limit(plain_text($org['description']), 220)) ?></p><?php endif; ?>
          <a class="link-arrow small" href="<?= e(url('organisations/' . $org['slug'])) ?>">View organisation &amp; jobs <?= icon('arrow-right') ?></a>
        </div>
        <?php endif; ?>
        <?= App\Services\Promotions::render('sidebar') ?>
        <?= Ads::slot('sidebar') ?>
        <div class="side-card side-card--cta">
          <h3><?= icon('file') ?> Is your CV ready?</h3>
          <p style="color:#f1ddd5" class="small">Get a CV review, SOP guidance or 1:1 mentorship from development sector experts.</p>
          <a class="btn btn--accent btn--block" href="<?= e(url('career-services')) ?>">Career services</a>
        </div>
        <div class="side-card">
          <h3><?= icon('bell') ?> Never miss a job like this</h3>
          <p class="small muted">Get similar jobs by email — daily, weekly or monthly.</p>
          <a class="btn btn--ghost btn--block" href="<?= e(url('job-alerts')) ?>">Create job alert</a>
        </div>
        <?php $waUrl = social_links()['whatsapp'] ?? ''; if ($waUrl !== ''): ?><div class="side-card side-wa">
          <h3><?= icon('whatsapp') ?> Jobs on WhatsApp</h3>
          <p class="small muted">Follow the Development Wala channel for new roles, fellowships and internships as they come in.</p>
          <a class="btn btn--wa btn--block" href="<?= e($waUrl) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Join the channel</a>
        </div><?php endif; ?>
      </div>
    </aside>
  </div>
</div>
<?php if ($active && ($applyHref || $applyMail)): ?>
<div class="mobile-apply" data-mobile-apply>
  <button class="btn btn--ghost" type="button" data-save data-job='<?= e(json_encode(['id' => (int) $job['id'], 't' => $job['title'], 'o' => $job['org_name'], 'u' => job_url($job), 'l' => $loc], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>' aria-label="Save job"><?= icon('bookmark') ?></button>
  <a class="btn btn--primary" href="<?= e($applyHref ?: url('go/' . (int) $job['id'], ['m' => 1])) ?>" <?= $applyHref ? 'target="_blank" rel="nofollow noopener"' : 'rel="nofollow"' ?>>Apply now <?= icon('external') ?></a>
</div>
<?php endif; ?>
