<?php
/** @var App\Core\Router $router */
declare(strict_types=1);

// ---------- Public ----------
$router->get('/', 'HomeController@index');
$router->get('/jobs', 'JobController@index');
$router->get('/jobs/{slug:[a-z0-9-]+}', 'JobController@show');
$router->get('/go/{id:\d+}', 'JobController@go');
$router->post('/jobs/{id:\d+}/report', 'JobController@report');
$router->get('/browse-jobs', 'JobController@browse');
$router->get('/saved-jobs', 'JobController@saved');
$router->get('/region', 'RegionController@set');

// Naukri-style SEO landing pages
$router->get('/jobs-in-{loc:[a-z0-9-]+}', 'JobController@landing');
$router->get('/{cat:[a-z0-9-]+}-jobs-in-{loc:[a-z0-9-]+}', 'JobController@landing');
$router->get('/{cat:[a-z0-9-]+}-jobs', 'JobController@landing');
$router->get('/ngo-internships', 'JobController@internships');

foreach (['fellowships' => 'fellowship', 'scholarships' => 'scholarship', 'grants' => 'grant', 'schemes' => 'scheme', 'tenders' => 'tender', 'events' => 'event'] as $path => $type) {
    $router->get('/' . $path, static fn () => (new App\Controllers\OpportunityController())->index($type));
    $router->get('/' . $path . '/{slug:[a-z0-9-]+}', static fn ($p) => (new App\Controllers\OpportunityController())->show($type, $p['slug']));
}
$router->get('/opportunities', 'OpportunityController@hub');

$router->get('/blog', static fn () => (new App\Controllers\PostController())->index('blog'));
$router->get('/blog/{slug:[a-z0-9-]+}', static fn ($p) => (new App\Controllers\PostController())->show('blog', $p['slug']));
$router->get('/blogs', static fn () => redirect(url('blog'), 301));
$router->get('/news', static fn () => (new App\Controllers\PostController())->index('news'));
$router->get('/news/{slug:[a-z0-9-]+}', static fn ($p) => (new App\Controllers\PostController())->show('news', $p['slug']));

$router->get('/organisations', 'OrgController@index');
$router->get('/organisations/{slug:[a-z0-9-]+}', 'OrgController@show');

$router->get('/services', 'PageController@services');
$router->get('/career-services', 'PageController@careerServices');
$router->get('/founder', 'PageController@founder');
$router->any('/contact', 'PageController@contact');
$router->any('/report', 'PageController@report');
$router->post('/submit-careers-page', 'PageController@submitCareersPage');
$router->get('/about', static fn () => (new App\Controllers\PageController())->show('about'));
foreach (['privacy-policy', 'terms', 'disclaimer', 'editorial-policy', 'cookie-policy', 'refund-policy'] as $slug) {
    $router->get('/' . $slug, static fn () => (new App\Controllers\PageController())->show($slug));
}

$router->post('/newsletter', 'NewsletterController@subscribe');
$router->get('/newsletter/confirm/{token:[a-f0-9]{40}}', 'NewsletterController@confirm');
$router->any('/newsletter/unsubscribe/{token:[a-f0-9]{40}}', 'NewsletterController@unsubscribe');

$router->get('/job-alerts', 'AlertController@form');
$router->post('/job-alerts', 'AlertController@submit');
$router->get('/job-alerts/pay/{token:[a-f0-9]{40}}', 'AlertController@pay');
$router->get('/job-alerts/confirm/{token:[a-f0-9]{40}}', 'AlertController@confirm');
$router->post('/job-alerts/verify', 'AlertController@verify');
$router->any('/job-alerts/manage/{token:[a-f0-9]{40}}', 'AlertController@manage');
$router->post('/webhooks/razorpay', 'AlertController@webhook');

$router->get('/api/suggest', 'ApiController@suggest');

$router->get('/sitemap.xml', 'SeoController@index');
$router->get('/sitemap-{name:[a-z0-9-]+}.xml', 'SeoController@sitemapFile');
$router->get('/llms.txt', 'SeoController@llms');
$router->get('/indexnow-key.txt', 'SeoController@indexNowKey');
$router->get('/sitemaps/{name:[a-z0-9-]+}.xml', 'SeoController@sitemap');
$router->get('/robots.txt', 'SeoController@robots');
$router->get('/ads.txt', 'SeoController@adsTxt');
$router->get('/feed/jobs.xml', 'SeoController@feed');
$router->get('/manifest.webmanifest', 'SeoController@manifest');

// One-time web installer (only while INSTALL_TOKEN is set in .env and storage/installed.lock is absent)
$router->get('/install/{token:[A-Za-z0-9_-]{24,}}', 'InstallController@show');
$router->post('/install/{token:[A-Za-z0-9_-]{24,}}', 'InstallController@run');

// Optional web cron for hosts without CLI cron: /cron/<CRON_TOKEN>/<task>
$router->get('/cron/{token:[A-Za-z0-9_-]{16,}}/{task:scrape|mail}', 'SeoController@webCron');

// ---------- Job seeker accounts ----------
$router->get('/login', 'AccountController@login');
$router->post('/login', 'AccountController@doLogin');
$router->get('/register', 'AccountController@register');
$router->post('/register', 'AccountController@doRegister');
$router->post('/logout', 'AccountController@logout');
$router->any('/forgot-password', 'AccountController@forgot');
$router->any('/reset-password/{token:[A-Za-z0-9_-]{20,80}}', 'AccountController@reset');
$router->get('/verify-email/{token:[A-Za-z0-9_-]{20,80}}', 'AccountController@verifyEmail');
$router->get('/auth/google', 'AccountController@google');
$router->get('/auth/google/callback', 'AccountController@googleCallback');
$router->get('/account', 'AccountController@dashboard');
$router->post('/account/verify-resend', 'AccountController@resendVerification');
$router->get('/account/profile', 'AccountController@profile');
$router->post('/account/profile', 'AccountController@saveProfile');
$router->get('/account/cv', 'AccountController@cv');
$router->get('/account/cv-view', 'AccountController@cvView');
$router->get('/account/saved', 'AccountController@saved');
$router->get('/account/applications', 'AccountController@applied');
$router->get('/account/suggested', 'AccountController@suggested');
$router->get('/account/alerts', 'AccountController@alerts');
$router->get('/account/pro', 'AccountController@pro');
$router->post('/account/pro', 'AccountController@proRequest');
$router->get('/account/spotlight', 'AccountController@spotlight');
$router->post('/account/spotlight', 'AccountController@spotlightAction');
$router->get('/account/settings', 'AccountController@settings');
$router->post('/account/settings', 'AccountController@settingsSave');
$router->post('/api/saved/toggle', 'AccountController@savedToggle');
$router->post('/api/saved/sync', 'AccountController@savedSync');

// Pro features, candidate spotlight directory, advertising
$router->get('/pro', 'PageController@pro');
$router->get('/candidates', 'CandidateController@index');
$router->get('/candidates/{slug:[a-z0-9-]+}', 'CandidateController@show');
$router->get('/candidates/{slug:[a-z0-9-]+}/cv', 'CandidateController@cv');
$router->any('/advertise', 'PageController@advertise');
$router->get('/promo/{id:\d+}', 'PageController@promoClick');

// ---------- Admin (/adminhiring) ----------
require BASE_PATH . '/routes/admin.php';

// CMS pages created in the admin (e.g. /refund-policy, /faq). Must stay last.
$router->get('/{page:[a-z0-9][a-z0-9-]{1,118}}', static fn (array $p) => (new App\Controllers\PageController())->show($p['page']));
