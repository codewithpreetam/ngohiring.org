<section class="section">
  <div class="container" style="max-width:620px">
    <div class="form-card">
      <span class="kicker">Apply by email</span>
      <h1 style="font-size:1.5rem;margin:6px 0"><?= e($job['title']) ?></h1>
      <p class="muted"><?= e($job['org_name']) ?> accepts applications by email. Attach your CV and a short cover note, and mention where you saw the job.</p>
      <div class="copy-box"><?= icon('mail') ?><b><?= e($job['apply_email']) ?></b></div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
        <a class="btn btn--primary" href="mailto:<?= e($job['apply_email']) ?>?subject=<?= rawurlencode('Application: ' . $job['title']) ?>"><?= icon('mail') ?> Open my email app</a>
        <a class="btn btn--ghost" href="<?= e(job_url($job)) ?>">Back to the job</a>
      </div>
      <p class="small muted" style="margin-top:16px">Never pay anyone to get a job. Genuine employers don't charge application fees. <a href="<?= e(url('report', ['url' => job_url($job)])) ?>">Report a suspicious listing</a>.</p>
    </div>
  </div>
</section>
