<?php
/** List of compact job rows used across the dashboard. $jobs, $empty, optional $showDate ('saved'|'applied'), $savedIds */
use App\Services\JobQuery;
?>
<?php if (!$jobs): ?>
  <div class="empty"><?= icon($emptyIcon ?? 'briefcase') ?><p><?= $empty ?></p><a class="btn btn--primary btn--sm" href="<?= e(url('jobs')) ?>">Browse jobs</a></div>
<?php else: ?>
<div class="acc-jobs">
  <?php foreach ($jobs as $job):
      $live = in_array($job['status'] ?? 'published', ['published'], true) && (!$job['valid_through'] || strtotime($job['valid_through'] . ' UTC') >= time());
      $loc = trim((string) ($job['city'] ?? ''), ', ') ?: (($job['work_mode'] ?? '') === 'remote' ? 'Remote' : (string) ($job['state'] ?? ''));
  ?>
  <article class="acc-job <?= $live ? '' : 'is-closed' ?>">
    <?= org_logo($job['logo_url'] ?? null, $job['org_name']) ?>
    <div class="acc-job__body">
      <a class="acc-job__title" href="<?= e(job_url($job)) ?>"><?= e($job['title']) ?></a>
      <div class="acc-job__meta"><span><?= e($job['org_name']) ?></span><?php if ($loc): ?><span><?= icon('pin') ?><?= e($loc) ?></span><?php endif; ?>
        <?php if (!empty($job['_applied_at'])): ?><span><?= icon('check') ?>Applied <?= e(time_ago($job['_applied_at'])) ?></span>
        <?php elseif ($job['valid_through'] && $live): ?><span><?= icon('calendar') ?>Apply by <?= e(format_date($job['valid_through'], 'j M')) ?></span><?php endif; ?>
        <?php if (!$live): ?><span class="chip chip--red chip--sm">Closed</span><?php endif; ?>
        <?php if (!empty($job['_match']) && $job['_match'] >= 6): ?><span class="chip chip--green chip--sm">Strong match</span><?php endif; ?>
      </div>
    </div>
    <div class="acc-job__act">
      <button class="save-btn" type="button" aria-label="Save job" title="Save job" data-save data-job='<?= e(json_encode(['id' => (int) $job['id'], 't' => $job['title'], 'o' => $job['org_name'], 'u' => job_url($job), 'l' => $loc], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>'><?= icon('bookmark') ?></button>
      <?php if ($live): ?><a class="btn btn--primary btn--sm" href="<?= e(job_url($job)) ?>">View</a><?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
