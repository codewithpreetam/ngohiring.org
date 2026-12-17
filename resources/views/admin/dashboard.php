<?php use App\Core\Auth; $max = max(1, max(array_column($chart, 'n'))); $catMax = max(1, ...array_map('intval', array_column($byCat, 'n') ?: [1])); ?>
<?php if ($weak): ?><div class="notice notice--error"><?= icon('alert') ?><div><strong>Your password is weak.</strong> Anyone who guesses it controls your website. <a href="<?= e(admin_url('profile')) ?>">Change it now</a> and turn on two-factor authentication.</div></div>
<?php elseif ($no2fa): ?><div class="notice notice--warn"><?= icon('shield') ?><div>Protect your account with two-factor authentication. <a href="<?= e(admin_url('profile?setup2fa=1')) ?>">Set it up</a> (takes 1 minute).</div></div><?php endif; ?>
<?php if ($cron && strtotime($cron) < time() - 14 * 3600): ?><div class="notice notice--warn"><?= icon('alert') ?><div><strong>The scraper missed a scheduled run</strong> — last run <?= e(time_ago($cron)) ?>. Check the cron job in hPanel (Advanced → Cron Jobs). A backup run starts automatically on the next visit to the website.</div></div><?php endif; ?>
<?php if (env('APP_ENV', 'production') !== 'production'): ?><div class="notice notice--warn"><?= icon('alert') ?><div><strong>Search engines are blocked on this copy</strong> — <code>APP_ENV</code> in <code>.env</code> is “<?= e((string) env('APP_ENV')) ?>”, so robots.txt says “Disallow: /” and jobs cannot appear on Google. On the live site set <code>APP_ENV=production</code>.</div></div><?php endif; ?>
<?php if (!$cron): ?><div class="notice notice--info"><?= icon('info') ?><div>The scraper cron has not run on this server yet. Set up the cron job (see <code>docs/DEPLOYMENT.md</code>) or <?php if (Auth::can('scraper.run')): ?><form method="post" action="<?= e(admin_url('scraper/run')) ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn--link" type="submit">run all sources now</button></form><?php else: ?>ask an administrator<?php endif; ?>.</div></div><?php endif; ?>

<?php if (Auth::can('candidates')): ?><div class="dash-export"><div><strong>Users &amp; subscribers</strong><span class="sub">Name, email, mobile, domain of work, interested positions, skills, alerts, newsletter and CV link — one row per person.</span></div><a class="btn btn--primary" href="<?= e(admin_url('export/users.csv')) ?>"><?= icon('download') ?> Export all users (CSV)</a></div><?php endif; ?>
<div class="grid g4" style="margin-bottom:18px">
  <div class="kpi kpi--green"><b><?= number_format($stats['live']) ?></b><span>Live jobs</span><a href="<?= e(admin_url('jobs?status=published')) ?>">Manage →</a></div>
  <div class="kpi"><b><?= number_format($stats['today']) ?></b><span>Jobs added (24h)</span><a href="<?= e(admin_url('jobs')) ?>">Latest →</a></div>
  <div class="kpi <?= $stats['review'] ? 'kpi--warn' : '' ?>"><b><?= number_format($stats['review']) ?></b><span>Drafts / needs review</span><a href="<?= e(admin_url('jobs?status=review')) ?>">Review →</a></div>
  <div class="kpi <?= $stats['expiring'] ? 'kpi--warn' : '' ?>"><b><?= number_format($stats['expiring']) ?></b><span>Closing within 7 days</span><a href="<?= e(admin_url('jobs?flag=expiring')) ?>">View →</a></div>
  <div class="kpi <?= $stats['messages'] ? 'kpi--warn' : '' ?>"><b><?= number_format($stats['messages']) ?></b><span>New messages</span><a href="<?= e(admin_url('messages')) ?>">Inbox →</a></div>
  <div class="kpi"><b><?= number_format($stats['subscribers']) ?></b><span>Newsletter subscribers</span><a href="<?= e(admin_url('newsletter')) ?>">Audience →</a></div>
  <div class="kpi"><b><?= number_format($stats['alerts_active']) ?><small class="muted" style="font-size:.8rem"> + <?= $stats['alerts_pending'] ?> pending</small></b><span>Active paid alerts</span><a href="<?= e(admin_url('alerts')) ?>">Alerts →</a></div>
  <div class="kpi kpi--green"><b><?= e($stats['revenue_month']) ?></b><span>Alert revenue this month</span><a href="<?= e(admin_url('alerts')) ?>">Payments →</a></div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card__head"><h2>Jobs added — last 14 days</h2><span class="muted small"><?= number_format(array_sum(array_column($chart, 'n'))) ?> total</span></div>
    <div class="bars"><?php foreach ($chart as $c): ?><div style="height:<?= max(2, (int) round($c['n'] / $max * 100)) ?>%" title="<?= e($c['d']) ?>: <?= $c['n'] ?>"><?php if ($c['n']): ?><span><?= $c['n'] ?></span><?php endif; ?></div><?php endforeach; ?></div>
    <div class="bars-x"><?php foreach ($chart as $c): ?><span><?= e(date('j', strtotime($c['d']))) ?></span><?php endforeach; ?></div>
  </div>
  <div class="card">
    <div class="card__head"><h2>Live jobs by category</h2><a class="small" href="<?= e(admin_url('categories')) ?>">Rules →</a></div>
    <?php foreach ($byCat as $c): ?><div class="hbar"><span><?= e($c['name']) ?></span><i style="width:<?= (int) round($c['n'] / $catMax * 100) ?>%"></i><b><?= (int) $c['n'] ?></b></div><?php endforeach; ?>
    <?php if (!$byCat): ?><p class="muted">No classified jobs yet.</p><?php endif; ?>
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card__head"><h2>Scraper</h2>
      <div style="display:flex;gap:6px">
        <?php if (Auth::can('scraper.run')): ?><form method="post" action="<?= e(admin_url('scraper/run')) ?>" data-busy="Running sources… this can take a few minutes."><?= csrf_field() ?><button class="btn btn--sm btn--primary" type="submit"><?= icon('rocket') ?> Run all now</button></form><?php endif; ?>
        <a class="btn btn--sm" href="<?= e(admin_url('runs')) ?>">All runs</a>
      </div>
    </div>
    <p class="small muted">Scheduled twice daily (02:00 &amp; 14:00 UTC). Last cron: <strong><?= $cron ? e(format_date($cron, 'j M Y, H:i')) . ' IST' : 'never' ?></strong> · Mail queue: <strong><?= $mailRun ? e(time_ago($mailRun)) : 'never' ?></strong></p>
    <?php if ($failing): ?><div class="notice notice--error"><?= icon('alert') ?><div><strong>Failing sources:</strong> <?php foreach ($failing as $f): ?><a href="<?= e(admin_url('sources/' . $f['id'] . '/edit')) ?>"><?= e($f['name']) ?></a> (<?= (int) $f['consecutive_failures'] ?>×) <?php endforeach; ?></div></div><?php endif; ?>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Run</th><th>Status</th><th>Found</th><th>New</th><th>Invalid</th><th>When</th></tr></thead><tbody>
      <?php foreach ($runs as $r): ?><tr><td><a href="<?= e(admin_url('runs/' . $r['id'])) ?>">#<?= (int) $r['id'] ?></a> <span class="sub"><?= e($r['trigger_type']) ?><?= $r['source_name'] ? ' · ' . e($r['source_name']) : '' ?></span></td><td><?= a_status($r['status']) ?></td><td><?= (int) $r['items_found'] ?></td><td><?= (int) $r['items_published'] ?></td><td><?= (int) $r['items_invalid'] ?></td><td class="sub nowrap"><?= e(time_ago($r['started_at'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$runs): ?><tr><td colspan="6" class="muted">No runs yet.</td></tr><?php endif; ?>
    </tbody></table></div>
    <p class="small" style="margin:10px 0 0"><a href="<?= e(admin_url('duplicates')) ?>"><?= (int) $stats['duplicates'] ?> possible duplicate(s)</a><?php if ($stats['duplicates'] > 0): ?> <form method="post" action="<?= e(admin_url('duplicates/merge-all')) ?>" data-confirm="Merge all <?= (int) $stats['duplicates'] ?> possible duplicate pair(s)? The live job with the fuller description is kept in each pair; each merge can be undone under Duplicates → Merged." style="display:inline"><?= csrf_field() ?><button class="btn btn--sm" type="submit">Merge all</button></form><?php endif; ?> · <a href="<?= e(admin_url('reports')) ?>"><?= (int) $stats['reports'] ?> job report(s)</a></p>
  </div>
  <div class="card">
    <div class="card__head"><h2>Latest messages</h2><a class="small" href="<?= e(admin_url('messages')) ?>">Inbox →</a></div>
    <ul class="list">
      <?php foreach ($messages as $m): ?><li><span><a href="<?= e(admin_url('messages/' . $m['id'])) ?>" class="<?= $m['status'] === 'new' ? 't' : '' ?>"><?= e($m['name']) ?></a> <span class="tag"><?= e(App\Controllers\Admin\InboxController::KINDS[$m['kind']] ?? $m['kind']) ?></span><br><span class="sub muted small"><?= e(str_limit($m['subject'] ?: ($m['service'] ? str_replace('_', ' ', $m['service']) : 'Message'), 60)) ?></span></span><span class="small muted nowrap"><?= e(time_ago($m['created_at'])) ?></span></li><?php endforeach; ?>
      <?php if (!$messages): ?><li class="muted">No messages yet.</li><?php endif; ?>
    </ul>
  </div>
</div>

<div class="card">
  <div class="card__head"><h2>Latest jobs live on the site</h2><span class="muted small"><?= $lastLive ? 'Last new job: ' . e(format_date($lastLive, 'j M Y, H:i')) . ' IST (' . e(time_ago($lastLive)) . ')' : 'No live jobs yet' ?> · <a href="<?= e(admin_url('jobs?sort=live')) ?>">All jobs by live time →</a></span></div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Job</th><th>Live on site (IST)</th><th>Added by</th></tr></thead><tbody>
    <?php foreach ($newLive as $j): ?><tr><td><a href="<?= e(admin_url('jobs/' . $j['id'] . '/edit')) ?>"><?= e(str_limit($j['title'], 70)) ?></a><div class="sub"><?= e($j['org_name']) ?></div></td><td class="nowrap"><?= e(format_date($j['live_at'], 'j M Y, H:i')) ?><div class="sub"><?= e(time_ago($j['live_at'])) ?></div></td><td class="sub"><?= $j['posting_type'] === 'automated' ? 'Scraper' : 'Admin' ?></td></tr><?php endforeach; ?>
    <?php if (!$newLive): ?><tr><td colspan="3" class="muted">No live jobs yet.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card__head"><h2>Most viewed live jobs</h2></div>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Job</th><th>Views</th><th>Apply clicks</th></tr></thead><tbody>
      <?php foreach ($topJobs as $j): ?><tr><td><a href="<?= e(admin_url('jobs/' . $j['id'] . '/edit')) ?>"><?= e(str_limit($j['title'], 60)) ?></a><div class="sub"><?= e($j['org_name']) ?></div></td><td><?= number_format((int) $j['views']) ?></td><td><?= number_format((int) $j['apply_clicks']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </div>
  <div class="card">
    <div class="card__head"><h2>Quick actions</h2></div>
    <div style="display:flex;flex-wrap:wrap;gap:8px">
      <a class="btn" href="<?= e(admin_url('jobs/new')) ?>"><?= icon('briefcase') ?> Post a job</a>
      <a class="btn" href="<?= e(admin_url('opportunities/new?type=fellowship')) ?>"><?= icon('star') ?> Add fellowship</a>
      <a class="btn" href="<?= e(admin_url('opportunities/new?type=grant')) ?>"><?= icon('gift') ?> Add grant</a>
      <a class="btn" href="<?= e(admin_url('posts/new?type=blog')) ?>"><?= icon('pen') ?> Write blog post</a>
      <a class="btn" href="<?= e(admin_url('posts/new?type=news')) ?>"><?= icon('megaphone') ?> Publish news</a>
      <a class="btn" href="<?= e(admin_url('newsletter/campaigns/new')) ?>"><?= icon('mail') ?> New newsletter</a>
      <?php if (Auth::can('sources.manage')): ?><a class="btn" href="<?= e(admin_url('sources/new/edit')) ?>"><?= icon('globe') ?> Add job source</a><?php endif; ?>
      <?php if (Auth::can('ads')): ?><a class="btn" href="<?= e(admin_url('ads')) ?>"><?= icon('target') ?> Manage ads</a><?php endif; ?>
      <?php if (Auth::can('users')): ?><a class="btn" href="<?= e(admin_url('users/new/edit')) ?>"><?= icon('users') ?> Add team member</a><?php endif; ?>
    </div>
    <p class="small muted" style="margin-top:14px">Content: <?= number_format($stats['opps']) ?> published opportunities · <?= number_format($stats['posts']) ?> posts · <?= number_format($stats['clicks_week']) ?> apply clicks on recently updated jobs.</p>
    <?php if (Auth::can('content.delete') && App\Core\DB::val('SELECT (SELECT COUNT(*) FROM jobs WHERE is_demo=1)+(SELECT COUNT(*) FROM posts WHERE is_demo=1)+(SELECT COUNT(*) FROM opportunities WHERE is_demo=1)')): ?>
      <form method="post" action="<?= e(admin_url('tools')) ?>" data-confirm="Delete all sample (demo) jobs, posts and opportunities? Real content is not affected."><?= csrf_field() ?><input type="hidden" name="action" value="delete_demo"><button class="btn btn--sm btn--danger" type="submit">Delete sample content</button></form>
    <?php endif; ?>
  </div>
</div>
