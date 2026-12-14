<?php
$ic = ['success' => 'check-circle', 'error' => 'alert', 'info' => 'info'][$icon ?? 'success'] ?? ($icon ?? 'check-circle');
$col = ($icon ?? '') === 'error' ? 'background:var(--red-50);color:var(--red);' : '';
?>
<section class="section">
  <div class="container" style="max-width:640px">
    <div class="empty" style="border-style:solid;background:#fff">
      <span class="cat-tile__ico" style="margin:0 auto 14px;width:64px;height:64px;border-radius:20px;<?= $col ?>"><?= icon($ic) ?></span>
      <h1 style="font-size:1.7rem"><?= e($heading) ?></h1>
      <p class="muted"><?= e($text) ?></p>
      <?php if (!empty($action)): ?><a class="btn btn--primary" href="<?= e($action['href']) ?>"><?= e($action['label']) ?></a><?php else: ?><a class="btn btn--primary" href="<?= e(url('jobs')) ?>">Browse jobs</a><?php endif; ?>
    </div>
  </div>
</section>
