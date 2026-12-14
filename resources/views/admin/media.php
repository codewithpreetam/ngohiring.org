<?php use App\Core\Auth; ?>
<div class="card">
  <form method="post" action="<?= e(admin_url('media/upload')) ?>" enctype="multipart/form-data" class="toolbar" style="margin:0">
    <?= csrf_field() ?>
    <input class="in" type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif" required>
    <input class="in grow" name="alt_text" placeholder="Alt text — describe the image for accessibility & SEO" maxlength="255">
    <button class="btn btn--primary" type="submit"><?= icon('arrow-up') ?> Upload</button>
  </form>
  <p class="hint" style="margin:8px 0 0">JPG, PNG, WebP or GIF up to 4 MB. Images are re-encoded to WebP, resized to max 2400px and stripped of metadata (protects privacy and blocks malicious files).</p>
</div>
<div class="media-grid">
  <?php foreach ($items as $m): $u = base_url() . '/' . ltrim($m['path'], '/'); ?>
    <figure>
      <img src="<?= e($u) ?>" alt="<?= e($m['alt_text'] ?? '') ?>" loading="lazy">
      <figcaption>
        <span class="sub"><?= (int) $m['width'] ?>×<?= (int) $m['height'] ?> · <?= number_format($m['size'] / 1024) ?> KB</span>
        <span style="display:flex;gap:4px"><button class="btn btn--sm" type="button" data-copy="<?= e($u) ?>">Copy URL</button>
        <?php if (Auth::can('content.delete')): ?><form method="post" action="<?= e(admin_url('media/' . $m['id'] . '/delete')) ?>" data-confirm="Delete this image? Pages using it will show a broken image."><?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit" aria-label="Delete">✕</button></form><?php endif; ?></span>
      </figcaption>
    </figure>
  <?php endforeach; ?>
</div>
<?php if (!$items): ?><p class="muted">No images uploaded yet.</p><?php endif; ?>
<?= a_pager($pg) ?>
