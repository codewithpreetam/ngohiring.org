<form class="toolbar" method="get">
  <input class="in grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Search action, e.g. job.save, login, settings">
  <select class="in" name="admin"><option value="">Anyone</option><?php foreach ($admins as $a): ?><option value="<?= (int) $a['id'] ?>" <?= $admin === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>When (IST)</th><th>Who</th><th>Action</th><th>Item</th><th>Details</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td class="sub nowrap"><?= e(format_date($r['created_at'], 'j M Y H:i:s')) ?></td><td><?= e($r['name'] ?? 'system') ?></td><td class="mono"><?= e($r['action']) ?></td><td class="sub"><?= e(trim(($r['entity_type'] ?? '') . ' ' . ($r['entity_id'] ? '#' . $r['entity_id'] : ''))) ?: '—' ?></td><td class="sub mono"><?= e(str_limit((string) $r['details'], 160)) ?></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="muted">No activity.</td></tr><?php endif; ?>
</tbody></table></div>
<?= a_pager($pg) ?>
