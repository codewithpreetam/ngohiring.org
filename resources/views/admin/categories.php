<?php use App\Core\Auth; $canRules = Auth::can('sources.manage'); ?>
<div class="notice notice--info"><?= icon('info') ?><div>Jobs are categorised automatically: a keyword in the <strong>title</strong> scores 4, in the description 1 (max 2). Short words (≤3 letters, e.g. “hr”, “it”) only count in titles. A job joins up to 3 categories scoring ≥4. Each job category gets a page like <code>/public-health-jobs</code> and <code>/public-health-jobs-in-delhi</code>.</div></div>
<?php if ($canRules): ?>
<form method="post" action="<?= e(admin_url('categories/reclassify')) ?>" class="toolbar" data-confirm="Re-run automatic categories for all current jobs? Manually chosen categories are kept." data-busy="Re-classifying…"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('kanban') ?> Re-classify all jobs with current rules</button></form>
<?php endif; ?>
<?php foreach (['job' => 'Job categories', 'content' => 'Blog / news categories'] as $kind => $label): ?>
<div class="card">
  <h2><?= $label ?></h2>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th style="width:26%">Name &amp; icon</th><?php if ($kind === 'job'): ?><th>Classification keywords (comma separated)</th><th>Jobs</th><?php else: ?><th>Description</th><?php endif; ?><th>Order</th><th></th></tr></thead>
    <tbody>
    <?php foreach (array_filter($cats, static fn ($c) => $c['kind'] === $kind) as $c): ?>
      <tr><td colspan="5" style="padding:0">
        <form method="post" action="<?= e(admin_url('categories/save')) ?>" style="display:grid;grid-template-columns:26% 1fr 60px 70px 80px;gap:8px;padding:10px 12px;align-items:start">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
          <div><input class="in" name="name" value="<?= e($c['name']) ?>" required><input class="in" name="icon" value="<?= e($c['icon'] ?? '') ?>" placeholder="icon" style="margin-top:4px;font-size:.8rem"><div class="sub">/<?= e($c['slug']) ?><?= $kind === 'job' ? '-jobs' : '' ?></div></div>
          <?php if ($kind === 'job'): ?><textarea class="in" name="keywords" rows="3" <?= $canRules ? '' : 'readonly' ?>><?= e($c['keywords'] ?? '') ?></textarea><span class="sub" style="padding-top:10px"><?= (int) $c['jobs'] ?></span>
          <?php else: ?><textarea class="in" name="description" rows="2"><?= e($c['description'] ?? '') ?></textarea><span></span><?php endif; ?>
          <input class="in" type="number" name="sort_order" value="<?= (int) $c['sort_order'] ?>">
          <?php if ($canRules): ?><button class="btn btn--sm" type="submit">Save</button><?php endif; ?>
        </form>
      </td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($canRules): ?>
  <details class="more"><summary>+ Add <?= strtolower($label) ?></summary>
    <form method="post" action="<?= e(admin_url('categories/save')) ?>" class="row" style="margin-top:10px">
      <?= csrf_field() ?><input type="hidden" name="kind" value="<?= $kind ?>">
      <?= a_input('name', 'Name', '', ['required' => true]) ?><?= a_input('icon', 'Icon name', '', ['placeholder' => 'e.g. heart, leaf, chart']) ?>
      <?php if ($kind === 'job'): ?><?= a_input('keywords', 'Keywords', '', ['placeholder' => 'water, sanitation, wash']) ?><?php endif; ?>
      <div class="fld"><label>&nbsp;</label><button class="btn btn--primary" type="submit">Add</button></div>
    </form>
  </details>
  <?php endif; ?>
</div>
<?php endforeach; ?>
