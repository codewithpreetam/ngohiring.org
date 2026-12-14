<?php use App\Controllers\Admin\InboxController as I; use App\Core\Auth; ?>
<div class="split">
  <div>
    <div class="card">
      <div class="card__head"><h2><?= e($m['subject'] ?: 'Message from ' . $m['name']) ?></h2><?= a_status($m['status']) ?></div>
      <p class="small muted"><span class="tag"><?= e(I::KINDS[$m['kind']] ?? $m['kind']) ?></span><?= $m['service'] ? ' <span class="tag">' . e(str_replace('_', ' ', $m['service'])) . '</span>' : '' ?> · <?= e(format_date($m['created_at'], 'j M Y, H:i')) ?> IST</p>
      <div style="white-space:pre-line;line-height:1.7;background:#fcfaf7;border:1px solid var(--line);border-radius:10px;padding:14px"><?= e($m['message']) ?></div>
      <?php if ($m['related_url']): ?><p class="small">Related link: <a href="<?= e($m['related_url']) ?>" target="_blank" rel="noopener nofollow"><?= e($m['related_url']) ?></a></p><?php endif; ?>
    </div>
    <div class="card">
      <h2>Reply by email</h2>
      <form method="post" action="<?= e(admin_url('messages/' . $m['id'])) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="reply">
        <textarea class="in" name="reply" rows="7" required placeholder="Hi <?= e($m['name']) ?>, thank you for reaching out…"></textarea>
        <div class="actions" style="position:static"><button class="btn btn--primary" type="submit"><?= icon('mail') ?> Send reply to <?= e($m['email']) ?></button></div>
      </form>
    </div>
  </div>
  <div>
    <div class="card">
      <h2>Contact</h2>
      <ul class="list small">
        <li><span>Name</span><strong><?= e($m['name']) ?></strong></li>
        <li><span>Email</span><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></li>
        <?php if ($m['phone']): ?><li><span>Phone</span><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $m['phone'])) ?>"><?= e($m['phone']) ?></a></li><?php endif; ?>
        <?php if ($m['organisation']): ?><li><span>Organisation</span><strong><?= e($m['organisation']) ?></strong></li><?php endif; ?>
      </ul>
    </div>
    <div class="card">
      <form method="post" action="<?= e(admin_url('messages/' . $m['id'])) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="update">
        <?= a_input('status', 'Status', $m['status'], ['type' => 'select', 'options' => I::MSG_STATUS]) ?>
        <?= a_input('admin_notes', 'Internal notes', $m['admin_notes'] ?? '', ['type' => 'textarea', 'rows' => 6]) ?>
        <button class="btn" type="submit">Save</button>
      </form>
    </div>
    <?php if ($history): ?><div class="card"><h2>Earlier from this email</h2><ul class="list small"><?php foreach ($history as $h): ?><li><a href="<?= e(admin_url('messages/' . $h['id'])) ?>"><?= e(str_limit($h['subject'] ?: (I::KINDS[$h['kind']] ?? $h['kind']), 40)) ?></a><span class="sub"><?= e(time_ago($h['created_at'])) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if (Auth::can('content.delete')): ?><form method="post" action="<?= e(admin_url('messages/' . $m['id'])) ?>" data-confirm="Delete this message permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn--sm btn--danger" type="submit">Delete message</button></form><?php endif; ?>
  </div>
</div>
