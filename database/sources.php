<?php
/**
 * Example source registry entries. Every entry below was checked against the live
 * official endpoint on the date of build. Review each source's terms before enabling
 * full-description republication (republish_permission = 'full').
 */
$sources = [
    [
        'name' => 'GiveDirectly (Greenhouse job board API)',
        'organisation' => 'GiveDirectly',
        'base_url' => 'https://www.givedirectly.org',
        'careers_url' => 'https://job-boards.greenhouse.io/givedirectly',
        'source_type' => 'employer',
        'method' => 'greenhouse',
        'config' => json_encode(['board' => 'givedirectly', 'org_name' => 'GiveDirectly', 'org_website' => 'https://www.givedirectly.org']),
        'allowed_hosts' => 'boards-api.greenhouse.io,job-boards.greenhouse.io',
        'terms_notes' => 'Official Greenhouse public Job Board API published by the employer. Listing data is public. Full-text republication not explicitly licensed: keep summary_only unless permission is obtained. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1500,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'Acumen (Greenhouse job board API)',
        'organisation' => 'Acumen',
        'base_url' => 'https://acumen.org',
        'careers_url' => 'https://job-boards.greenhouse.io/acumen',
        'source_type' => 'employer',
        'method' => 'greenhouse',
        'config' => json_encode(['board' => 'acumen', 'org_name' => 'Acumen', 'org_website' => 'https://acumen.org']),
        'allowed_hosts' => 'boards-api.greenhouse.io,job-boards.greenhouse.io',
        'terms_notes' => 'Official Greenhouse public Job Board API. Keep summary_only unless permission is obtained. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1500,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'ReliefWeb Jobs API (India)',
        'organisation' => 'ReliefWeb (UN OCHA)',
        'base_url' => 'https://reliefweb.int',
        'careers_url' => 'https://reliefweb.int/jobs',
        'source_type' => 'aggregator_api',
        'method' => 'reliefweb',
        'config' => json_encode(['appname' => '', 'countries' => ['India'], 'limit' => 50]),
        'allowed_hosts' => 'api.reliefweb.int,reliefweb.int',
        'terms_notes' => 'Requires an approved appname from https://apidoc.reliefweb.int/#appname. ReliefWeb content terms: attribute ReliefWeb and the original organisation; link to the original posting.',
        'republish_permission' => 'summary_only',
        'rate_limit_ms' => 2000,
        'max_items' => 50,
        'auto_publish' => 1,
        'enabled' => 0,
    ],
[
        'name' => 'Development Wala job board (sitemap + JobPosting data)',
        'organisation' => 'Development Wala',
        'base_url' => 'https://developmentwala.org',
        'careers_url' => 'https://developmentwala.org/jobs',
        'source_type' => 'aggregator_api',
        'method' => 'sitemap',
        'config' => json_encode(['sitemap_url' => 'https://developmentwala.org/sitemap.xml', 'url_pattern' => '/developmentwala\.org\/(jobs|internships|consultancies|volunteer|fellowships)\/[^\/?]+$/']),
        'allowed_hosts' => 'developmentwala.org,www.developmentwala.org',
        'terms_notes' => 'Sister job board run by the same founder (Development Wala). robots.txt allows /jobs, /internships, /fellowships etc. (checked Dec 2026). Each page publishes schema.org JobPosting data. Grants pages have no JobPosting data and are not imported.',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1000,
        'max_items' => 150,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'IDinsight (Ashby job board API)',
        'organisation' => 'IDinsight',
        'base_url' => 'https://www.idinsight.org',
        'careers_url' => 'https://jobs.ashbyhq.com/idinsight',
        'source_type' => 'employer',
        'method' => 'ashby',
        'config' => json_encode(array (
  'board' => 'idinsight',
  'org_name' => 'IDinsight',
  'org_website' => 'https://www.idinsight.org',
)),
        'allowed_hosts' => 'api.ashbyhq.com,jobs.ashbyhq.com',
        'terms_notes' => 'Official Ashby public Job Posting API published by the employer. Verified live on 13 Dec 2026. Full-text republication not explicitly licensed: keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1500,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'Ashoka (Lever postings API)',
        'organisation' => 'Ashoka',
        'base_url' => 'https://www.ashoka.org',
        'careers_url' => 'https://jobs.lever.co/ashoka',
        'source_type' => 'employer',
        'method' => 'lever',
        'config' => json_encode(array (
  'site' => 'ashoka',
  'org_name' => 'Ashoka',
  'org_website' => 'https://www.ashoka.org',
)),
        'allowed_hosts' => 'api.lever.co,jobs.lever.co',
        'terms_notes' => 'Official Lever public Postings API published by the employer. Verified live on 13 Dec 2026. Full-text republication not explicitly licensed: keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1500,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'Teach For All (Greenhouse job board API)',
        'organisation' => 'Teach For All',
        'base_url' => 'https://teachforall.org',
        'careers_url' => 'https://job-boards.greenhouse.io/teachforall',
        'source_type' => 'employer',
        'method' => 'greenhouse',
        'config' => json_encode(array (
  'board' => 'teachforall',
  'org_name' => 'Teach For All',
  'org_website' => 'https://teachforall.org',
)),
        'allowed_hosts' => 'boards-api.greenhouse.io,job-boards.greenhouse.io',
        'terms_notes' => 'Official Greenhouse public Job Board API published by the employer. Verified live on 13 Dec 2026. Full-text republication not explicitly licensed: keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1500,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'One Acre Fund (Greenhouse job board API)',
        'organisation' => 'One Acre Fund',
        'base_url' => 'https://oneacrefund.org',
        'careers_url' => 'https://job-boards.greenhouse.io/oneacrefund',
        'source_type' => 'employer',
        'method' => 'greenhouse',
        'config' => json_encode(array (
  'board' => 'oneacrefund',
  'org_name' => 'One Acre Fund',
  'org_website' => 'https://oneacrefund.org',
)),
        'allowed_hosts' => 'boards-api.greenhouse.io,job-boards.greenhouse.io',
        'terms_notes' => 'Official Greenhouse public Job Board API published by the employer. Mostly Africa-based roles. Verified live on 13 Dec 2026. Full-text republication not explicitly licensed: keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1500,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'Omidyar Network (Greenhouse job board API)',
        'organisation' => 'Omidyar Network',
        'base_url' => 'https://omidyar.com',
        'careers_url' => 'https://job-boards.greenhouse.io/omidyarnetwork',
        'source_type' => 'employer',
        'method' => 'greenhouse',
        'config' => json_encode(array (
  'board' => 'omidyarnetwork',
  'org_name' => 'Omidyar Network',
  'org_website' => 'https://omidyar.com',
)),
        'allowed_hosts' => 'boards-api.greenhouse.io,job-boards.greenhouse.io',
        'terms_notes' => 'Official Greenhouse public Job Board API published by the employer. Verified live on 13 Dec 2026. Full-text republication not explicitly licensed: keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1500,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'Dimagi (Greenhouse job board API)',
        'organisation' => 'Dimagi',
        'base_url' => 'https://www.dimagi.com',
        'careers_url' => 'https://job-boards.greenhouse.io/dimagi',
        'source_type' => 'employer',
        'method' => 'greenhouse',
        'config' => json_encode(array (
  'board' => 'dimagi',
  'org_name' => 'Dimagi',
  'org_website' => 'https://www.dimagi.com',
)),
        'allowed_hosts' => 'boards-api.greenhouse.io,job-boards.greenhouse.io',
        'terms_notes' => 'Official Greenhouse public Job Board API published by the employer. Verified live on 13 Dec 2026. Full-text republication not explicitly licensed: keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 1500,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'Room to Read (Workday careers site)',
        'organisation' => 'Room to Read',
        'base_url' => 'https://www.roomtoread.org',
        'careers_url' => 'https://osv-rtr.wd5.myworkdayjobs.com/RoomToRead',
        'source_type' => 'employer',
        'method' => 'sitemap',
        'config' => json_encode(array (
  'sitemap_url' => 'https://osv-rtr.wd5.myworkdayjobs.com/RoomToRead/siteMap.xml',
  'org_name' => 'Room to Read',
  'org_website' => 'https://www.roomtoread.org',
)),
        'allowed_hosts' => 'osv-rtr.wd5.myworkdayjobs.com',
        'terms_notes' => 'Employer\'s official Workday careers site. robots.txt allows /RoomToRead/ and publishes the job sitemap; each job page carries JobPosting data. All jobs worldwide are taken (the India-only filter was removed on 23 Dec 2026). Verified 13 Dec 2026. Keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 4000,
        'max_items' => 50,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'PATH (Workday careers site)',
        'organisation' => 'PATH',
        'base_url' => 'https://www.path.org',
        'careers_url' => 'https://path.wd1.myworkdayjobs.com/External',
        'source_type' => 'employer',
        'method' => 'sitemap',
        'config' => json_encode(array (
  'sitemap_url' => 'https://path.wd1.myworkdayjobs.com/External/siteMap.xml',
  'org_name' => 'PATH',
  'org_website' => 'https://www.path.org',
)),
        'allowed_hosts' => 'path.wd1.myworkdayjobs.com',
        'terms_notes' => 'Employer\'s official Workday careers site. robots.txt allows /External/ and publishes the job sitemap; each job page carries JobPosting data. All jobs worldwide are taken (the India-only filter was removed on 23 Dec 2026). Verified 13 Dec 2026. Keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 4000,
        'max_items' => 50,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'WRI India (Workday careers site)',
        'organisation' => 'WRI India',
        'base_url' => 'https://wri-india.org',
        'careers_url' => 'https://wri.wd501.myworkdayjobs.com/WRI_India',
        'source_type' => 'employer',
        'method' => 'sitemap',
        'config' => json_encode(array (
  'sitemap_url' => 'https://wri.wd501.myworkdayjobs.com/WRI_India/siteMap.xml',
  'org_name' => 'WRI India',
  'org_website' => 'https://wri-india.org',
)),
        'allowed_hosts' => 'wri.wd501.myworkdayjobs.com',
        'terms_notes' => 'Employer\'s official Workday careers site. robots.txt allows /WRI_India/ and publishes the job sitemap; each job page carries JobPosting data. Verified 13 Dec 2026. Keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 4000,
        'max_items' => 50,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'Gates Foundation (Workday careers site)',
        'organisation' => 'Gates Foundation',
        'base_url' => 'https://www.gatesfoundation.org',
        'careers_url' => 'https://gatesfoundation.wd1.myworkdayjobs.com/Gates',
        'source_type' => 'employer',
        'method' => 'sitemap',
        'config' => json_encode(array (
  'sitemap_url' => 'https://gatesfoundation.wd1.myworkdayjobs.com/Gates/siteMap.xml',
  'org_name' => 'Gates Foundation',
  'org_website' => 'https://www.gatesfoundation.org',
)),
        'allowed_hosts' => 'gatesfoundation.wd1.myworkdayjobs.com',
        'terms_notes' => 'Employer\'s official Workday careers site. robots.txt allows /Gates/ and publishes the job sitemap; each job page carries JobPosting data. All jobs worldwide are taken (the India-only filter was removed on 23 Dec 2026). Verified 13 Dec 2026. Keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 4000,
        'max_items' => 50,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'World Vision International (Workday careers site)',
        'organisation' => 'World Vision International',
        'base_url' => 'https://www.wvi.org',
        'careers_url' => 'https://worldvision.wd1.myworkdayjobs.com/WorldVisionInternational',
        'source_type' => 'employer',
        'method' => 'sitemap',
        'config' => json_encode(array (
  'sitemap_url' => 'https://worldvision.wd1.myworkdayjobs.com/WorldVisionInternational/siteMap.xml',
  'org_name' => 'World Vision International',
  'org_website' => 'https://www.wvi.org',
)),
        'allowed_hosts' => 'worldvision.wd1.myworkdayjobs.com',
        'terms_notes' => 'Employer\'s official Workday careers site. robots.txt allows /WorldVisionInternational/ and publishes the job sitemap; each job page carries JobPosting data. All jobs worldwide are taken (the India-only filter was removed on 23 Dec 2026). Verified 13 Dec 2026. Keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 4000,
        'max_items' => 50,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
    [
        'name' => 'FHI 360 (Workday careers site)',
        'organisation' => 'FHI 360',
        'base_url' => 'https://www.fhi360.org',
        'careers_url' => 'https://fhi.wd1.myworkdayjobs.com/FHI_360_External_Career_Portal',
        'source_type' => 'employer',
        'method' => 'sitemap',
        'config' => json_encode(array (
  'sitemap_url' => 'https://fhi.wd1.myworkdayjobs.com/FHI_360_External_Career_Portal/siteMap.xml',
  'org_name' => 'FHI 360',
  'org_website' => 'https://www.fhi360.org',
)),
        'allowed_hosts' => 'fhi.wd1.myworkdayjobs.com',
        'terms_notes' => 'Employer\'s official Workday careers site. robots.txt allows /FHI_360_External_Career_Portal/ and publishes the job sitemap; each job page carries JobPosting data. All jobs worldwide are taken (the India-only filter was removed on 23 Dec 2026). Verified 13 Dec 2026. Keep summary_only unless the employer gives permission. 13 Dec 2026: full description enabled by the site owner (employer\'s own job board; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => 4000,
        'max_items' => 50,
        'auto_publish' => 1,
        'enabled' => 1,
    ],
];

/*
 * 23 Dec 2026: major international NGOs, foundations, UN agencies, climate and Asian organisations, each read from
 * its own official careers system. Every one was checked live that day: robots.txt allows it and the jobs came back.
 * As with the sources above, the site owner chose to show the full description (employer's own careers site; every
 * listing credits and links to the employer).
 */
$add = static function (string $org, string $site, string $method, array $cfg, string $careers, string $hosts, string $how, array $o = []) use (&$sources): void {
    $sources[] = [
        'name' => $o['name'] ?? ($org . ' (' . $how . ')'),
        'organisation' => $org,
        'base_url' => $site,
        'careers_url' => $careers,
        'source_type' => $o['type'] ?? 'employer',
        'method' => $method,
        'config' => json_encode($cfg + ['org_name' => $org, 'org_website' => $site], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'allowed_hosts' => $hosts,
        'terms_notes' => 'Employer\'s official careers system (' . $how . '), public and unauthenticated; robots.txt allows it. Verified live on 23 Dec 2026. Full description enabled by the site owner (employer\'s own careers site; every listing credits and links to the employer).',
        'republish_permission' => 'full',
        'rate_limit_ms' => $o['rate'] ?? 1500,
        'max_items' => $o['max'] ?? 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ];
};

// Greenhouse, Lever and Ashby job board APIs (one request returns every job).
foreach ([
    ['GiveWell', 'https://www.givewell.org', 'givewell'],
    ['Wikimedia Foundation', 'https://wikimediafoundation.org', 'wikimedia'],
    ['Human Rights Watch', 'https://www.hrw.org', 'humanrightswatch'],
    ['ONE Campaign', 'https://www.one.org', 'onecampaign'],
    ['Educate!', 'https://www.experienceeducate.org', 'educate'],
    ['Luminate', 'https://luminategroup.com', 'luminate'],
    ['Resolve to Save Lives', 'https://resolvetosavelives.org', 'resolvetosavelives'],
    ['Code for America', 'https://codeforamerica.org', 'codeforamerica'],
    ['Khan Academy', 'https://www.khanacademy.org', 'khanacademy'],
    ['Candid', 'https://candid.org', 'candid'],
] as [$org, $site, $board]) {
    $add($org, $site, 'greenhouse', ['board' => $board], 'https://job-boards.greenhouse.io/' . $board, 'boards-api.greenhouse.io,job-boards.greenhouse.io', 'Greenhouse job board API');
}
$add('charity: water', 'https://www.charitywater.org', 'lever', ['site' => 'charitywater'], 'https://jobs.lever.co/charitywater', 'api.lever.co,jobs.lever.co', 'Lever postings API');
$add('World Relief', 'https://worldrelief.org', 'lever', ['site' => 'wr'], 'https://jobs.lever.co/wr', 'api.lever.co,jobs.lever.co', 'Lever postings API');
$add('Centre for Effective Altruism', 'https://www.centreforeffectivealtruism.org', 'ashby', ['board' => 'centreforeffectivealtruism'], 'https://jobs.ashbyhq.com/centreforeffectivealtruism', 'api.ashbyhq.com,jobs.ashbyhq.com', 'Ashby job board API');

// Oracle Recruiting Cloud career sites (job list + one details request per job).
foreach ([
    ['Save the Children International', 'https://www.savethechildren.net', 'hcri.fa.em2.oraclecloud.com', 'CX_1', 'employer'],
    ['Catholic Relief Services', 'https://www.crs.org', 'eipn.fa.us2.oraclecloud.com', 'CX_1', 'employer'],
    ['Norwegian Refugee Council', 'https://www.nrc.no', 'ekum.fa.em2.oraclecloud.com', 'CX_2019', 'employer'],
    ['International Organization for Migration (IOM)', 'https://www.iom.int', 'fa-evlj-saasfaprod1.fa.ocs.oraclecloud.com', 'CX_1001', 'multilateral'],
    ['UNFPA', 'https://www.unfpa.org', 'estm.fa.em2.oraclecloud.com', 'CX_2003', 'multilateral'],
    ['Abt Global', 'https://www.abtglobal.com', 'egpy.fa.us2.oraclecloud.com', 'JoinAbt', 'employer'],
] as [$org, $site, $host, $siteNo, $type]) {
    $add($org, $site, 'oracle', ['host' => $host, 'site' => $siteNo], 'https://' . $host . '/hcmUI/CandidateExperience/en/sites/' . $siteNo . '/requisitions', $host, 'Oracle Recruiting Cloud', ['type' => $type, 'rate' => 1000, 'max' => 120]);
}

// Workday career sites: the job sitemap, then each job page's JobPosting data. Workday asks for a slow pace.
foreach ([
    ['International Rescue Committee', 'https://www.rescue.org', 'theirc.wd1.myworkdayjobs.com', 'External_Careers'],
    ['Compassion International', 'https://www.compassion.com', 'compassion.wd5.myworkdayjobs.com', 'CompassionCareers'],
    ['The Global Fund', 'https://www.theglobalfund.org', 'theglobalfund.wd1.myworkdayjobs.com', 'External'],
    ['Habitat for Humanity International', 'https://www.habitat.org', 'habitat.wd12.myworkdayjobs.com', 'External'],
    ['Ford Foundation', 'https://www.fordfoundation.org', 'fordfoundation.wd1.myworkdayjobs.com', 'FordFoundationCareerPage'],
    ['MacArthur Foundation', 'https://www.macfound.org', 'macfound.wd1.myworkdayjobs.com', 'MAC_FOUND_EXT_CAREERS'],
    ['Open Society Foundations', 'https://www.opensocietyfoundations.org', 'osfglobal.wd5.myworkdayjobs.com', 'OSF'],
    ['Wellcome', 'https://wellcome.org', 'wellcome.wd3.myworkdayjobs.com', 'Wellcome'],
    ['World Resources Institute', 'https://www.wri.org', 'wri.wd501.myworkdayjobs.com', 'WRI'],
    ['RMI', 'https://rmi.org', 'rockymountain.wd1.myworkdayjobs.com', 'RMI'],
    ['Ipas', 'https://www.ipas.org', 'ipas.wd5.myworkdayjobs.com', 'Ipas'],
] as [$org, $site, $host, $board]) {
    $add($org, $site, 'sitemap', ['sitemap_url' => 'https://' . $host . '/' . $board . '/siteMap.xml'], 'https://' . $host . '/' . $board, $host, 'Workday careers site', ['rate' => 4000, 'max' => 25]);
}

// SAP SuccessFactors career sites: the site's sitemap lists every job page, each with JobPosting data.
foreach ([
    ['Plan International', 'https://plan-international.org', 'jobs.plan-international.org', 'employer'],
    ['International Committee of the Red Cross (ICRC)', 'https://www.icrc.org', 'careers.icrc.org', 'employer'],
    ['UNESCO', 'https://www.unesco.org', 'careers.unesco.org', 'multilateral'],
    ['UNIDO', 'https://www.unido.org', 'careers.unido.org', 'multilateral'],
    ['International Telecommunication Union (ITU)', 'https://www.itu.int', 'jobs.itu.int', 'multilateral'],
    ['Islamic Development Bank (IsDB)', 'https://www.isdb.org', 'careers.isdb.org', 'multilateral'],
    ['Council of Europe Development Bank (CEB)', 'https://coebank.org', 'jobs.coebank.org', 'multilateral'],
] as [$org, $site, $host, $type]) {
    $add($org, $site, 'sitemap', ['sitemap_url' => 'https://' . $host . '/sitemap.xml', 'url_pattern' => '/\/job\//', 'use_org_name' => true], 'https://' . $host . '/', $host, 'SuccessFactors careers site', ['type' => $type, 'rate' => 3000, 'max' => 40]);
}
$add('ACTED', 'https://www.acted.org', 'sitemap', ['sitemap_url' => 'https://joinus.acted.org/sitemap.xml', 'url_pattern' => '/\/jobs\/\d+-/', 'use_org_name' => true], 'https://joinus.acted.org/en-GB/jobs', 'joinus.acted.org', 'Teamtailor careers site', ['rate' => 2000, 'max' => 40]);

// Jobvite and JazzHR careers pages: the job list page, then each job page's JobPosting data.
foreach ([
    ['Prosper Global (formerly Mercy Corps)', 'https://www.prosperglobal.org', 'prosperglobal'],
    ['Heifer International', 'https://www.heifer.org', 'heifer'],
    ['Earthjustice', 'https://earthjustice.org', 'earthjustice'],
] as [$org, $site, $slug]) {
    $add($org, $site, 'jsonld', ['listing_urls' => ['https://jobs.jobvite.com/' . $slug . '/jobs'], 'link_pattern' => '/jobs\.jobvite\.com\/' . $slug . '\/job\//', 'max_listing_pages' => 1], 'https://jobs.jobvite.com/' . $slug . '/jobs', 'jobs.jobvite.com', 'Jobvite careers site', ['rate' => 2000, 'max' => 50]);
}
foreach ([
    ['Living Goods', 'https://livinggoods.org', 'livinggoods'],
    ['Last Mile Health', 'https://lastmilehealth.org', 'lastmilehealth'],
    ['IREX', 'https://www.irex.org', 'irex'],
] as [$org, $site, $slug]) {
    $add($org, $site, 'jsonld', ['listing_urls' => ['https://' . $slug . '.applytojob.com/apply'], 'link_pattern' => '/applytojob\.com\/apply\/[A-Za-z0-9]{6,}\//', 'max_listing_pages' => 1], 'https://' . $slug . '.applytojob.com/apply', $slug . '.applytojob.com', 'JazzHR careers site', ['rate' => 2000, 'max' => 50]);
}

// Workable and BambooHR job APIs.
foreach ([
    ['Trócaire', 'https://www.trocaire.org', 'trocaire'],
    ['Children\'s Investment Fund Foundation (CIFF)', 'https://ciff.org', 'ciff'],
    ['Evidence Action', 'https://www.evidenceaction.org', 'evidence-action'],
] as [$org, $site, $acc]) {
    $add($org, $site, 'workable', ['account' => $acc], 'https://apply.workable.com/' . $acc . '/', 'apply.workable.com', 'Workable job board API');
}
foreach ([
    ['ActionAid International', 'https://actionaid.org', 'actionaidinternational'],
    ['350.org', 'https://350.org', '350'],
] as [$org, $site, $co]) {
    $add($org, $site, 'bamboohr', ['company' => $co], 'https://' . $co . '.bamboohr.com/careers', $co . '.bamboohr.com', 'BambooHR careers API', ['rate' => 1500, 'max' => 50]);
}

// Second batch, also checked live on 23 Dec 2026: humanitarian, rights, health, women's funds, climate and philanthropy.
foreach ([
    ['Human Appeal', 'https://humanappeal.org.uk', 'humanappeal'],
    ['IsraAID', 'https://www.israaid.org', 'israaid'],
    ['Refugees International', 'https://www.refugeesinternational.org', 'refugeesinternational'],
    ['Asylum Access', 'https://asylumaccess.org', 'asylumaccessco'],
    ['African Wildlife Foundation', 'https://www.awf.org', 'awf'],
    ['Digital Green', 'https://www.digitalgreen.org', 'digitalgreen'],
    ['E3G', 'https://www.e3g.org', 'e3g'],
    ['Equality Fund', 'https://equalityfund.ca', 'equalityfund'],
    ['Equality Now', 'https://equalitynow.org', 'equalitynow'],
    ['Fòs Feminista', 'https://fosfeminista.org', 'fosfeminista'],
    ['Committee to Protect Journalists', 'https://cpj.org', 'cpjorg'],
    ['Itad', 'https://www.itad.com', 'itadltd'],
    ['BlueOrchard', 'https://www.blueorchard.com', 'blueorchard'],
    ['Access Now', 'https://www.accessnow.org', 'accessnow'],
    ['Malala Fund', 'https://malala.org', 'malalafund'],
    ['Global Fund for Women', 'https://www.globalfundforwomen.org', 'globalfundforwomen'],
    ['Women for Women International', 'https://www.womenforwomen.org', 'womenforwomen'],
] as [$org, $site, $co]) {
    $add($org, $site, 'bamboohr', ['company' => $co], 'https://' . $co . '.bamboohr.com/careers', $co . '.bamboohr.com', 'BambooHR careers API', ['rate' => 1500, 'max' => 60]);
}
foreach ([
    ['Winrock International', 'https://winrock.org', 'winrock'],
    ['Global Fishing Watch', 'https://globalfishingwatch.org', 'globalfishingwatch'],
    ['Bezos Earth Fund', 'https://www.bezosearthfund.org', 'bezosearthfund'],
] as [$org, $site, $board]) {
    $add($org, $site, 'greenhouse', ['board' => $board], 'https://job-boards.greenhouse.io/' . $board, 'boards-api.greenhouse.io,job-boards.greenhouse.io', 'Greenhouse job board API');
}
foreach ([
    ['Street Child', 'https://street-child.org', 'streetchildcareers'],
    ['Nutrition International', 'https://nutritionintl.org', 'nutritionintl'],
    ['Water.org', 'https://water.org', 'waterorg'],
    ['iDE', 'https://www.ideglobal.org', 'ide-global'],
] as [$org, $site, $acc]) {
    $add($org, $site, 'workable', ['account' => $acc], 'https://apply.workable.com/' . $acc . '/', 'apply.workable.com', 'Workable job board API');
}
foreach ([
    ['International Justice Mission', 'https://www.ijm.org', 'ijm.wd5.myworkdayjobs.com', 'careers-ijm'],
    ['Norwegian People\'s Aid', 'https://npaid.org', 'folkehjelp.wd103.myworkdayjobs.com', 'NPA_Career'],
] as [$org, $site, $host, $board]) {
    $add($org, $site, 'sitemap', ['sitemap_url' => 'https://' . $host . '/' . $board . '/siteMap.xml'], 'https://' . $host . '/' . $board, $host, 'Workday careers site', ['rate' => 4000, 'max' => 25]);
}
$add('AGRA', 'https://agra.org', 'oracle', ['host' => 'ekjd.fa.em2.oraclecloud.com', 'site' => 'CX'], 'https://ekjd.fa.em2.oraclecloud.com/hcmUI/CandidateExperience/en/sites/CX/jobs', 'ekjd.fa.em2.oraclecloud.com', 'Oracle Recruiting Cloud', ['rate' => 1000, 'max' => 120]);
foreach ([
    ['CDP', 'https://www.cdp.net', 'cdpworldwide.teamtailor.com'],
    ['The Kvinna till Kvinna Foundation', 'https://kvinnatillkvinna.se', 'jobs.kvinnatillkvinna.se'],
    ['The LEGO Foundation', 'https://www.legofoundation.com', 'thelegofoundation.teamtailor.com'],
    ['Stockholm International Water Institute (SIWI)', 'https://siwi.org', 'careers.siwi.org'],
    ['Swedfund', 'https://www.swedfund.se', 'careers.swedfund.se'],
] as [$org, $site, $host]) {
    $add($org, $site, 'sitemap', ['sitemap_url' => 'https://' . $host . '/sitemap.xml', 'url_pattern' => '/\/jobs\/\d+-/'], 'https://' . $host . '/jobs', $host, 'Teamtailor careers site', ['rate' => 2000, 'max' => 40]);
}
$add('Women\'s Refugee Commission', 'https://www.womensrefugeecommission.org', 'jsonld', ['listing_urls' => ['https://womensrefugeecommission.applytojob.com/apply'], 'link_pattern' => '/applytojob\.com\/apply\/[A-Za-z0-9]{6,}\//', 'max_listing_pages' => 1], 'https://womensrefugeecommission.applytojob.com/apply', 'womensrefugeecommission.applytojob.com', 'JazzHR careers site', ['rate' => 2000, 'max' => 50]);
$add('International Crisis Group', 'https://www.crisisgroup.org', 'recruitee', ['careers_host' => 'jobs.crisisgroup.org'], 'https://jobs.crisisgroup.org/', 'jobs.crisisgroup.org', 'Recruitee careers site');
$add('Forest Stewardship Council (FSC)', 'https://fsc.org', 'personio', ['company' => 'fsc', 'default_country' => 'DE'], 'https://fsc.jobs.personio.com/', 'fsc.jobs.personio.com', 'Personio job feed');
$add('IKEA Foundation', 'https://www.ikeafoundation.org', 'personio', ['company' => 'stichting-ikea-foundation', 'default_country' => 'NL'], 'https://stichting-ikea-foundation.jobs.personio.com/', 'stichting-ikea-foundation.jobs.personio.com', 'Personio job feed');

// ReliefWeb (UN OCHA) by region: one shared appname in Settings → Job sources switches them all on.
$sources[] = [
        'name' => 'ReliefWeb Jobs API (Asia)',
        'organisation' => 'ReliefWeb (UN OCHA)',
        'base_url' => 'https://reliefweb.int',
        'careers_url' => 'https://reliefweb.int/jobs',
        'source_type' => 'aggregator_api',
        'method' => 'reliefweb',
        'config' => json_encode(['countries' => ['India','Bangladesh','Nepal','Pakistan','Sri Lanka','Afghanistan','Bhutan','Maldives','Myanmar','Thailand','Cambodia','Lao People\'s Democratic Republic (the)','Viet Nam','Indonesia','Philippines','Timor-Leste','Malaysia','Mongolia','Papua New Guinea','Fiji','Kyrgyzstan','Tajikistan','Uzbekistan','Kazakhstan'], 'limit' => 100]),
        'allowed_hosts' => 'api.reliefweb.int,reliefweb.int',
        'terms_notes' => 'Uses the shared ReliefWeb appname (Settings → Job sources). ReliefWeb terms: attribute ReliefWeb and the original organisation; link to the original posting.',
        'republish_permission' => 'summary_only',
        'rate_limit_ms' => 2000,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ];
$sources[] = [
        'name' => 'ReliefWeb Jobs API (Africa)',
        'organisation' => 'ReliefWeb (UN OCHA)',
        'base_url' => 'https://reliefweb.int',
        'careers_url' => 'https://reliefweb.int/jobs',
        'source_type' => 'aggregator_api',
        'method' => 'reliefweb',
        'config' => json_encode(['countries' => ['Kenya','Uganda','Ethiopia','Somalia','South Sudan','Sudan','Nigeria','Democratic Republic of the Congo','Tanzania (United Republic of)','Rwanda','Burundi','Mozambique','Malawi','Zambia','Zimbabwe','Ghana','Senegal','Mali','Niger','Burkina Faso','Chad','Cameroon','Central African Republic','Madagascar','South Africa'], 'limit' => 100]),
        'allowed_hosts' => 'api.reliefweb.int,reliefweb.int',
        'terms_notes' => 'Uses the shared ReliefWeb appname (Settings → Job sources). ReliefWeb terms: attribute ReliefWeb and the original organisation; link to the original posting.',
        'republish_permission' => 'summary_only',
        'rate_limit_ms' => 2000,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ];
$sources[] = [
        'name' => 'ReliefWeb Jobs API (Middle East)',
        'organisation' => 'ReliefWeb (UN OCHA)',
        'base_url' => 'https://reliefweb.int',
        'careers_url' => 'https://reliefweb.int/jobs',
        'source_type' => 'aggregator_api',
        'method' => 'reliefweb',
        'config' => json_encode(['countries' => ['Jordan','Lebanon','Syrian Arab Republic','Iraq','Yemen','occupied Palestinian territory','Türkiye','Egypt','Libya'], 'limit' => 100]),
        'allowed_hosts' => 'api.reliefweb.int,reliefweb.int',
        'terms_notes' => 'Uses the shared ReliefWeb appname (Settings → Job sources). ReliefWeb terms: attribute ReliefWeb and the original organisation; link to the original posting.',
        'republish_permission' => 'summary_only',
        'rate_limit_ms' => 2000,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ];
$sources[] = [
        'name' => 'ReliefWeb Jobs API (Worldwide)',
        'organisation' => 'ReliefWeb (UN OCHA)',
        'base_url' => 'https://reliefweb.int',
        'careers_url' => 'https://reliefweb.int/jobs',
        'source_type' => 'aggregator_api',
        'method' => 'reliefweb',
        'config' => json_encode(['limit' => 100]),
        'allowed_hosts' => 'api.reliefweb.int,reliefweb.int',
        'terms_notes' => 'Uses the shared ReliefWeb appname (Settings → Job sources). ReliefWeb terms: attribute ReliefWeb and the original organisation; link to the original posting.',
        'republish_permission' => 'summary_only',
        'rate_limit_ms' => 2000,
        'max_items' => 100,
        'auto_publish' => 1,
        'enabled' => 1,
    ];

return $sources;
