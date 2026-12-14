<?php /** @var array $faq [[question, answer], ...] — answers may contain simple trusted HTML (links) written by us. @var string|null $title */ ?>
<div class="faq">
  <?php if (!empty($title)): ?><h2 class="faq-title"><?= e($title) ?></h2><?php endif; ?>
  <?php foreach ($faq as $i => [$q, $a]): ?>
    <details<?= $i === 0 && empty($closed) ? ' open' : '' ?>><summary><?= e($q) ?></summary><p><?= str_contains($a, '<a ') ? $a : e($a) ?></p></details>
  <?php endforeach; ?>
</div>