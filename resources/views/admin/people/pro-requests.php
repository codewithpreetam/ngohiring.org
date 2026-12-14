<?php use App\Services\CandidateService as CS; ?>
<form class="toolbar" method="get">
  <select class="in" name="status"><option value="">Any status</option><?php foreach (['new' => 'New', 'contacted' => 'Contacted', 'scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <select class="in" name="service"><option value="">Any service</option><?php foreach (CS::PRO_SERVICES as $k => [$l]): ?><option value="<?= $k ?>" <?= $f['service'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
  <a class="btn" href="<?= e(url('pro')) ?>" target="_blank" rel="noopener">View public Pro page</a>
</form>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Job seeker</th><th>Service</th><th>Message</th><th>Status &amp; notes</th></tr></thead>
  <tbody><?php foreach ($rows as $r): ?><tr>
    <td><a href="<?= e(admin_url('candidates/' . $r['candidate_id'])) ?>"><strong><?= e($r['name']) ?></strong></a><div class="sub"><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?= $r['phone'] ? ' · ' . e($r['phone']) : '' ?></div><div class="sub"><?= e(str_limit((string) $r['headline'], 60)) ?></div></td>
    <td><strong><?= e(CS::PRO_SERVICES[$r['service']][0] ?? $r['service']) ?></strong><div class="sub"><?= e(time_ago($r['created_at'])) ?><?= $r['preferred_time'] ? ' · best time: ' . e($r['preferred_time']) : '' ?></div></td>
    <td class="sub" style="max-width:320px;white-space:pre-line"><?= e((string) $r['message']) ?: '—' ?></td>
    <td><form method="post" action="<?= e(admin_url('pro-requests/' . $r['id'])) ?>" style="display:grid;gap:6px;min-width:220px"><?= csrf_field() ?>
      <select class="in" name="status"><?php foreach (['new', 'contacted', 'scheduled', 'completed', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
      <textarea class="in" name="admin_notes" rows="2" placeholder="Notes: fee agreed, call date…"><?= e((string) $r['admin_notes']) ?></textarea>
      <button class="btn btn--sm" type="submit">Save</button></form></td>
  </tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="4" class="muted">No Pro requests yet. Job seekers send them from Dashboard › Pro features.</td></tr><?php endif; ?></tbody>
</table></div>
<?= a_pager($pg) ?>
