<div class="grid g4" style="margin-bottom:18px">
  <div class="kpi"><b><?= number_format((int) $stats['total']) ?></b><span>Job seekers (<?= (int) $stats['week'] ?> new this week)</span></div>
  <div class="kpi"><b><?= (int) $stats['google'] ?> / <?= (int) $stats['cvs'] ?></b><span>Signed up with Google / uploaded a CV</span></div>
  <div class="kpi kpi--green"><b><?= (int) $stats['spot'] ?></b><span>Live spotlight profiles</span><a href="<?= e(url('candidates')) ?>" target="_blank" rel="noopener">View directory →</a></div>
  <div class="kpi <?= (int) $stats['spot_pending'] ? 'kpi--warn' : '' ?>"><b><?= (int) $stats['spot_pending'] ?></b><span>Spotlight requests awaiting payment</span><a href="<?= e(admin_url('candidates?spotlight=pending_payment')) ?>">Review →</a></div>
</div>
<form class="toolbar" method="get">
  <input class="in grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search name, email, phone, headline, city or skills">
  <select class="in" name="spotlight"><option value="">Any spotlight</option><?php foreach (['active' => 'Spotlight live', 'pending_payment' => 'Awaiting payment', 'paused' => 'Paused', 'expired' => 'Expired', 'none' => 'No spotlight'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['spot'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <select class="in" name="state"><option value="">Any account</option><?php foreach (['active' => 'Active', 'inactive' => 'Deactivated', 'unverified' => 'Email not verified', 'with_cv' => 'Has a CV'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['state'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
  <a class="btn" href="<?= e(admin_url('candidates?' . http_build_query(array_filter(['q' => $f['q'], 'spotlight' => $f['spot'], 'state' => $f['state']]) + ['export' => 1]))) ?>"><?= icon('arrow-down') ?> Export CSV</a>
</form>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Job seeker</th><th>Profile</th><th>Activity</th><th>Spotlight</th><th>Account</th><th>Joined</th></tr></thead>
  <tbody><?php foreach ($rows as $c): ?><tr>
    <td><a href="<?= e(admin_url('candidates/' . $c['id'])) ?>"><strong><?= e($c['name']) ?></strong></a><div class="sub"><?= e($c['email']) ?><?= $c['phone'] ? ' · ' . e($c['phone']) : '' ?></div></td>
    <td class="sub" style="max-width:260px"><?= e(str_limit((string) $c['headline'], 70)) ?: '—' ?><div><?= e(trim(($c['city'] ?? '') . ($c['experience_years'] !== null ? ' · ' . (int) $c['experience_years'] . ' yrs' : ''), ' ·')) ?><?= $c['cv_path'] ? ' · <b>CV</b>' : '' ?></div></td>
    <td class="sub"><?= (int) $c['saved_n'] ?> saved · <?= (int) $c['applied_n'] ?> applied<div><?= $c['last_login_at'] ? 'Seen ' . e(time_ago($c['last_login_at'])) : 'Never signed in again' ?></div></td>
    <td><?= a_status($c['spotlight_status']) ?><?= $c['spotlight_until'] && $c['spotlight_status'] !== 'none' ? '<div class="sub">until ' . e(format_date($c['spotlight_until'], 'j M Y')) . '</div>' : '' ?></td>
    <td><?= (int) $c['is_active'] ? a_status('active') : '<span class="st st--red">Deactivated</span>' ?><div class="sub"><?= $c['google_sub'] ? 'Google' : 'Email' ?><?= $c['email_verified_at'] ? ' · verified' : ' · not verified' ?></div></td>
    <td class="sub nowrap"><?= e(format_date($c['created_at'], 'j M Y')) ?></td>
  </tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="6" class="muted">No job seekers yet. Sign-ups from <a href="<?= e(url('register')) ?>" target="_blank">/register</a> and Google appear here.</td></tr><?php endif; ?></tbody>
</table></div>
<?= a_pager($pg) ?>
