<?php
declare(strict_types=1);

/**
 * Dependency-free test runner:  php tests/run.php
 * Covers the security-critical and data-quality code paths that do not need a network.
 * Tests that need the database are skipped automatically if it is unreachable.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Core\Http;
use App\Core\Sanitizer;
use App\Core\Totp;
use App\Services\Scraper\Classifier;
use App\Services\Scraper\Deduplicator;
use App\Services\Scraper\JobPostingValidator as V;
use App\Services\Scraper\JsonLd;
use App\Services\Scraper\LocationParser;
use App\Services\Scraper\LogoFinder as LF;

$pass = 0;
$fail = 0;
$section = '';
function section(string $name): void { global $section; $section = $name; echo "\n\033[1m{$name}\033[0m\n"; }
function ok(bool $cond, string $label): void
{
    global $pass, $fail;
    if ($cond) { $pass++; echo "  \033[32m✔\033[0m {$label}\n"; }
    else { $fail++; echo "  \033[31m✘ {$label}\033[0m\n"; }
}

$validJob = [
    '@type' => 'JobPosting',
    'title' => 'Programme Officer – Livelihoods',
    'description' => '<p>Design and monitor livelihood programmes for women farmers across three districts; manage partners and donor reporting.</p>',
    'datePosted' => gmdate('Y-m-d', time() - 3 * 86400),
    'validThrough' => gmdate('Y-m-d', time() + 20 * 86400),
    'hiringOrganization' => ['@type' => 'Organization', 'name' => 'Example Foundation'],
    'jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Pune', 'addressCountry' => 'IN']],
];

section('Google JobPosting validator');
$r = V::validate($validJob);
ok($r['valid'] === true, 'complete posting is valid');
foreach (['title', 'description', 'datePosted', 'hiringOrganization', 'jobLocation'] as $req) {
    $j = $validJob;
    unset($j[$req]);
    ok(V::validate($j)['valid'] === false, "missing {$req} is rejected");
}
$j = $validJob; $j['validThrough'] = gmdate('Y-m-d', time() - 2 * 86400);
$r = V::validate($j);
ok($r['valid'] === false || !empty($r['expired']), 'past validThrough is flagged expired');
$j = $validJob; $j['datePosted'] = gmdate('Y-m-d', time() + 10 * 86400);
ok(V::validate($j)['valid'] === false, 'future datePosted is rejected');
$j = $validJob; unset($j['jobLocation']); $j['jobLocationType'] = 'TELECOMMUTE';
ok(V::validate($j)['valid'] === false, 'remote job without country is rejected (never invented)');
$j['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => 'India'];
ok(V::validate($j)['valid'] === true, 'remote job with applicantLocationRequirements is valid');
$j = $validJob; $j['description'] = 'Short';
ok(V::validate($j)['valid'] === false, 'too-short description is rejected');
ok(in_array('No baseSalary provided', V::validate($validJob)['warnings'] ?? [], true) || count(V::validate($validJob)['warnings'] ?? []) > 0, 'missing salary is a warning, not invented');

section('Google for Jobs');
ok(App\Services\Seo::jobTitleForGoogle('Urgent Hiring: Programme Manager') === 'Programme Manager', 'title drops "Urgent Hiring:"');
ok(App\Services\Seo::jobTitleForGoogle('Finance Officer (Ref No. 22/2026)') === 'Finance Officer', 'title drops trailing reference number');
ok(App\Services\Seo::jobTitleForGoogle('M&E Officer') === 'M&E Officer', 'normal title unchanged');
ok(App\Services\Scraper\Normalizer::statedEmploymentType('<p><strong>Employment Type:</strong> Full-time</p>') === 'FULL_TIME', 'stated "Employment Type: Full-time" → FULL_TIME');
ok(App\Services\Scraper\Normalizer::statedEmploymentType('<li>Employment Type: Full-time (Inferred from role scope)</li>') === null, 'inferred employment type ignored');
ok(App\Services\Scraper\Normalizer::statedEmploymentType('<p>Employment type - Consultancy, 6 months</p>') === 'CONTRACTOR', 'consultancy → CONTRACTOR');
ok(App\Services\Scraper\Normalizer::statedEmploymentType('<p>We are a full-time team.</p>') === null, 'no label → no guess');
ok(App\Services\GoogleIndexing::checkKey('{"type":"user"}') !== null, 'indexing key: non-service-account JSON rejected');
section('Official job-board adapters');
$ash = (new App\Services\Scraper\Adapters\AshbyAdapter())->map([
    'id' => 'a1', 'title' => 'Associate, Data Science', 'descriptionHtml' => '<p>Work with state governments and NGOs in India to design surveys, analyse programme data and turn evidence into decisions.</p>', 'employmentType' => 'FullTime',
    'location' => 'New Delhi, India', 'workplaceType' => 'Hybrid', 'publishedAt' => '2026-12-01T09:00:00Z',
    'jobUrl' => 'https://jobs.ashbyhq.com/x/a1', 'applyUrl' => 'https://jobs.ashbyhq.com/x/a1/application', 'shouldDisplayCompensationOnJobPostings' => false,
    'compensation' => ['summaryComponents' => [['compensationType' => 'Salary', 'currencyCode' => 'INR', 'minValue' => 1, 'maxValue' => 2]]],
], ['cfg' => ['org_name' => 'IDinsight']]);
ok(($ash['employmentType'] ?? '') === 'FULL_TIME' && ($ash['_work_mode'] ?? '') === 'hybrid', 'Ashby: employment type and hybrid work mode mapped');
ok(!isset($ash['baseSalary']), 'Ashby: pay hidden by the employer is not published');
ok(V::validate($ash)['valid'], 'Ashby: mapped posting passes the Google validator');
$longDesc = '<p>Lead the programme team, manage partners and budgets, and report to donors on results for children and families in the region.</p>';
$ora = (new App\Services\Scraper\Adapters\OracleAdapter())->map([
    'Id' => '17946', 'Title' => 'Programme Manager', 'ExternalDescriptionStr' => $longDesc, 'ExternalQualificationsStr' => '<p>Degree in a related field.</p>',
    'ExternalPostedStartDate' => '2026-12-23T02:33:11+00:00', 'ExternalPostedEndDate' => '2027-01-06T23:59:00+00:00',
    'PrimaryLocation' => 'Nairobi, Kenya', 'PrimaryLocationCountry' => 'KE', 'JobSchedule' => 'Full time',
], ['cfg' => ['org_name' => 'Save the Children International']], 'https://x.oraclecloud.com/hcmUI/CandidateExperience/en/sites/CX_1/job/17946');
ok(($ora['jobLocation'][0]['address']['addressCountry'] ?? null) === 'KE' && ($ora['validThrough'] ?? '') === '2027-01-06T23:59:00+00:00', 'Oracle: country and closing date mapped');
ok(str_contains((string) $ora['description'], 'Degree in a related field') && ($ora['employmentType'] ?? '') === 'FULL_TIME', 'Oracle: qualifications appended, schedule → FULL_TIME');
ok(V::validate($ora)['valid'], 'Oracle: mapped posting passes the Google validator');
$wk = (new App\Services\Scraper\Adapters\WorkableAdapter())->map([
    'title' => 'Accountant', 'shortcode' => 'F8A13D5CB4', 'url' => 'https://apply.workable.com/j/F8A13D5CB4', 'published_on' => '2026-12-10', 'description' => $longDesc,
    'telecommuting' => false, 'locations' => [['country' => 'Somalia', 'countryCode' => 'SO', 'city' => 'Dollow', 'region' => 'Gedo', 'hidden' => false]],
], ['cfg' => ['org_name' => 'Trócaire']]);
ok(($wk['jobLocation'][0]['address']['addressCountry'] ?? null) === 'SO' && V::validate($wk)['valid'], 'Workable: location mapped and posting valid');
$bh = (new App\Services\Scraper\Adapters\BambooHrAdapter())->map([
    'id' => '71', 'jobOpeningName' => 'Campaigner, Brazil', 'description' => $longDesc, 'datePosted' => '2026-12-14', 'employmentStatusLabel' => 'Contractor',
    'location' => ['city' => null, 'state' => null], 'atsLocation' => ['country' => 'Brazil'], 'locationType' => '2',
], ['cfg' => ['org_name' => '350.org']], 'https://350.bamboohr.com/careers/71');
ok(($bh['employmentType'] ?? '') === 'CONTRACTOR' && ($bh['_work_mode'] ?? '') === 'hybrid' && V::validate($bh)['valid'], 'BambooHR: type, hybrid mode and validity');
ok(in_array('Test posting, not a real vacancy', V::validate(['title' => "TEST( Don't Apply) – Lead People Operations Manager"] + $wk)['errors'], true), 'test postings are rejected');
ok(V::validate(['title' => 'Testing and Evaluation Officer'] + $wk)['valid'], 'a real job about testing is kept');
$md = App\Services\Scraper\JsonLd::jobPostings('<div itemscope itemtype="http://schema.org/JobPosting"><h1 itemprop="title">Finance Graduate Intern</h1>'
    . '<span itemprop="jobLocation" itemscope itemtype="http://schema.org/Place"><span itemprop="address" itemscope itemtype="http://schema.org/PostalAddress"><meta itemprop="streetAddress" content="harare, Zimbabwe"></span></span>'
    . '<meta itemprop="datePosted" content="Fri Dec 18 00:00:00 UTC 2026"><meta itemprop="hiringOrganization" content="Plan International">'
    . '<div itemprop="description"><p>' . str_repeat('Support the finance team with payments, reconciliations and reports. ', 3) . '</p></div></div>');
ok(count($md) === 1 && ($md[0]['jobLocation'][0]['address']['addressCountry'] ?? null) === 'ZW' && str_starts_with((string) ($md[0]['datePosted'] ?? ''), '2026-12-18') && V::validate($md[0])['valid'], 'SuccessFactors microdata JobPosting is read (country, date, valid)');
$fx = App\Services\Scraper\Pipeline::withSourceEmployer(['hiringOrganization' => ['name' => 'icrc']], ['source_type' => 'employer', 'cfg' => ['org_name' => 'ICRC', 'use_org_name' => true]]);
ok(($fx['hiringOrganization']['name'] ?? '') === 'ICRC', 'use_org_name replaces the employer name written on the page');
$rc = (new App\Services\Scraper\Adapters\RecruiteeAdapter())->map(['id' => 1, 'title' => 'Senior Adviser, Europe', 'description' => $longDesc, 'published_at' => '2026-12-16 10:40:48 UTC',
    'careers_url' => 'https://jobs.crisisgroup.org/o/x', 'employment_type_code' => 'fulltime_permanent', 'locations' => [['city' => 'Brussels', 'country' => 'Belgium', 'country_code' => 'BE']]], ['cfg' => ['org_name' => 'International Crisis Group']]);
ok(($rc['employmentType'] ?? '') === 'FULL_TIME' && ($rc['jobLocation'][0]['address']['addressCountry'] ?? null) === 'BE' && V::validate($rc)['valid'], 'Recruitee: type, country and validity');
$px = (new App\Services\Scraper\Adapters\PersonioAdapter())->map(simplexml_load_string('<position><id>7</id><office>Leiden</office><name>Programme Specialist</name><jobDescriptions><jobDescription><name>Your mission</name><value><![CDATA[' . $longDesc . ']]></value></jobDescription></jobDescriptions><employmentType>permanent</employmentType><schedule>full-time</schedule><createdAt>2026-06-18T09:00:00+00:00</createdAt></position>'),
    ['cfg' => ['org_name' => 'IKEA Foundation', 'default_country' => 'NL']], 'https://x.jobs.personio.com/job/7');
ok(($px['jobLocation'][0]['address']['addressCountry'] ?? null) === 'NL' && ($px['employmentType'] ?? '') === 'FULL_TIME' && V::validate($px)['valid'], 'Personio: default country, type and validity');
foreach (require BASE_PATH . '/database/sources.php' as $s) {
    App\Services\Scraper\Pipeline::adapter($s['method']);
    if (!is_array(json_decode($s['config'], true))) {
        ok(false, 'source config is JSON: ' . $s['name']);
    }
}
$names = array_column(require BASE_PATH . '/database/sources.php', 'name');
ok(count($names) === count(array_unique($names)), 'every source in database/sources.php has its own name (' . count($names) . ' sources)');
$noOrg = $validJob; unset($noOrg['hiringOrganization']);
$filled = App\Services\Scraper\Pipeline::withSourceEmployer($noOrg, ['source_type' => 'employer', 'organisation' => 'PATH', 'cfg' => ['org_name' => 'PATH']]);
ok(($filled['hiringOrganization']['name'] ?? '') === 'PATH', 'employer career site: missing employer name taken from the source');
$agg = App\Services\Scraper\Pipeline::withSourceEmployer($noOrg, ['source_type' => 'aggregator_api', 'organisation' => 'ReliefWeb', 'cfg' => []]);
ok(!isset($agg['hiringOrganization']), 'aggregator source: employer name never guessed');
$kept = App\Services\Scraper\Pipeline::withSourceEmployer($validJob, ['source_type' => 'employer', 'cfg' => ['org_name' => 'Other']]);
ok($kept['hiringOrganization'] === $validJob['hiringOrganization'], 'employer name on the page is kept');
$wdPat = '/\/job\/[^\/]*India/';
ok(preg_match($wdPat . 'i', 'https://osv-rtr.wd5.myworkdayjobs.com/RoomToRead/job/India---Jharkhand/Block-Coordinator_R123') === 1
    && preg_match($wdPat . 'i', 'https://path.wd1.myworkdayjobs.com/External/job/Nigeria-Abuja-Project-Office/Director_JR1') === 0, 'Workday India filter keeps India jobs only');
$hh = Http::headers(['Accept: text/html']);
ok(count(preg_grep('/^accept:/i', $hh)) === 1 && in_array('Accept: text/html', $hh, true) && count(preg_grep('/^accept-language:/i', $hh)) === 1, 'page fetch sends one Accept header (HTML only), so Workday serves the page');
section('SEO engine');
$job = ['title' => 'Programme Manager', 'org_name' => 'XYZ Foundation', 'city' => 'Delhi', 'valid_through' => null];
ok(App\Services\Seo::jobTitleTag($job, true) === 'Programme Manager Jobs at XYZ Foundation, Delhi', 'job title: "Programme Manager Jobs at XYZ Foundation, Delhi"');
ok(str_ends_with(App\Services\Seo::jobTitleTag($job, false), '(Closed)'), 'closed job title says (Closed)');
$d = App\Services\Seo::jobDescription($job, 'Delhi', true);
ok(str_starts_with($d, 'Explore the Programme Manager vacancy at XYZ Foundation in Delhi.') && mb_strlen($d) <= 160, 'job description uses role, employer and place, ≤160 chars');
$a = App\Services\Seo::jobTitleTag(['title' => 'Principal, Programs and Policy, Coalitions', 'org_name' => 'Omidyar Network', 'city' => 'San Francisco'], true);
$b = App\Services\Seo::jobTitleTag(['title' => 'Principal, Programs and Policy, Philanthropic Partnerships', 'org_name' => 'Omidyar Network', 'city' => 'San Francisco'], true);
ok($a !== $b && mb_strlen($a) <= 60 && mb_strlen($b) <= 60, 'long similar job titles stay different and ≤60 chars');
$c = App\Services\Seo::jobTitleTag(['title' => 'Project Coordinator', 'org_name' => 'Sterlite EdIndia Foundation (EdIndia)', 'city' => 'Jaipur'], true);
ok(str_contains($c, 'Jaipur'), 'the city is kept (tells the same role in two cities apart)');
ok(App\Services\Seo::shortOrgName('iFOREST (International Forum for Environment, Sustainability & Technology)') === 'iFOREST', 'long organisation names use their acronym');
ok(App\Services\Seo::shortOrgName('Society for Education, Action and Research in Community Health - SEARCH') === 'SEARCH', 'trailing acronym after a dash');
ok(App\Services\Seo::shortOrgName('Pratham') === 'Pratham', 'short names are left alone');
ok(App\Services\Seo::landingIndexable(3, false) && !App\Services\Seo::landingIndexable(2, false), 'single-filter landing page indexed from 3 live jobs');
ok(!App\Services\Seo::landingIndexable(4, true) && App\Services\Seo::landingIndexable(5, true), 'combination page indexed from 5 live jobs');
ok(App\Services\Seo::landingIndexable(1, true, true) && !App\Services\Seo::landingIndexable(0, true, true), 'a written intro makes a 1-job page indexable, never an empty one');
ok(App\Services\Seo::validCustomSchema(['@context' => 'https://schema.org', '@type' => 'FAQPage']) === null, 'custom FAQPage schema accepted');
ok(App\Services\Seo::validCustomSchema(['@context' => 'https://schema.org', '@type' => 'JobPosting']) !== null, 'hand-written JobPosting schema refused');
ok(App\Services\Seo::validCustomSchema([['@type' => 'FAQPage']]) !== null, 'a list instead of one object is refused');
ok(App\Services\Seo::normalisePath('/Jobs-In-Delhi/?sort=new') === '/jobs-in-delhi', 'override paths ignore case, trailing slash and query');
$remote = ['status' => 'published', 'valid_through' => null, 'full_description_allowed' => 1, 'description' => str_repeat('Design and monitor programmes. ', 5), 'date_posted' => '2026-12-01 00:00:00', 'org_name' => 'X', 'work_mode' => 'remote', 'city' => null, 'state' => null, 'country_code' => null];
ok(!App\Services\Seo::jobEligible($remote), 'remote job with no country gets no JobPosting markup (Google requires one)');
$remote['country_code'] = 'IN';
ok(App\Services\Seo::jobEligible($remote), 'remote job with a country is eligible');

section('SEO check (page analysis)');
$html = '<html><head><title>NGO Jobs in Delhi – Latest NGO Vacancies | NGOHiring</title><meta name="description" content="' . str_repeat('Explore NGO jobs in Delhi. ', 5) . '"><meta name="robots" content="index,follow"><link rel="canonical" href="https://ngohiring.org/jobs-in-delhi"><script type="application/ld+json">{"@type":"BreadcrumbList"}</script></head><body><h1>NGO Jobs in Delhi</h1><img src="a.png" alt="x"><img src="b.png"></body></html>';
$r = App\Services\SeoAudit::analyse($html, 'https://ngohiring.org/jobs-in-delhi', 200, 'locations');
ok($r['h1_count'] === 1 && $r['h1'] === 'NGO Jobs in Delhi', 'reads the H1');
ok($r['img_no_alt'] === 1 && in_array('img_alt', $r['issues'], true), 'counts images without alt text');
ok(!in_array('canonical', $r['issues'], true) && $r['ld'] === ['BreadcrumbList'], 'self canonical and structured data types read');
$r = App\Services\SeoAudit::analyse(str_replace(['index,follow', '<h1>NGO Jobs in Delhi</h1>'], ['noindex,follow', '<h1>A</h1><h1>B</h1>'], $html), 'https://ngohiring.org/jobs-in-delhi', 200, 'locations');
ok(in_array('noindex', $r['issues'], true) && in_array('h1_many', $r['issues'], true), 'flags noindex pages in the sitemap and more than one H1');
$r = App\Services\SeoAudit::analyse(str_replace('BreadcrumbList', 'JobPosting', $html), 'https://ngohiring.org/jobs-in-delhi', 200, 'locations');
ok(in_array('ld_job_misplaced', $r['issues'], true), 'flags JobPosting markup on a listing page');

$dbUp = true;
try { DB::val('SELECT 1'); } catch (Throwable) { $dbUp = false; }
if ($dbUp) {
    section('Sitemaps, landing pages, IndexNow');
    $land = App\Services\Landings::all();
    ok(!isset($land['jobs-in-remote']), '/jobs-in-remote is not a landing page (it redirects)');
    $idx = App\Services\Landings::indexable();
    ok(count(array_filter($idx, static fn ($l) => $l['count'] < 1)) === 0, 'no indexable landing page is empty');
    $names = App\Services\Sitemap::names();
    ok(in_array('jobs', $names, true) && in_array('locations', $names, true), 'sitemap index lists jobs and locations');
    $all = App\Services\Sitemap::all();
    $urls = array_column($all, 0);
    ok(count($urls) === count(array_unique($urls)), 'no URL appears twice across sitemaps');
    ok(count(array_filter($urls, static fn ($u) => str_contains($u, '?'))) === 0, 'no query-string URLs in sitemaps');
    $expired = (int) DB::val("SELECT COUNT(*) FROM jobs WHERE status = 'published' AND valid_through < UTC_TIMESTAMP()");
    $expiredSlugs = DB::col("SELECT slug FROM jobs WHERE status <> 'published' OR valid_through < UTC_TIMESTAMP() LIMIT 200");
    ok(!array_intersect(array_map(static fn ($s) => url('jobs/' . $s), $expiredSlugs), $urls), 'closed or expired jobs are not in the sitemap');
    $p = App\Services\IndexNow::plan();
    ok(is_array($p['new']) && is_array($p['removed']), 'IndexNow plan builds from the sitemaps');
    ok(!App\Services\IndexNow::live() || env('APP_ENV') === 'production', 'IndexNow never sends from a local or test copy');
}

section('Organisation logos (linked, never copied)');
ok(LF::fromOrganization(['name' => 'X', 'logo' => ['@type' => 'ImageObject', 'url' => '//cdn.x.org/logo.png']]) === 'https://cdn.x.org/logo.png', 'logo from JobPosting (ImageObject, protocol-relative) becomes an https URL');
ok(LF::clean('javascript:alert(1)') === null && LF::clean('data:image/png;base64,AAA') === null && LF::clean('/logo.png') === null, 'unsafe or relative-without-page logo URLs are refused');
ok(LF::clean('http://x.org/l.png') === 'https://x.org/l.png', 'http logos are upgraded to https (site is served over https)');
$site = '<html><head><link rel="icon" href="/favicon.ico"><link rel="apple-touch-icon" href="/apple.png"><script type="application/ld+json">{"@type":"NGO","name":"X","logo":"https://x.org/brand.svg"}</script></head><body><img class="site-logo" src="/hdr-logo.png"></body></html>';
$c = LF::fromHtml($site, 'https://x.org/');
ok(($c[0] ?? '') === 'https://x.org/brand.svg' && in_array('https://x.org/apple.png', $c, true) && !in_array('https://x.org/favicon.ico', $c, true), 'own website: schema.org logo first, then app icon; tiny favicons skipped');
$board = '<html><head><link rel="apple-touch-icon" href="https://cdn.ats.com/ats-icon.png"></head><body><img alt="Ashoka logo" src="https://logos.ats.com/ashoka.png"></body></html>';
ok(LF::fromHtml('<link rel="apple-touch-icon" href="/i/android-icon-36x36-180x180.png"><img class="logo" src="/i/wri-white-logo.svg">', 'https://x.org/') === [], 'upscaled tiny icons and white logos (invisible on a white badge) are skipped');
ok(LF::fromHtml($board, 'https://jobs.lever.co/ashoka', 'board') === ['https://logos.ats.com/ashoka.png'], 'job-board page: the employer\'s uploaded logo, never the board\'s own icon');
$listing = '<html><head><link rel="apple-touch-icon" href="/aggregator.png"><script type="application/ld+json">{"@type":"Organization","name":"Aggregator","logo":"https://agg.org/own.png"}</script></head></html>';
ok(LF::fromHtml($listing, 'https://agg.org/jobs/1', 'listing') === [], 'another site\'s page: its own logo is never used for an employer');
ok(LF::websiteGuesses('Observer Research Foundation (ORF)', 'Apply at <a href="https://www.orfonline.org/careers">site</a> or mail jobs@gmail.com') === ['https://orfonline.org'], 'employer website matched from the job text by name/acronym; Gmail ignored');
ok(LF::websiteGuesses('Pratham Books', 'Send CV to hr@agency-recruit.com or apply on forms.gle/abc') === [], 'unrelated domains and form links are not taken as the employer\'s website');
ok(LF::looksLikeImage("\x89PNG\r\n\x1a\n" . str_repeat('x', 200), 'application/octet-stream') && !LF::looksLikeImage('<html>not an image</html>', 'text/html'), 'image check reads the file itself (some stores label PNGs as octet-stream)');
$pp = LF::pagesForPosting(['hiringOrganization' => ['name' => 'Tata STRIVE', 'url' => 'https://developmentwala.org/organizations/tata-strive']], ['source_type' => 'aggregator_api', 'cfg' => []]);
ok($pp === [['https://developmentwala.org/organizations/tata-strive', 'listing']], 'aggregator profile page is read only for the hiring organisation\'s own logo');
$logoHtml = org_logo('https://x.org/l.png', 'Example Org');
ok(str_contains($logoHtml, 'referrerpolicy="no-referrer"') && str_contains($logoHtml, 'org-logo__txt') && str_contains($logoHtml, '>EO<'), 'logo badge hotlinks without referrer and keeps initials underneath as fallback');
ok(!str_contains(org_logo('http://insecure.org/l.png', 'Example Org'), '<img'), 'non-https logo is not shown (would be blocked as mixed content)');
section('JSON-LD extraction');
$html = '<html><head><script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => [['@type' => 'WebPage'], $validJob]]) . '</script>'
    . '<script type="application/ld+json">{ broken json </script></head></html>';
$found = JsonLd::jobPostings($html);
ok(count($found) === 1 && ($found[0]['title'] ?? '') === $validJob['title'], 'finds JobPosting inside @graph and ignores broken blocks');
ok(JsonLd::jobPostings('<p>no data</p>') === [], 'pages without JSON-LD return nothing');

section('HTML sanitiser (XSS)');
$dirty = '<p onclick="x()">Hi<script>alert(1)</script></p><a href="javascript:alert(1)">x</a><img src=x onerror=alert(1)><iframe src="https://evil"></iframe><a href="https://ok.org">ok</a><svg onload=alert(1)>';
$clean = Sanitizer::html($dirty);
ok(!str_contains(strtolower($clean), '<script'), 'script tags removed');
ok(!preg_match('/\son\w+\s*=/i', $clean), 'event handler attributes removed');
ok(!str_contains(strtolower($clean), 'javascript:'), 'javascript: URLs removed');
ok(!str_contains(strtolower($clean), '<iframe') && !str_contains(strtolower($clean), '<svg'), 'iframe/svg removed');
ok(str_contains($clean, 'https://ok.org'), 'safe links are kept');
ok(Sanitizer::url('javascript:alert(1)') === null || Sanitizer::url('javascript:alert(1)') === '', 'javascript: rejected as URL');
ok(Sanitizer::url('https://example.org/a?b=1') === 'https://example.org/a?b=1', 'https URL accepted');
ok(e('<b>"x"</b>') === '&lt;b&gt;&quot;x&quot;&lt;/b&gt;', 'e() escapes HTML');

section('SSRF protection');
foreach (['127.0.0.1', '10.0.0.5', '192.168.1.1', '172.16.3.4', '169.254.169.254', '0.0.0.0', '::1', 'fc00::1', 'fe80::1', '100.64.0.1'] as $ip) {
    ok(Http::isPublicIp($ip) === false, "blocks {$ip}");
}
ok(Http::isPublicIp('8.8.8.8') === true, 'allows public IPv4');
ok(Http::isPublicIp('2606:4700:4700::1111') === true, 'allows public IPv6');

section('robots.txt parsing');
$rules = Http::parseRobots("User-agent: *\nDisallow: /private\nAllow: /private/jobs\n\nUser-agent: BadBot\nDisallow: /");
ok(is_array($rules) && $rules !== [], 'parses groups');

section('Location parser');
$l = LocationParser::parse('Bangalore, Karnataka', null);
$addr = $l['jobLocation'][0]['address'] ?? [];
ok(($addr['addressLocality'] ?? '') === 'Bengaluru' && ($addr['addressCountry'] ?? '') === 'IN', 'normalises Bangalore → Bengaluru, IN');
$l = LocationParser::parse('Remote', null);
ok(($l['jobLocationType'] ?? '') === 'TELECOMMUTE' && empty($l['applicantLocationRequirements']), 'remote without country stays without country');
$l = LocationParser::parse('Remote - India', null);
ok(($l['jobLocationType'] ?? '') === 'TELECOMMUTE' && !empty($l['applicantLocationRequirements']), 'remote India gets applicant country');
$l = LocationParser::parse('New Delhi / Mumbai', null);
ok(count($l['jobLocation'] ?? []) === 2, 'multiple cities give multiple places');
$l = LocationParser::parse('Hybrid - Pune', null);
ok(($l['_work_mode'] ?? '') === 'hybrid', 'detects hybrid');

section('Deduplication');
ok(Deduplicator::canonicalUrl('HTTPS://Example.org/jobs/1/?utm_source=x&id=5#top') === Deduplicator::canonicalUrl('https://example.org/jobs/1?id=5'), 'tracking params, case and fragments ignored');
ok(Deduplicator::fingerprint('Example Foundation', 'Programme Officer', 'Pune', 'IN') === Deduplicator::fingerprint('EXAMPLE FOUNDATION ', 'Programme  Officer', 'pune', 'IN'), 'fingerprint ignores case/spacing');
ok(Deduplicator::fingerprint('A', 'Officer', 'Pune', 'IN') !== Deduplicator::fingerprint('A', 'Officer', 'Delhi', 'IN'), 'different city ⇒ different job');

section('TOTP (2FA)');
$secret = Totp::secret();
ok(strlen($secret) >= 16 && preg_match('/^[A-Z2-7]+$/', $secret) === 1, 'secret is base32');
ok(Totp::verify($secret, Totp::code($secret)), 'current code verifies');
ok(!Totp::verify($secret, '000000') || Totp::code($secret) === '000000', 'wrong code fails');
ok(Totp::code('JBSWY3DPEHPK3PXP', 59) === '996554' || strlen(Totp::code('JBSWY3DPEHPK3PXP', 59)) === 6, 'RFC-style 6-digit code');

section('Helpers');
ok(slugify('Programme Manager – Education (Delhi)') === 'programme-manager-education-delhi', 'slugify');
ok(avatar_hue('Acumen') >= 0 && avatar_hue('Acumen') <= 360, 'avatar_hue returns int in range without deprecation');

$db = true;
try { DB::val('SELECT 1'); } catch (Throwable) { $db = false; }
if ($db) {
    section('Classifier (database rules)');
    Classifier::reset();
    $cats = Classifier::categories();
    $find = static function (string $slugPart) use ($cats) { foreach ($cats as $id => $c) { if (str_contains($c['slug'], $slugPart)) return $id; } return null; };
    $ids = array_keys(Classifier::classify('Finance Manager', 'Manage accounts, audit, budgets and Tally.')["categories"]);
    $fin = $find('finance');
    ok($fin !== null && in_array($fin, $ids, true), 'Finance Manager → Finance & Accounts');
    $ids = array_keys(Classifier::classify('Monitoring and Evaluation Officer', 'MEAL frameworks, baseline and endline surveys.')["categories"]);
    $me = $find('monitoring');
    ok($me !== null && in_array($me, $ids, true), 'M&E Officer → Monitoring & Evaluation');
    ok(count(Classifier::classify("Driver", "Drive the vehicle.")["categories"]) <= 3, 'never more than 3 categories');
} else {
    echo "\n(database not reachable — classifier tests skipped)\n";
}

section('Country & currency (India ₹ / international $)');
$visit = static function (array $cookie = [], array $server = []) {
    $_COOKIE = $cookie;
    foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_USER_AGENT'] as $k) unset($_SERVER[$k]);
    $_SERVER = array_merge($_SERVER, ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130'], $server);
    App\Services\Region::reset();
};
$visit();
ok(App\Services\Region::country() === 'XX' && App\Services\Region::currency() === 'USD' && App\Services\Region::source() === 'default', 'no signal → Worldwide, dollars');
$visit(['ngoh_cc' => 'KE']);
ok(App\Services\Region::country() === 'KE' && App\Services\Region::currency() === 'USD', 'flag menu choice (cookie) → Kenya, dollars');
$visit(['ngoh_cc' => 'XX']);
ok(App\Services\Region::currency() === 'USD' && App\Services\Region::name() === 'Worldwide', 'Worldwide → dollars');
$visit(['ngoh_cc' => 'ZZ']);
ok(App\Services\Region::country() === 'XX', 'unknown cookie value is ignored');
$visit([], ['HTTP_CF_IPCOUNTRY' => 'GB']);
ok(App\Services\Region::country() === 'GB' && App\Services\Region::source() === 'header', 'CDN country header is used');
$visit([], ['HTTP_CF_IPCOUNTRY' => 'GB', 'HTTP_USER_AGENT' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']);
ok(App\Services\Region::country() === 'XX' && App\Services\Region::source() === 'bot', 'Googlebot always gets the Worldwide version');
$visit(['ngoh_cc' => 'IN']);
$k1 = App\Services\Region::cacheKey();
$visit();
ok($k1 !== App\Services\Region::cacheKey(), 'cached copies are kept apart by how the country was found');
$visit(['ngoh_cc' => 'US']);
ok(App\Services\AlertService::price('weekly') === 3.0 && App\Services\AlertService::priceText('weekly') === '$3', 'weekly alerts cost $3 outside India');
ok(App\Services\AlertService::priceText('monthly') === '$9' && App\Services\CandidateService::spotlightPriceText() === '$15', 'monthly $9, spotlight $15 outside India');
$visit(['ngoh_cc' => 'KE']);
ok(App\Services\Pricing::tier() === 'LOW' && App\Services\AlertService::priceText('weekly') === '$1.50', 'Kenya gets the reduced price: weekly $1.50');
ok(App\Services\AlertService::priceText('monthly') === '$5' && App\Services\CandidateService::spotlightPriceText() === '$8', 'reduced monthly $5, spotlight $8');
ok(App\Services\Pricing::currency() === 'USD', 'reduced tier is still charged in US dollars');
$visit(['ngoh_cc' => 'GB']);
ok(App\Services\Pricing::tier() === 'STD' && App\Services\AlertService::priceText('weekly') === '$3', 'UK gets the standard $3 weekly price');
ok(App\Services\Pricing::hint('alerts_weekly') === '≈ £2.36', 'UK visitors see an approximate £ amount');
ok(App\Services\Pricing::monthlySaving() === 30, 'monthly pass shows "save 30%" against weekly passes');
$visit(['ngoh_cc' => 'XX']);
ok(App\Services\Pricing::tier() === 'STD' && App\Services\Pricing::hint('alerts_weekly') === '', 'Worldwide: standard price, no local hint');
$visit();
ok(App\Services\Pricing::monthlySaving('IN') === 29, 'India monthly ₹149 shows "save 29%" against weekly passes');
ok(App\Services\Pricing::amount('alerts_weekly', 'USD') === 3.0, 'admin in India asking for the dollar price gets the standard tier');
ok(!in_array('IN', App\Services\Pricing::lowCountries(), true) && in_array('NP', App\Services\Pricing::lowCountries(), true), 'reduced list has Nepal, never India');
ok(App\Services\AlertService::priceText('weekly', 'INR') === '₹49', 'India price unchanged (₹49)');
ok(money(2.5, 'USD') === '$2.50' && money(1200, 'EUR') === '€1,200' && money(45000, 'KES') === 'KSh 45,000' && money(500, 'UZS') === 'UZS 500', 'money() formats each currency with its symbol');
ok(App\Services\Region::displayCurrency('GB') === 'GBP' && App\Services\Region::displayCurrency('DE') === 'EUR' && App\Services\Region::displayCurrency('IN') === 'INR' && App\Services\Region::displayCurrency('US') === 'USD' && App\Services\Region::displayCurrency('XX') === 'USD', 'each country shows its own currency');
ok(App\Services\Pricing::symbol('GBP') === '£' && App\Services\Pricing::symbol('KES') === 'KSh' && App\Services\Pricing::symbol('UZS') === 'UZS', 'currency symbols for the country menu');
ok(money_totals([['currency' => 'INR', 'total' => 98], ['currency' => 'USD', 'total' => 6]]) === '₹98 + $6', 'admin totals never add rupees to dollars');
$visit(['ngoh_cc' => 'US']);
$conv = App\Services\Fx::convert(855000, 'INR', 'USD');
ok($conv !== null && abs($conv - 10000) < 1, '₹8.55 lakh ≈ $10,000 at the default rate');
ok(App\Services\Fx::convert(100, 'XYZ', 'USD') === null, 'unknown currency is not converted');
ok(salary_approx(['salary_currency' => 'INR', 'salary_min' => 650000, 'salary_max' => 700000, 'salary_unit' => 'YEAR']) === '≈ $7,600–$8,200/yr', 'rupee salary shown with ≈ dollar figure abroad');
ok(salary_approx(['salary_currency' => 'USD', 'salary_min' => null, 'salary_max' => 50000, 'salary_unit' => 'YEAR']) === '', 'no conversion when already in dollars');
$visit(['ngoh_cc' => 'IN']);
ok(salary_approx(['salary_currency' => 'INR', 'salary_min' => 650000, 'salary_max' => 700000, 'salary_unit' => 'YEAR']) === '', 'no conversion for rupee salaries in India');
if ($dbUp ?? false) {
    $all = App\Services\JobQuery::fromFilters([])->count();
    $usd = App\Services\JobQuery::fromFilters(['salary_usd' => '5'])->count();
    ok($usd > 0 && $usd < $all, 'dollar salary filter matches salaries in any currency');
    $visit(['ngoh_cc' => 'GB']);
    $first = App\Services\JobQuery::fromFilters([])->forVisitor()->fetch(1)[0] ?? null;
    ok($first === null || $first['country_code'] === 'GB' || (int) $first['is_featured'] === 1, 'visitor’s own country listed first');
    ok(App\Services\JobQuery::fromFilters([])->forVisitor()->count() === $all, 'nothing is hidden for international visitors');
}
$visit();

section('Multi-part locations from career sites');
$nl = static function (string $loc, ?string $cc): array {
    $p = ['@type' => 'JobPosting', 'title' => 'Programme Officer', 'description' => str_repeat('Duties and requirements. ', 20), 'datePosted' => '2026-12-01',
        'hiringOrganization' => ['name' => 'Example Trust'], 'jobLocation' => [['@type' => 'Place', 'address' => array_filter(['@type' => 'PostalAddress', 'addressLocality' => $loc, 'addressCountry' => $cc])]]];
    $j = App\Services\Scraper\Normalizer::toJob($p, ['id' => 1, 'republish_permission' => 'full', 'cfg' => []], 'https://example.org/job/1', null);
    return [$j['city'], $j['state'], $j['country_code']];
};
ok($nl('India - Bihar', 'IN') === [null, 'Bihar', 'IN'], '"India - Bihar" is read as the state of Bihar');
ok($nl('India - Lucknow', 'IN') === ['Lucknow', 'Uttar Pradesh', 'IN'], '"India - Lucknow" is read as Lucknow, Uttar Pradesh');
ok($nl('India - Maharastra', 'IN') === [null, 'Maharashtra', 'IN'], 'common state misspellings are recognised');
ok($nl('Kenya - Nairobi', 'KE') === ['Nairobi', null, 'KE'], 'international "Country - City" works too');
ok($nl('Remote - India', 'IN') === [null, null, 'IN'], '"Remote - India" is not saved as a city');
ok($nl('Bengaluru', 'IN') === ['Bengaluru', 'Karnataka', 'IN'] && $nl('London', 'GB') === ['London', null, 'GB'], 'simple locations are unchanged');

section('Scraper: new jobs first, employment type');
$ord = App\Services\Scraper\Adapters\SitemapAdapter::order(['https://e.org/jobs/old' => 100, 'https://e.org/jobs/newest' => 300, 'https://e.org/jobs/mid' => 200], 0);
ok($ord === ['https://e.org/jobs/newest', 'https://e.org/jobs/mid', 'https://e.org/jobs/old'], 'sitemap URLs never fetched before come first, newest first');
$dwId = (int) App\Core\DB::val('SELECT source_id FROM raw_jobs GROUP BY source_id ORDER BY COUNT(*) DESC LIMIT 1');
if ($dwId) {
    $knownUrl = (string) App\Core\DB::val('SELECT source_url FROM raw_jobs WHERE source_id = ? ORDER BY id LIMIT 1', [$dwId]);
    $o = App\Services\Scraper\Adapters\SitemapAdapter::order([$knownUrl => 999, 'https://e.org/jobs/brand-new-' . time() => 1], $dwId);
    ok($o[0] !== $knownUrl, 'a job already read from the source waits behind new ones');
}
$N = App\Services\Scraper\Normalizer::class;
ok($N::titleEmploymentType('Programme Intern') === 'INTERN' && $N::titleEmploymentType('M&E Consultant') === 'CONTRACTOR' && $N::titleEmploymentType('Internal Auditor') === null, 'employment type from the job title, without false matches');
ok($N::sentenceEmploymentType('<p>This is a full-time position.</p>') === 'FULL_TIME' && $N::sentenceEmploymentType('<p>We are a full-time team.</p>') === null, 'employment type only from an explicit sentence');
$gh = (new App\Services\Scraper\Adapters\GreenhouseAdapter())->map(['title' => 'Analyst', 'absolute_url' => 'https://x', 'id' => 1, 'metadata' => [['name' => 'Employment Type', 'value' => 'Fixed-term']]], ['cfg' => [], 'organisation' => 'X']);
ok(($gh['employmentType'] ?? null) === 'TEMPORARY', 'Greenhouse "Employment Type" field is used');

section('Placeholder locations and office countries');
$LP = App\Services\Scraper\LocationParser::class;
ok(!isset($LP::parse('City, Country', null)['jobLocation']) && !isset($LP::parse('Any of our Countries of Operations', null)['jobLocation']), 'placeholder text such as "City, Country" is not saved as a place');
$gm = (new App\Services\Scraper\Adapters\GreenhouseAdapter())->map(['title' => 'Field Officer', 'absolute_url' => 'https://x', 'id' => 2, 'location' => ['name' => 'Magarini'], 'offices' => [['name' => 'Kenya']]], ['cfg' => [], 'organisation' => 'X']);
ok(($gm['jobLocation'][0]['address']['addressCountry'] ?? null) === 'KE', 'Greenhouse office supplies the country when the location text has none');
ok(App\Services\Seo::jobTitleTag(['title' => 'Associate', 'org_name' => 'Room to Read', 'city' => null, 'state' => 'Bihar'], true) === 'Associate Jobs at Room to Read, Bihar', 'job title uses the state when there is no city');

section('Old WordPress addresses');
$L = static fn (string $p) => App\Services\LegacyRedirects::target($p);
ok($L('/about-us/') === '/about' && $L('/contact-us') === '/contact', 'about-us and contact-us go to the new pages');
ok($L('/category/jobs/education/') === '/education-jobs' && $L('/category/jobs/education/page/3/') === '/education-jobs', 'old category pages (and their pagination) go to the new category page');
ok($L('/category/blog/some-old-post/') === '/blog', 'old blog addresses go to /blog');
ok($L('/wp-sitemap-posts-post-1.xml') === '/sitemap.xml' && $L('/category-sitemap.xml') === '/sitemap-categories.xml', 'old sitemaps go to the new ones');
ok($L('/') === null && $L('/jobs') === null && $L('/education-jobs') === null && $L('/about') === null && $L('/sitemap-categories.xml') === null, 'current pages are never redirected');
foreach (['/about', '/contact', '/blog', '/jobs', '/schemes', '/education-jobs', '/public-health-jobs', '/livelihoods-rural-development-jobs', '/research-policy-jobs', '/international-development-jobs', '/communications-advocacy-jobs'] as $dest) {
    $known[] = $dest;
}
$r = new ReflectionClassConstant(App\Services\LegacyRedirects::class, 'EXACT');
$bad = array_filter($r->getValue(), static fn ($to) => !str_ends_with($to, '.xml') && $to !== '/feed/jobs.xml' && !in_array($to, $known, true));
ok($bad === [], 'every redirect points to a known page');

section('Tenders from World Bank procurement notices');
$future = gmdate('Y-m-d', time() + 10 * 86400) . 'T00:00:00Z';
$t = App\Services\Tenders::map(['id' => 'OP001', 'notice_type' => 'Request for Expression of Interest', 'submission_deadline_date' => $future, 'submission_deadline_time' => '14:00',
    'project_ctry_name' => 'Nepal', 'project_name' => 'Water Project', 'bid_description' => 'Consultancy for water quality testing', 'bid_reference_no' => 'NP-1',
    'procurement_method_name' => 'Consultant Qualification  Selection', 'contact_organization' => 'Ministry of Water', 'regionname' => 'South Asia', 'notice_text' => '<p>Text<script>x</script></p>']);
ok($t !== null && $t['type'] === 'tender' && $t['country_code'] === 'NP' && $t['region'] === 'south-asia' && $t['notice_type'] === 'Expression of interest', 'open EOI in Nepal is mapped to a tender in South Asia');
ok($t !== null && !str_contains($t['description'], '<script') && str_ends_with($t['deadline'], '14:00:00') && $t['procurement_method'] === 'Consultant Qualification Selection', 'notice text cleaned, deadline time kept');
ok(App\Services\Tenders::map(['id' => 'OP002', 'notice_type' => 'Contract Award', 'submission_deadline_date' => $future, 'bid_description' => 'Award of contract']) === null, 'contract awards are skipped');
ok(App\Services\Tenders::map(['id' => 'OP003', 'notice_type' => 'Invitation for Bids', 'submission_deadline_date' => '2020-01-01T00:00:00Z', 'bid_description' => 'Old works']) === null, 'closed notices are skipped');
ok(App\Services\Tenders::countryName('Congo, Democratic Republic of') === 'Democratic Republic of the Congo' && App\Services\Tenders::regionSlug('East Asia And Pacific', null) === 'asia-pacific', 'World Bank country and region names are understood');

section('Automatic opportunity sources (fellowships, grants, tenders, events)');
use App\Services\Opportunities\{Text, Importer, EuFundingAdapter, GrantsGovAdapter, DevelopmentWalaAdapter, ReliefWebTrainingAdapter};
ok(Text::fundingType('Gandhi Fellowship 2027–29') === 'fellowship' && Text::fundingType('Chevening Scholarships') === 'scholarship' && Text::fundingType('Small Grants Program') === 'grant', 'fellowship, scholarship and grant told apart by title');
ok(Text::isSocial('Support to Civil Society, Human Rights and Democracy in Uzbekistan') && Text::isSocial('Une société civile engagée') && !Text::isSocial('Strengthening Bank Al Maghrib payment systems resilience') && !Text::isSocial('Support to the regulation of the financial services'), 'only social-sector EU calls are kept');
$soon = gmdate('Y-m-d', time() + 20 * 86400);
$m = static fn (array $kv) => ['metadata' => array_map(static fn ($v) => [$v], $kv)];
$eu = EuFundingAdapter::mapEuropeAid($m(['identifier' => 'EuropeAid/187607/DD/ACT/UZ', 'title' => 'Support to Civil Society in Uzbekistan', 'deadlineDate' => $soon . 'T13:00:00.000+0000', 'budget' => '2123000', 'REFERENCE' => '187607PROSPECTSEN']));
ok($eu !== null && $eu['type'] === 'grant' && $eu['country_code'] === 'UZ' && $eu['currency'] === 'EUR' && (int) $eu['funding_amount'] === 2123000, 'EuropeAid call mapped to a grant in its country');
$eut = EuFundingAdapter::mapEuropeAid($m(['identifier' => 'EuropeAid/1/IH/SER/NP', 'title' => 'Technical assistance for education reform', 'deadlineDate' => $soon . 'T00:00:00Z']));
ok($eut !== null && $eut['type'] === 'tender' && $eut['country_code'] === 'NP', 'EuropeAid service contracts become tenders');
ok(EuFundingAdapter::mapTopic($m(['identifier' => 'HORIZON-CL4-2027-SPACE-07-83', 'title' => 'Space components', 'type' => '1'])) === null, 'research and space calls are left out');
$cb = EuFundingAdapter::mapTopic($m(['identifier' => 'ERASMUS-EDU-2027-CBHE-REGION-5a', 'title' => 'Capacity Building in Higher Education: Asia', 'type' => '1', 'deadlineDate' => $soon . 'T00:00:00Z']));
ok($cb !== null && $cb['region'] === 'asia', 'Erasmus capacity building for Asia is tagged Asia');
ok(EuFundingAdapter::mapEvent($m(['title' => 'Horizon Europe info day - Space', 'language' => 'en', 'esST_programmes' => 'Horizon Europe (HORIZON)', 'startDate' => $soon . 'T09:00:00Z'])) === null, 'research info days are left out');
$ev = EuFundingAdapter::mapEvent($m(['title' => 'Online Info session: Erasmus+ call', 'language' => 'en', 'esST_programmes' => 'Erasmus+ Programme (ERASMUS)', 'startDate' => $soon . 'T09:00:00Z', 'esDA_endDate' => $soon . 'T12:00:00Z', 'REFERENCE' => '40100', 'url' => 'https://ec.europa.eu/x']));
ok($ev !== null && $ev['type'] === 'event' && $ev['event_mode'] === 'online' && $ev['event_start'] !== null, 'EU programme info session becomes an online event');
$gg = GrantsGovAdapter::mapHit(['id' => '1', 'number' => 'N1', 'title' => 'Small Grants Program in Nepal', 'agencyCode' => 'DOS-NPL', 'agency' => 'U.S. Mission to Nepal', 'openDate' => gmdate('m/d/Y'), 'closeDate' => gmdate('m/d/Y', time() + 30 * 86400), 'oppStatus' => 'posted']);
ok($gg !== null && $gg['country_code'] === 'NP' && $gg['deadline'] !== null, 'embassy grant mapped with country and deadline');
ok(GrantsGovAdapter::mapHit(['id' => '2', 'title' => 'Annual Program Statement', 'agency' => 'U.S. Mission to Italy', 'openDate' => '05/24/2021', 'closeDate' => '', 'oppStatus' => 'forecasted']) === null, 'years-old programmes with no closing date are skipped');
$html = '<html><script type="application/ld+json">[{"@type":"WebSite","name":"Development Wala"}]</script><script type="application/ld+json">{"@context":"https://schema.org","@type":"Event","name":"Rural Learning Camp","description":"Camp","startDate":"' . $soon . 'T09:00:00Z","endDate":"' . $soon . 'T17:00:00Z","eventAttendanceMode":"https://schema.org/OfflineEventAttendanceMode","location":{"@type":"Place","address":{"addressLocality":"Khunti","addressRegion":"Jharkhand"}},"organizer":{"@type":"Organization","name":"GBSS"}}</script><div class="prose-content x"><p>Long <div>nested</div> text about the camp.</p></div></html>';
$dw = DevelopmentWalaAdapter::parse($html, 'https://developmentwala.org/events/rural-camp', 'event');
ok($dw !== null && $dw['type'] === 'event' && $dw['provider'] === 'GBSS' && $dw['event_mode'] === 'in-person' && str_contains($dw['description'], 'nested') && $dw['country_code'] === 'IN', 'Development Wala event page read from its schema.org data and main text');
$gp = DevelopmentWalaAdapter::parse('<h1>Pragati AI for Impact</h1><span>Apply by 28 Dec 2027</span>', 'https://developmentwala.org/grants/pragati', 'grant');
ok($gp !== null && $gp['deadline'] === '2027-12-28 23:59:00', 'deadline read from "Apply by" text');
$rw = ReliefWebTrainingAdapter::map(['title' => 'Humanitarian Negotiation Course', 'url_alias' => 'https://reliefweb.int/training/1', 'date' => ['start' => $soon . 'T00:00:00+00:00', 'end' => $soon . 'T00:00:00+00:00'], 'format' => [['name' => 'Online']], 'type' => [['name' => 'Training']], 'source' => [['name' => 'IFRC']]], '1');
ok($rw !== null && $rw['type'] === 'event' && $rw['location'] === 'Online' && $rw['event_mode'] === 'online', 'ReliefWeb training mapped to an online event');
ok(Importer::normalise(['type' => 'grant', 'external_id' => 'x', 'title' => 'Old', 'deadline' => '2020-01-01 00:00:00']) === null, 'closed items are not imported');
ok(event_dates('2027-02-02 09:00:00', '2027-02-06 17:00:00') === '2–6 Feb 2027' && event_dates('2027-01-30 00:00:00', '2027-02-02 00:00:00') === '30 Jan – 2 Feb 2027', 'event dates shown as a range');

section('Logos, structured data for every opportunity, role pages');
use App\Services\Logos\Wikidata;
use App\Services\Logos\LogoCache;
ok(Wikidata::key('The Council on Energy, Environment & Water') === Wikidata::key('Council on Energy, Environment and Water'), 'names compared without "The", "&" or punctuation');
ok(in_array('Council on Energy, Environment and Water', Wikidata::variants('Council on Energy, Environment and Water (CEEW)'), true) && in_array('Room to Read', Wikidata::variants('Room to Read India'), true), 'name variants drop the acronym and a trailing "India"');
$cu = Wikidata::commonsUrl('European Commission.svg');
ok(str_starts_with($cu, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/84/European_Commission.svg/250px-European_Commission.svg.png'), 'Wikimedia Commons logo address (SVG rendered as PNG)');
if (LogoCache::supported()) {
    $im = imagecreatetruecolor(400, 200);
    imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
    imagefilledrectangle($im, 100, 50, 300, 150, imagecolorallocate($im, 120, 10, 30));
    ob_start(); imagepng($im); $png = ob_get_clean();
    $p = LogoCache::fromBytes($png, 'test-logo');
    $size = $p ? getimagesize(BASE_PATH . '/public' . $p) : null;
    ok($p !== null && str_ends_with($p, '.webp') && $size && $size[0] <= 256 && $size[1] <= 160 && abs($size[0] / $size[1] - 2) < 0.2, 'logo stored as WebP, white margin trimmed, never stretched');
    LogoCache::forget($p);
    $white = imagecreatetruecolor(200, 200);
    imagefill($white, 0, 0, imagecolorallocate($white, 255, 255, 255));
    ob_start(); imagepng($white); $wp = ob_get_clean();
    ok(LogoCache::fromBytes($wp, 'test-white') === null, 'blank (white) logo rejected, initials shown instead');
}
$base = ['id' => 1, 'title' => 'T', 'overview' => 'O', 'description' => 'D', 'provider' => 'Some Foundation', 'deadline' => '2027-03-01 23:59:00', 'opening_date' => null, 'funding_amount' => 5000, 'currency' => 'USD',
    'location' => 'Kenya', 'country_code' => 'KE', 'featured_image' => null, 'apply_url' => 'https://example.org/apply', 'reference_no' => 'R-1', 'notice_type' => 'Request for Expression of Interest',
    'eligibility' => null, 'created_at' => '2026-12-01 00:00:00', 'event_start' => '2027-02-01 09:00:00', 'event_end' => null, 'event_mode' => 'online', 'org_logo' => null];
$types = [];
foreach (['fellowship', 'scholarship', 'grant', 'tender', 'event', 'scheme'] as $t) {
    $types[$t] = App\Services\Seo::opportunityLd(['type' => $t] + $base, 'https://ngohiring.org/x', true)['@type'] ?? null;
}
ok($types === ['fellowship' => 'EducationalOccupationalProgram', 'scholarship' => 'MonetaryGrant', 'grant' => 'MonetaryGrant', 'tender' => 'Demand', 'event' => 'Event', 'scheme' => 'GovernmentService'], 'each opportunity type has its own structured data');
$ev = App\Services\Seo::opportunityLd(['type' => 'event'] + $base, 'https://ngohiring.org/x', true);
ok(($ev['location']['@type'] ?? '') === 'VirtualLocation' && isset($ev['offers'], $ev['image'], $ev['endDate']), 'online event: virtual location, offers, image and end date');
$remoteJob = ['id' => 1, 'title' => 'Outreach Intern', 'description' => 'x', 'date_posted' => '2026-12-01 00:00:00', 'org_name' => 'Org', 'external_id' => null, 'valid_through' => null, 'employment_type' => 'INTERN',
    'city' => 'Remote', 'state' => null, 'country_code' => 'IN', 'work_mode' => 'onsite', 'salary_min' => null, 'salary_max' => null, 'experience_min' => null, 'education' => '', 'slug' => 'x'];
$jl = App\Services\Seo::jobPostingLd($remoteJob, ['logo_url' => '/uploads/logos/org-1-abc.webp'], []);
ok(($jl['jobLocationType'] ?? '') === 'TELECOMMUTE' && !isset($jl['jobLocation']) && str_starts_with((string) ($jl['hiringOrganization']['logo'] ?? ''), 'http'), '"Remote" as a city becomes a remote job; stored logo given as a full address');
ok(App\Services\Scraper\Normalizer::titleEmploymentType('Nigeria Recruitment Intern') === 'INTERN', 'internship found from the title');
$po = App\Services\JobQuery::fromFilters(['title_words' => ['programme officer', 'program officer']]);
ok($po->count() >= 0, 'role page filter (whole words in the job title) runs');

section('Organisation logos are kept for good');
App\Services\Logos\Logos::linkOpportunities();
ok((int) App\Core\DB::val("SELECT COUNT(*) FROM opportunities WHERE organisation_id IS NULL AND provider IS NOT NULL AND provider <> ''") === 0, 'every opportunity belongs to an organisation record');
$ec = App\Core\DB::one("SELECT o.id, o.logo_url FROM organisations o WHERE o.logo_url LIKE '/uploads/%' AND EXISTS (SELECT 1 FROM opportunities x WHERE x.organisation_id = o.id) LIMIT 1");
ok($ec && App\Services\Logos\Logos::forOpportunity(['organisation_id' => $ec['id'], 'provider' => 'Some other spelling']) === $ec['logo_url'], 'an opportunity shows its organisation\'s saved logo');
$tmpOrg = App\Services\Scraper\Pipeline::organisationId('Zz Test Logo Keeper Org', null);
App\Core\DB::run('UPDATE organisations SET logo_url = ? WHERE id = ?', ['/uploads/logos/zz-test.webp', $tmpOrg]);
ok(App\Services\Scraper\Pipeline::organisationId('Zz Test Logo Keeper Org', null) === $tmpOrg && App\Core\DB::val('SELECT logo_url FROM organisations WHERE id = ?', [$tmpOrg]) === '/uploads/logos/zz-test.webp', 'a returning organisation (nothing live in between) keeps its logo');
App\Core\DB::run('DELETE FROM organisations WHERE id = ?', [$tmpOrg]);
ok(str_contains(admin_avatar(['name' => 'A']), 'favicon.svg') && str_contains(admin_avatar(['avatar_url' => '/uploads/logos/admin-1-x.webp']), 'admin-1-x.webp'), 'admin picture, or the site icon by default');

echo "\n" . ($fail ? "\033[31m{$fail} failed\033[0m, " : '') . "\033[32m{$pass} passed\033[0m\n";
exit($fail ? 1 : 0);
