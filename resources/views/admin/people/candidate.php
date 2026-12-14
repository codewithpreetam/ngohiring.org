<?php use App\Services\CandidateService as CS; $live = CS::isSpotlightLive($c); ?>
<p><a href="<?= e(admin_url('candidates')) ?>">← All job seekers</a></p>
<div class="split">
  <div>
    <div class="card">
      <div class="card__head"><h2><?= e($c['name']) ?></h2><?= (int) $c['is_active'] ? a_status('active') : '<span class="st st--red">Deactivated</span>' ?></div>
      <table class="tbl"><tbody>
        <tr><th>Email</th><td><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a> <?= $c['email_verified_at'] ? '<span class="sub">verified</span>' : '<span class="sub">not verified</span>' ?></td></tr>
        <tr><th>Phone</th><td><?= e((string) $c['phone']) ?: '—' ?></td></tr>
        <tr><th>Sign-in</th><td><?= $c['google_sub'] ? 'Google' : '' ?><?= $c['google_sub'] && $c['password_hash'] ? ' + ' : '' ?><?= $c['password_hash'] ? 'Email &amp; password' : '' ?> · last seen <?= $c['last_login_at'] ? e(time_ago($c['last_login_at'])) : '—' ?></td></tr>
        <tr><th>Headline</th><td><?= e((string) $c['headline']) ?: '—' ?></td></tr>
        <tr><th>Role</th><td><?= e(trim($c['job_title'] . ($c['employer'] ? ' · ' . $c['employer'] : ''))) ?: '—' ?></td></tr>
        <tr><th>Location</th><td><?= e(trim($c['city'] . ($c['state'] ? ', ' . $c['state'] : ''))) ?: '—' ?> · prefers <?= e((string) $c['preferred_locations']) ?: 'any' ?></td></tr>
        <tr><th>Experience</th><td><?= $c['experience_years'] !== null ? (int) $c['experience_years'] . ' years' : '—' ?> · <?= e((string) $c['education']) ?></td></tr>
        <tr><th>Cause areas</th><td><?= e(str_replace(',', ', ', (string) $c['preferred_categories'])) ?: '—' ?></td></tr>
        <tr><th>Skills</th><td><?= e((string) $c['skills']) ?: '—' ?></td></tr>
        <tr><th>Links</th><td><?php if ($c['linkedin_url']): ?><a href="<?= e($c['linkedin_url']) ?>" target="_blank" rel="noopener">LinkedIn</a> <?php endif; ?><?php if ($c['portfolio_url']): ?><a href="<?= e($c['portfolio_url']) ?>" target="_blank" rel="noopener">Portfolio</a><?php endif; ?></td></tr>
        <tr><th>CV</th><td><?= $c['cv_path'] ? '<a href="' . e(admin_url('candidates/' . $c['id'] . '/cv')) . '" target="_blank">' . e((string) $c['cv_name']) . '</a> <span class="sub">' . e(time_ago($c['cv_uploaded_at'])) . '</span>' : '—' ?></td></tr>
        <tr><th>Newsletter</th><td><?= (int) $c['marketing_opt_in'] ? 'Subscribed' : 'No' ?></td></tr>
        <tr><th>Joined</th><td><?= e(format_date($c['created_at'], 'j M Y H:i')) ?> IST</td></tr>
      </tbody></table>
      <?php if ($c['bio']): ?><h3>About</h3><p style="white-space:pre-line"><?= e($c['bio']) ?></p><?php endif; ?>
    </div>
    <div class="card"><h2>Saved jobs (<?= count($saved) ?>)</h2>
      <?php if ($saved): ?><ul class="list"><?php foreach ($saved as $j): ?><li><a href="<?= e(job_url($j)) ?>" target="_blank"><?= e($j['title']) ?></a> <span class="sub">· <?= e($j['org_name']) ?></span></li><?php endforeach; ?></ul><?php else: ?><p class="muted small">None.</p><?php endif; ?></div>
    <div class="card"><h2>Applications (<?= count($applied) ?>)</h2>
      <?php if ($applied): ?><ul class="list"><?php foreach ($applied as $j): ?><li><a href="<?= e(job_url($j)) ?>" target="_blank"><?= e($j['title']) ?></a> <span class="sub">· <?= e($j['org_name']) ?> · <?= e(time_ago($j['_applied_at'])) ?></span></li><?php endforeach; ?></ul><?php else: ?><p class="muted small">None.</p><?php endif; ?></div>
    <?php if ($requests): ?><div class="card"><h2>Pro requests</h2><ul class="list"><?php foreach ($requests as $r): ?><li><?= e(CS::PRO_SERVICES[$r['service']][0] ?? $r['service']) ?> <?= a_status($r['status']) ?> <span class="sub"><?= e(time_ago($r['created_at'])) ?></span></li><?php endforeach; ?></ul><a class="small" href="<?= e(admin_url('pro-requests')) ?>">Manage Pro requests →</a></div><?php endif; ?>
    <?php if ($alerts): ?><div class="card"><h2>Job alerts</h2><ul class="list"><?php foreach ($alerts as $a): ?><li><?= e(ucfirst($a['plan'])) ?> · <?= a_status($a['status']) ?> <span class="sub"><?= $a['expires_at'] ? 'until ' . e(format_date($a['expires_at'], 'j M Y')) : '' ?></span></li><?php endforeach; ?></ul><a class="small" href="<?= e(admin_url('alerts?q=' . rawurlencode($c['email']))) ?>">Manage in Job alerts →</a></div><?php endif; ?>
  </div>
  <div>
    <div class="card">
      <h2>Profile Spotlight</h2>
      <p><?= a_status($c['spotlight_status']) ?> <?php if ($c['spotlight_until']): ?><span class="sub"><?= strtotime($c['spotlight_until'] . ' UTC') > time() ? 'until' : 'ended' ?> <?= e(format_date($c['spotlight_until'], 'j M Y')) ?> · <?= (int) $c['spotlight_views'] ?> views</span><?php endif; ?></p>
      <?php if ($c['slug']): ?><p class="small"><a href="<?= e(url('candidates/' . $c['slug'])) ?>" target="_blank" rel="noopener">Open public profile →</a></p><?php endif; ?>
      <form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>" data-confirm="Activate / extend the spotlight for this person?">
        <?= csrf_field() ?><input type="hidden" name="action" value="spotlight_activate">
        <?= a_input('days', 'Days to add', CS::spotlightDays(), ['type' => 'number', 'min' => 1, 'max' => 365]) ?>
        <?= a_input('record_payment', 'Record a manual payment (UPI / bank transfer)', 1, ['type' => 'checkbox']) ?>
        <div class="row"><?= a_input('amount', 'Amount', CS::spotlightPrice('INR'), ['type' => 'number', 'step' => '0.01']) ?><?= a_input('currency', 'Currency', 'INR', ['type' => 'select', 'options' => ['INR' => '₹ INR', 'USD' => '$ USD']]) ?><?= a_input('note', 'Payment reference', '', ['placeholder' => 'UPI ref…']) ?></div>
        <?= a_input('notify', 'Email the job seeker that they are live', 1, ['type' => 'checkbox']) ?>
        <button class="btn btn--primary" type="submit"><?= icon('star') ?> <?= $live ? 'Extend spotlight' : 'Activate spotlight' ?></button>
      </form>
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:12px">
        <?php if ($c['spotlight_status'] === 'active'): ?><form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="spotlight_pause"><button class="btn btn--sm" type="submit">Pause</button></form><?php endif; ?>
        <?php if ($c['spotlight_status'] === 'paused'): ?><form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="spotlight_resume"><button class="btn btn--sm" type="submit">Resume</button></form><?php endif; ?>
        <?php if (in_array($c['spotlight_status'], ['active', 'paused', 'pending_payment'], true)): ?><form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>" data-confirm="End the spotlight now?"><?= csrf_field() ?><input type="hidden" name="action" value="spotlight_end"><button class="btn btn--sm btn--danger" type="submit">End spotlight</button></form><?php endif; ?>
      </div>
      <?php if ($payments): ?><h3 style="margin-top:16px">Payments</h3><ul class="list"><?php foreach ($payments as $p): ?><li><?= e(money($p['amount'], $p['currency'] ?: 'INR')) ?> · <?= e($p['provider']) ?> · <?= a_status($p['status']) ?> <span class="sub"><?= e(format_date($p['created_at'], 'j M Y')) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
    <div class="card">
      <h2>Account</h2>
      <div style="display:grid;gap:8px">
        <?php if ((int) $c['is_active']): ?><form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>" data-confirm="Deactivate this account? They will be signed out and hidden from the directory."><?= csrf_field() ?><input type="hidden" name="action" value="deactivate"><button class="btn btn--sm btn--danger" type="submit">Deactivate account</button></form>
        <?php else: ?><form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="activate"><button class="btn btn--sm btn--primary" type="submit">Re-activate account</button></form><?php endif; ?>
        <?php if (!$c['email_verified_at']): ?><form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="verify"><button class="btn btn--sm" type="submit">Mark email verified</button></form><?php endif; ?>
        <form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="reset_link"><button class="btn btn--sm" type="submit">Email a password reset link</button></form>
        <form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="notes"><textarea class="in" name="admin_notes" rows="3" placeholder="Internal notes (not visible to the job seeker)"><?= e((string) $c['admin_notes']) ?></textarea><button class="btn btn--sm" type="submit" style="margin-top:6px">Save notes</button></form>
        <form method="post" action="<?= e(admin_url('candidates/' . $c['id'])) ?>" data-confirm="Permanently delete this account, CV, saved jobs and history? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn--sm btn--danger" type="submit">Delete account permanently</button></form>
      </div>
    </div>
  </div>
</div>
