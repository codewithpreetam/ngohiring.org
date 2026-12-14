<?php
/** @var array $job */
$locParts = array_filter([$job['city'] ?? null, ($job['country_code'] ?? '') !== 'IN' ? ($job['country_name'] ?? null) : (($job['city'] ?? null) ? null : ($job['state'] ?? 'India'))]);
$locText = $locParts ? implode(', ', $locParts) : (($job['work_mode'] ?? '') === 'remote' ? 'Remote' : '');
$dl = days_left($job['valid_through'] ?? null);
$sal = salary_text($job);
?>
<article class="job-card<?= !empty($job['is_featured']) ? ' job-card--featured' : '' ?>" data-job-id="<?= (int) $job['id'] ?>">
  <?php if (!empty($job['is_featured'])): ?><span class="badge-feat">Featured</span><?php endif; ?>
  <div class="job-card__top">
    <?= org_logo($job['logo_url'] ?? null, $job['org_name']) ?>
    <div style="min-width:0">
      <h3 class="job-card__title"><a href="<?= e(job_url($job)) ?>"><?= e($job['title']) ?></a></h3>
      <div class="job-card__org"><?= e($job['org_name']) ?><?php if (!empty($job['is_demo'])): ?> <span class="demo-tag">Sample</span><?php endif; ?></div>
    </div>
    <button class="save-btn" type="button" aria-label="Save job" title="Save job" data-save
      data-job='<?= e(json_encode(['id' => (int) $job['id'], 't' => $job['title'], 'o' => $job['org_name'], 'u' => job_url($job), 'l' => $locText], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>'><?= icon('bookmark') ?></button>
  </div>
  <div class="job-card__meta">
    <?php if ($locText): ?><span><?= icon('pin') ?><?= e($locText) ?></span><?php endif; ?>
    <?php if (!empty($job['experience_text'])): ?><span><?= icon('briefcase') ?><?= e($job['experience_text']) ?></span><?php endif; ?>
    <?php if ($sal): ?><span><?= icon(money_icon($job['salary_currency'] ?? 'INR')) ?><?= e($sal) ?></span><?php endif; ?>
  </div>
  <div class="job-card__chips">
    <?php if (!empty($job['work_mode'])): ?><span class="chip chip--sm <?= $job['work_mode'] === 'remote' ? 'chip--green' : ($job['work_mode'] === 'hybrid' ? 'chip--blue' : '') ?>"><?= e(work_mode_label($job['work_mode'])) ?></span><?php endif; ?>
    <?php if (!empty($job['employment_type'])): ?><span class="chip chip--sm"><?= e(employment_label($job['employment_type'])) ?></span><?php endif; ?>
    <?php if (!empty($job['is_urgent'])): ?><span class="chip chip--sm chip--red">Urgent</span><?php endif; ?>
  </div>
  <div class="job-card__foot">
    <span><?= icon('clock') ?> <?= e(time_ago($job['date_posted'] ?? null)) ?></span>
    <?php if ($dl !== null && $dl >= 0): ?><span class="<?= $dl <= 5 ? 'deadline deadline--soon' : 'deadline' ?>"><?= icon('calendar') ?> <?= $dl === 0 ? 'Closes today' : 'Apply by ' . e(format_date($job['valid_through'], 'j M')) ?></span><?php endif; ?>
  </div>
</article>
