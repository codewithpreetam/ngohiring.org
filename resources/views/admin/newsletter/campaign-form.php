<?php
use App\Services\JobQuery;
/** @var array $c @var int $audience @var array $categories @var bool $noWhatsapp @var array $children */
$status = (string) ($c['status'] ?? 'draft');
$locked = in_array($status, ['queued', 'sending', 'sent'], true);
$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
$mode = $status === 'recurring' || (!$c['id']) ? 'repeat' : 'once';
$sendAt = $c['scheduled_at'] ? format_date($c['scheduled_at'], 'Y-m-d\TH:i') : format_date(gmdate('Y-m-d H:i:s', time() + 86400), 'Y-m-d\T09:00');
?>
<div class="tabs"><a href="<?= e(admin_url('newsletter')) ?>">Subscribers</a><a href="<?= e(admin_url('newsletter/campaigns')) ?>" class="is-active">Campaigns</a></div>
<?php if ($locked): ?><div class="notice notice--info"><?= icon('info') ?><div>This campaign is <?= e($status) ?> (<?= (int) $c['sent_count'] ?>/<?= (int) $c['recipients_total'] ?> sent). Duplicate it from the campaign list to send a new version.</div></div><?php endif; ?>
<?php if ($status === 'scheduled'): ?><div class="notice notice--info"><?= icon('clock') ?><div><strong>Scheduled</strong> for <?= e(format_date($c['scheduled_at'], 'D j M Y, g:i a')) ?> IST. Edits you save are included.</div></div><?php endif; ?>
<?php if ($status === 'recurring'): ?><div class="notice notice--info"><?= icon('clock') ?><div><strong>Automation on</strong> — every <?= (int) $c['repeat_weeks'] === 1 ? 'week' : (int) $c['repeat_weeks'] . ' weeks' ?> on <?= e($days[(int) $c['repeat_day']] ?? 'Monday') ?> at <?= e($c['repeat_time']) ?> IST with fresh listings. Next send: <strong><?= e(format_date($c['next_run_at'], 'D j M Y, g:i a')) ?> IST</strong><?= $c['last_run_at'] ? ' · last: ' . e(time_ago($c['last_run_at'])) : '' ?>.</div></div><?php endif; ?>
<?php if ($noWhatsapp): ?><div class="notice notice--warn"><?= icon('alert') ?><div>Add your WhatsApp channel link in <a href="<?= e(admin_url('settings')) ?>">Settings → Social (WhatsApp channel)</a>. Until then the “Join our WhatsApp channel” button links to the website.</div></div><?php endif; ?>

<form method="post" action="<?= e(admin_url('newsletter/campaigns/save')) ?>" class="nlb" data-dirty>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
  <div class="nlb__main">
    <div class="card">
      <?= a_input('subject', 'Subject line', $c['subject'] ?? '', ['required' => true, 'maxlength' => 200, 'hint' => 'Use {{date}} for today\'s date (IST), e.g. “Weekly update — {{date}}”.']) ?>
      <?= a_input('preheader', 'Preview text (shown after the subject in inboxes)', $c['preheader'] ?? '', ['maxlength' => 200]) ?>
    </div>

    <div class="card bb" data-blocks="newsletter" data-preview-url="<?= e(admin_url('newsletter/campaigns/preview')) ?>"<?= $locked ? ' data-readonly' : '' ?>
         data-cats="<?= e(json_encode(array_map(static fn ($r) => [$r['slug'], $r['name']], $categories))) ?>" data-jtypes="<?= e(json_encode(JobQuery::TYPES)) ?>">
      <div class="bb__head"><h2>Sections</h2><span class="sub">Click a section to edit it · drag ⋮⋮ to reorder · <code>{{name}}</code> = subscriber's name</span></div>
      <div class="bb__fixed"><?= icon('lock') ?> <span><strong>Header</strong> · logo, tagline and website link (always included)</span></div>
      <div class="bb__list" data-blocks-list></div>
      <?php if (!$locked): ?><div class="bb__add"><button type="button" class="btn" data-blocks-add>+ Add a section</button><div class="bb__menu" data-blocks-menu hidden></div></div><?php endif; ?>
      <div class="bb__fixed"><?= icon('lock') ?> <span><strong>Footer</strong> · NGO Hiring · Development Wala job board · Recruitment services · Career guidance (Topmate) · full-width <em>Join our WhatsApp channel</em> button · unsubscribe (always included)</span></div>
      <textarea name="blocks" data-blocks-src hidden><?= e((string) $c['blocks']) ?></textarea>
    </div>

    <?php if (!$locked): ?>
    <div class="card nl-send">
      <h2>Sending options</h2>
      <p class="sub" style="margin-top:-4px">Audience: <strong><?= number_format($audience) ?></strong> confirmed subscribers. Emails go out in batches with the hourly mail cron.</p>
      <label class="nl-opt"><input type="radio" name="mode" value="repeat" data-mode<?= $mode === 'repeat' ? ' checked' : '' ?>> <span><strong>Repeat automatically</strong><small>Weekly or every few weeks, with fresh listings each time</small></span></label>
      <div class="nl-panel" data-mode-panel="repeat">
        <div class="nl-row">
          <label>Every <select class="in" name="repeat_weeks"><?php foreach ([1 => 'week', 2 => '2 weeks', 3 => '3 weeks', 4 => '4 weeks'] as $k => $v): ?><option value="<?= $k ?>"<?= (int) $c['repeat_weeks'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
          <label>on <select class="in" name="repeat_day"><?php foreach ($days as $k => $v): ?><option value="<?= $k ?>"<?= (int) $c['repeat_day'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
          <label>at <input class="in" type="time" name="repeat_time" value="<?= e($c['repeat_time'] ?: '09:00') ?>"> IST</label>
        </div>
        <label class="chk"><input type="checkbox" name="skip_if_empty" value="1"<?= (int) $c['skip_if_empty'] ? ' checked' : '' ?>> Skip a send when there are no new listings</label>
        <button class="btn btn--primary" type="submit" name="action" value="automate" data-confirm="Start sending this newsletter automatically to all <?= number_format($audience) ?> subscribers?"><?= icon('clock') ?> <?= $status === 'recurring' ? 'Update schedule' : 'Start automation' ?></button>
      </div>
      <label class="nl-opt"><input type="radio" name="mode" value="once" data-mode<?= $mode === 'once' ? ' checked' : '' ?>> <span><strong>Send once</strong><small>Now, or at a date and time you choose (IST)</small></span></label>
      <div class="nl-panel" data-mode-panel="once">
        <div class="nl-row"><label>Date &amp; time (IST) <input class="in" type="datetime-local" name="send_at" value="<?= e($sendAt) ?>"></label>
          <button class="btn btn--primary" type="submit" name="action" value="schedule"><?= icon('clock') ?> Schedule</button></div>
        <button class="btn btn--accent" type="submit" name="action" value="send" data-confirm="Send this newsletter now to <?= number_format($audience) ?> subscribers? This cannot be undone once emails go out."><?= icon('send') ?> Send now</button>
      </div>
      <hr class="nl-hr">
      <div class="nl-row"><label class="grow">Send a test to <input class="in" type="email" name="test_email" placeholder="you@example.com"></label><button class="btn" type="submit" name="action" value="test"><?= icon('mail') ?> Send test</button></div>
      <div class="nl-row" style="margin-top:10px"><button class="btn" type="submit" name="action" value="save"><?= icon('check') ?> Save</button>
        <?php if (in_array($status, ['scheduled', 'recurring'], true)): ?><button class="btn btn--danger" type="submit" name="action" value="stop" data-confirm="Stop this <?= $status === 'recurring' ? 'automation' : 'scheduled send' ?>?">Stop <?= $status === 'recurring' ? 'automation' : 'schedule' ?></button><?php endif; ?></div>
    </div>
    <?php endif; ?>

    <?php if ($children): ?>
    <div class="card"><h2>Sent by this automation</h2>
      <table class="tbl"><tbody><?php foreach ($children as $ch): ?><tr><td><a href="<?= e(admin_url('newsletter/campaigns/' . $ch['id'])) ?>"><?= e($ch['subject']) ?></a></td><td><?= a_status($ch['status']) ?></td><td class="sub"><?= (int) $ch['sent_count'] ?>/<?= (int) $ch['recipients_total'] ?></td><td class="sub nowrap"><?= e(format_date($ch['created_at'], 'j M Y')) ?></td></tr><?php endforeach; ?></tbody></table>
    </div>
    <?php endif; ?>
  </div>

  <aside class="nlb__preview card">
    <div class="pv__bar">
      <strong>Preview</strong>
      <span class="pv__seg" role="group" aria-label="Preview size"><button type="button" class="is-on" data-pv="desktop">Desktop</button><button type="button" data-pv="mobile">Mobile</button></span>
      <button type="button" class="btn btn--sm" data-pv-refresh title="Refresh preview">↻ Refresh</button>
    </div>
    <div class="pv__stage"><iframe data-preview-frame title="Newsletter preview"></iframe></div>
  </aside>
</form>
