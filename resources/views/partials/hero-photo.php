<?php
/** Real-photo hero visual. @var string $photo professional|mentor|student @var bool $eager @var bool $hideSmall */
$photo = in_array($photo ?? '', ['professional', 'mentor', 'student'], true) ? $photo : 'professional';
$dims = ['professional' => [480, 1004, 880, 1840], 'mentor' => [480, 517, 880, 948], 'student' => [480, 1029, 880, 1887]][$photo];
$alt = ['professional' => 'Development sector professional holding a laptop and notebook', 'mentor' => 'Career mentor with laptop at a workspace', 'student' => 'Young job seeker with a laptop and backpack'][$photo];
?>
<div class="hero-photo hero-photo--<?= e($photo) ?>">
  <span class="hero-photo__ring" aria-hidden="true"></span>
  <span class="hero-photo__arch" aria-hidden="true"></span>
  <?php $set = asset('img/people/' . $photo . '-480.webp') . ' 480w, ' . asset('img/people/' . $photo . '-640.webp') . ' 640w, ' . asset('img/people/' . $photo . '-880.webp') . ' 880w'; ?>
  <picture>
    <?php if (!empty($hideSmall)): ?><source media="(max-width:960px)" srcset="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=="><?php /* hidden on phones and tablets: nothing is downloaded there */ ?><?php endif; ?>
    <img src="<?= e(asset('img/people/' . $photo . '-480.webp')) ?>" srcset="<?= e($set) ?>"
       sizes="(max-width:960px) 300px, 440px" width="<?= $dims[0] ?>" height="<?= $dims[1] ?>" alt="<?= e($alt) ?>" decoding="async"<?= !empty($eager) ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
  </picture>
</div>
