<?php /** @var array $crumbs */ ?>
<nav class="crumbs" aria-label="Breadcrumb">
<?php $i = 0; $n = count($crumbs); foreach ($crumbs as $label => $href): $i++; ?>
  <?php if ($href && $i < $n): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><span class="sep">/</span>
  <?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif; ?>
<?php endforeach; ?>
</nav>
