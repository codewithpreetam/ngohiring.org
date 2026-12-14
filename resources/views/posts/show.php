<?php use App\Services\Ads;
$body = (string) $post['body'];
$ad = Ads::slot('article_inline');
if ($ad !== '') {
    $pos = 0;
    for ($i = 0; $i < 3; $i++) {
        $p = stripos($body, '</p>', $pos);
        if ($p === false) { $pos = -1; break; }
        $pos = $p + 4;
    }
    if ($pos > 0 && $pos < strlen($body) - 200) {
        $body = substr($body, 0, $pos) . $ad . substr($body, $pos);
    }
}
$words = str_word_count(plain_text($post['body']));
$share = rawurlencode(url($path . '/' . $post['slug']));
?>
<article>
  <header class="article-head">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <?php if ($post['category_name']): ?><span class="kicker" style="margin-top:18px;display:inline-block"><?= e($post['category_name']) ?></span><?php endif; ?>
    <h1><?= e($post['title']) ?></h1>
    <div class="article-meta">
      <span><?= icon('pen') ?> <?= e($post['author_name'] ?: setting('site_name', 'NGO Hiring') . ' Team') ?></span>
      <span><?= icon('calendar') ?> <time datetime="<?= e(gmdate('c', (int) strtotime(($post['publish_at'] ?: $post['created_at']) . ' UTC'))) ?>"><?= e(format_date($post['publish_at'] ?: $post['created_at'], 'j M Y')) ?></time></span>
      <span><?= icon('clock') ?> <?= max(1, (int) round($words / 220)) ?> min read</span>
      <?php if ($post['updated_at'] && $post['publish_at'] && strtotime($post['updated_at']) - strtotime($post['publish_at']) > 86400): ?><span>Updated <?= e(format_date($post['updated_at'], 'j M Y')) ?></span><?php endif; ?>
      <?php if ($post['is_demo']): ?><span class="demo-tag">Sample article</span><?php endif; ?>
    </div>
  </header>
  <?php if ($post['featured_image']): ?><div class="article-cover"><img src="<?= e($post['featured_image']) ?>" alt="<?= e($post['title']) ?>" width="1000" height="500"></div><?php endif; ?>
  <div class="article-body">
    <div class="prose">
      <?= $body ?>
      <?php if ($post['correction_note']): ?><div class="notice notice--info"><?= icon('info') ?><div><strong>Correction:</strong> <?= e($post['correction_note']) ?></div></div><?php endif; ?>
      <?php if ($post['source_name'] && $post['source_url']): ?><p class="small muted">Source: <a href="<?= e($post['source_url']) ?>" target="_blank" rel="nofollow noopener"><?= e($post['source_name']) ?></a></p><?php endif; ?>
    </div>
    <?php if ($tags): ?><div class="link-cloud"><?php foreach ($tags as $t): ?><span class="chip chip--sm">#<?= e($t['name']) ?></span><?php endforeach; ?></div><?php endif; ?>
    <div class="share" style="margin:22px 0">
      <a href="https://wa.me/?text=<?= rawurlencode($post['title']) ?>%20<?= $share ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><?= icon('whatsapp') ?></a>
      <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $share ?>" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><?= icon('linkedin') ?></a>
      <a href="https://twitter.com/intent/tweet?text=<?= rawurlencode($post['title']) ?>&amp;url=<?= $share ?>" target="_blank" rel="noopener" aria-label="Share on X"><?= icon('twitter') ?></a>
      <button type="button" data-copy="<?= e(url($path . '/' . $post['slug'])) ?>" aria-label="Copy link"><?= icon('copy') ?></button>
    </div>
    <?= App\Services\Promotions::render('inline') ?>
    <?= Ads::slot('article_bottom') ?>
    <div class="side-card side-card--cta" style="display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap">
      <div><h3 style="margin:0 0 4px">Looking for your next role?</h3><p style="margin:0;color:#f1ddd5" class="small">Browse the latest NGO and development sector jobs.</p></div>
      <a class="btn btn--accent" href="<?= e(url('jobs')) ?>">Browse jobs</a>
    </div>
  </div>
</article>
<?php if ($related): ?>
<section class="section section--white">
  <div class="container">
    <h2>More from the <?= e(strtolower($label)) ?></h2>
    <div class="grid grid-3" style="margin-top:20px"><?php foreach ($related as $p) { partial('posts/card', ['p' => $p]); } ?></div>
  </div>
</section>
<?php endif; ?>
<?php partial('partials/newsletter', ['source' => 'article']); ?>
