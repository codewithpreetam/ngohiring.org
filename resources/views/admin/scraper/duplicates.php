<div class="tabs"><?php foreach (['pending' => 'To review', 'merged' => 'Merged', 'dismissed' => 'Not duplicates'] as $k => $l): ?><a href="<?= e(admin_url('duplicates?status=' . $k)) ?>" class="<?= $status === $k ? 'is-active' : '' ?>"><?= $l ?></a><?php endforeach; ?></div>
<p class="muted small">Likely duplicates are flagged when title, organisation and location are very similar. Merging keeps one job, moves its source links to it and archives the other. Merges can be undone.</p>
<?php if ($status === 'pending' && $rows): ?>
<form method="post" action="<?= e(admin_url('duplicates/merge-all')) ?>" data-confirm="Merge all <?= count($rows) ?> pair(s)? For each pair the live job with the fuller description is kept and the other is archived. You can undo each merge under Merged." style="margin:0 0 14px"><?= csrf_field() ?><button class="btn btn--primary" type="submit">Merge all <?= count($rows) ?> duplicate pair(s)</button> <span class="small muted">Keeps the live job with the fuller description in each pair.</span></form>
<?php endif; ?>
<?php foreach ($rows as $d): $reasons = (string) $d['reasons']; ?>
<div class="card">
  <div class="card__head"><h3 style="margin:0">Similarity <?= (int) round((float) $d['score']) ?>%</h3><span class="sub"><?= e($reasons) ?></span></div>
  <div class="grid g2">
    <?php foreach (['a' => $d['job_id'], 'b' => $d['candidate_job_id']] as $k => $jid): ?>
      <div style="border:1px solid var(--line);border-radius:10px;padding:12px">
        <a class="t" href="<?= e(admin_url('jobs/' . $jid . '/edit')) ?>">#<?= (int) $jid ?> <?= e((string) $d[$k . '_title']) ?></a>
        <div class="sub"><?= e((string) $d[$k . '_org']) ?> · <?= e((string) $d[$k . '_city']) ?> · posted <?= e(format_date($d[$k . '_posted'], 'j M Y')) ?></div>
        <div style="margin-top:6px"><?= a_status((string) $d[$k . '_status']) ?></div>
        <?php if ($status === 'pending'): ?><form method="post" action="<?= e(admin_url('duplicates/' . $d['id'])) ?>" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="action" value="merge"><input type="hidden" name="keep" value="<?= (int) $jid ?>"><button class="btn btn--sm btn--primary" type="submit">Keep this one &amp; merge</button></form><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($status === 'pending'): ?><form method="post" action="<?= e(admin_url('duplicates/' . $d['id'])) ?>" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="action" value="dismiss"><button class="btn btn--sm" type="submit">Not duplicates</button></form>
  <?php elseif ($status === 'merged'): ?><form method="post" action="<?= e(admin_url('duplicates/' . $d['id'])) ?>" style="margin-top:10px" data-confirm="Undo this merge?"><?= csrf_field() ?><input type="hidden" name="action" value="undo"><button class="btn btn--sm" type="submit">Undo merge</button></form><?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card muted">Nothing to review. 🎉</div><?php endif; ?>
