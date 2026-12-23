<?php
/** Share button beside Apply / Save: the phone's own share sheet, or a menu of networks. @var string $url @var string $title */
$u = rawurlencode($url);
$t = rawurlencode($title);
?>
<details class="share-drop" data-share-drop>
  <summary class="btn btn--ghost btn--lg" data-share-url="<?= e($url) ?>" data-share-title="<?= e($title) ?>"><?= icon('share') ?> Share</summary>
  <div class="share-drop__panel">
    <a href="https://wa.me/?text=<?= $t ?>%20<?= $u ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $u ?>" target="_blank" rel="noopener"><?= icon('linkedin') ?> LinkedIn</a>
    <a href="https://twitter.com/intent/tweet?text=<?= $t ?>&amp;url=<?= $u ?>" target="_blank" rel="noopener"><?= icon('twitter') ?> X (Twitter)</a>
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $u ?>" target="_blank" rel="noopener"><?= icon('facebook') ?> Facebook</a>
    <a href="https://t.me/share/url?url=<?= $u ?>&amp;text=<?= $t ?>" target="_blank" rel="noopener"><?= icon('telegram') ?> Telegram</a>
    <a href="mailto:?subject=<?= $t ?>&amp;body=<?= $u ?>"><?= icon('mail') ?> Email</a>
    <button type="button" data-copy="<?= e($url) ?>"><?= icon('copy') ?> Copy link</button>
  </div>
</details>
