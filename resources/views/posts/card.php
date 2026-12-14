<?php /** @var array $p */ $path = $p['type'] === 'blog' ? 'blog' : 'news'; ?>
<article class="post-card">
  <div class="post-card__img">
    <?php if (!empty($p['featured_image'])): ?><img src="<?= e($p['featured_image']) ?>" alt="" loading="lazy" width="400" height="225">
    <?php else: ?><svg viewBox="0 0 400 225" style="width:100%;height:100%" aria-hidden="true"><rect width="400" height="225" fill="#f6ebe0"/><circle cx="330" cy="40" r="90" fill="#fdebdc"/><circle cx="60" cy="200" r="70" fill="#fbf2f3"/><text x="32" y="128" font-family="Fraunces,Georgia,serif" font-style="italic" font-size="34" font-weight="600" fill="#560515"><?= e(mb_substr($p['title'], 0, 18)) ?>…</text></svg><?php endif; ?>
  </div>
  <div class="post-card__body">
    <span class="opp-card__type"><?= e($p['category_name'] ?? ($p['type'] === 'blog' ? 'Career advice' : 'News')) ?></span>
    <h3><a href="<?= e(url($path . '/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
    <p class="muted small" style="margin:0"><?= e(str_limit($p['excerpt'] ?: plain_text($p['body']), 120)) ?></p>
    <div class="small muted" style="margin-top:10px"><?= e(format_date($p['publish_at'] ?: $p['created_at'], 'j M Y')) ?><?php if (!empty($p['is_demo'])): ?> · <span class="demo-tag">Sample</span><?php endif; ?></div>
  </div>
</article>
