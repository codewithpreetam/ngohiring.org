<?php
/** A candidate's structured profile laid out like a CV. @var array $c @var array $catNames */
use App\Services\CandidateProfile as CP;
$prefs = CP::prefs($c);
$jobs = CP::list($c, 'employment');
$edu = CP::list($c, 'education_list');
$certs = CP::list($c, 'certifications');
$vol = CP::list($c, 'volunteering');
$awards = CP::list($c, 'awards');
$langs = CP::list($c, 'languages_list');
$skills = array_filter(array_map('trim', explode(',', (string) $c['skills'])));
$names = static fn (array $keys, array $map) => implode(', ', array_map(static fn ($k) => $map[$k] ?? $k, $keys));
?>
<?php if ($c['bio']): ?><section class="cv-sec"><h2>Summary</h2><p style="white-space:pre-line;margin:0"><?= e($c['bio']) ?></p></section><?php endif; ?>

<?php if ($prefs || $catNames || $c['preferred_locations'] || $c['work_modes']): ?>
<section class="cv-sec"><h2>Looking for</h2>
  <dl class="cv-prefs">
    <?php if (!empty($prefs['roles'])): ?><div><dt>Roles</dt><dd><?= e(implode(', ', $prefs['roles'])) ?></dd></div><?php endif; ?>
    <?php if (!empty($prefs['job_types'])): ?><div><dt>Type of work</dt><dd><?= e($names($prefs['job_types'], CP::JOB_TYPES)) ?></dd></div><?php endif; ?>
    <?php if (!empty($prefs['org_types'])): ?><div><dt>Organisations</dt><dd><?= e($names($prefs['org_types'], CP::ORG_TYPES)) ?></dd></div><?php endif; ?>
    <?php if ($catNames): ?><div><dt>Cause areas</dt><dd><?= e(implode(', ', $catNames)) ?></dd></div><?php endif; ?>
    <?php if (!empty($prefs['level'])): ?><div><dt>Level</dt><dd><?= e(CP::LEVELS[$prefs['level']] ?? '') ?></dd></div><?php endif; ?>
    <?php if ($c['preferred_locations']): ?><div><dt>Locations</dt><dd><?= e($c['preferred_locations']) ?><?= !empty($prefs['relocate']) ? ' · will relocate' : '' ?></dd></div><?php endif; ?>
    <?php if ($c['work_modes']): ?><div><dt>Work mode</dt><dd><?= e(implode(', ', array_map('work_mode_label', explode(',', $c['work_modes'])))) ?><?= !empty($prefs['travel']) ? ' · field travel OK' : '' ?></dd></div><?php endif; ?>
    <?php if ($s = CP::salaryText($prefs)): ?><div><dt>Expected salary</dt><dd>From <?= e($s) ?></dd></div><?php endif; ?>
    <?php if (!empty($prefs['notice'])): ?><div><dt>Notice period</dt><dd><?= e(CP::NOTICE[$prefs['notice']] ?? '') ?></dd></div><?php endif; ?>
    <?php if (!empty($prefs['available'])): ?><div><dt>Available from</dt><dd><?= e(format_date($prefs['available'] . ' 00:00:00', 'j M Y')) ?></dd></div><?php endif; ?>
  </dl>
</section>
<?php endif; ?>

<?php if ($jobs): ?><section class="cv-sec"><h2>Employment</h2>
  <?php foreach ($jobs as $j): ?><div class="cv-item"><div><h3><?= e($j['role'] ?? '') ?></h3><span class="cv-org"><?= e($j['org'] ?? '') ?><?= !empty($j['location']) ? ' · ' . e($j['location']) : '' ?><?= !empty($j['type']) ? ' · ' . e(CP::JOB_TYPES[$j['type']] ?? '') : '' ?></span></div><span class="cv-when"><?= e(CP::period($j)) ?></span><?php if (!empty($j['summary'])): ?><p><?= e($j['summary']) ?></p><?php endif; ?></div><?php endforeach; ?>
</section><?php elseif ($c['job_title']): ?><section class="cv-sec"><h2>Employment</h2><div class="cv-item"><div><h3><?= e($c['job_title']) ?></h3><span class="cv-org"><?= e((string) $c['employer']) ?></span></div></div></section><?php endif; ?>

<?php if ($edu): ?><section class="cv-sec"><h2>Education</h2>
  <?php foreach ($edu as $d): ?><div class="cv-item"><div><h3><?= e($d['degree'] ?? '') ?><?= !empty($d['field']) ? ', ' . e($d['field']) : '' ?></h3><span class="cv-org"><?= e($d['institution'] ?? '') ?><?= !empty($d['grade']) ? ' · ' . e($d['grade']) : '' ?></span></div><span class="cv-when"><?= e($d['year'] ?? '') ?></span></div><?php endforeach; ?>
</section><?php elseif ($c['education']): ?><section class="cv-sec"><h2>Education</h2><p><?= e($c['education']) ?></p></section><?php endif; ?>

<?php if ($skills || $langs): ?><section class="cv-sec"><h2>Skills &amp; languages</h2>
  <?php if ($skills): ?><div class="cand-skills"><?php foreach ($skills as $s): ?><span class="chip"><?= e($s) ?></span><?php endforeach; ?></div><?php endif; ?>
  <?php if ($langs): ?><p style="margin:12px 0 0"><strong>Languages:</strong> <?= e(implode(' · ', array_map(static fn ($l) => $l['name'] . ' (' . strtolower(CP::LANG_LEVELS[$l['level']] ?? '') . ')', $langs))) ?></p><?php elseif ($c['languages']): ?><p style="margin:12px 0 0"><strong>Languages:</strong> <?= e($c['languages']) ?></p><?php endif; ?>
</section><?php endif; ?>

<?php if ($certs): ?><section class="cv-sec"><h2>Training &amp; certifications</h2>
  <?php foreach ($certs as $d): ?><div class="cv-item"><div><h3><?= e($d['name'] ?? '') ?></h3><span class="cv-org"><?= e($d['issuer'] ?? '') ?></span></div><span class="cv-when"><?= e($d['year'] ?? '') ?></span></div><?php endforeach; ?>
</section><?php endif; ?>

<?php if ($vol): ?><section class="cv-sec"><h2>Volunteering &amp; fieldwork</h2>
  <?php foreach ($vol as $j): ?><div class="cv-item"><div><h3><?= e($j['role'] ?? '') ?></h3><span class="cv-org"><?= e($j['org'] ?? '') ?></span></div><span class="cv-when"><?= e(CP::period($j)) ?></span><?php if (!empty($j['summary'])): ?><p><?= e($j['summary']) ?></p><?php endif; ?></div><?php endforeach; ?>
</section><?php endif; ?>

<?php if ($awards): ?><section class="cv-sec"><h2>Awards, publications &amp; achievements</h2>
  <?php foreach ($awards as $d): ?><div class="cv-item"><div><h3><?= e($d['title'] ?? '') ?></h3><span class="cv-org"><?= e($d['by'] ?? '') ?></span></div><span class="cv-when"><?= e($d['year'] ?? '') ?></span></div><?php endforeach; ?>
</section><?php endif; ?>
