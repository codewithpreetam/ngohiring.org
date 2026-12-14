# Test report

Environment: Windows 11, PHP 8.3 built-in server, MariaDB 11.4 (local). Date: 12 Dec 2026.

## Automated — `php tests/run.php`
**52 passed, 0 failed.**

| Area | What is checked |
|---|---|
| JobPosting validator | Complete posting valid; missing title / description / datePosted / hiringOrganization / jobLocation rejected; expired and future dates; remote job without country rejected (never invented); remote with `applicantLocationRequirements` accepted; short description rejected; missing salary only a warning |
| JSON-LD extraction | Finds JobPosting inside `@graph`, ignores broken blocks, no false positives |
| HTML sanitiser | Removes `<script>`, event handlers, `javascript:` links, iframes, SVG; keeps safe links; `e()` escaping |
| SSRF | Blocks loopback, RFC1918, link-local/metadata (169.254.169.254), CGNAT, IPv6 private/loopback; allows public IPs |
| robots.txt | Parser groups rules |
| Location parser | Bangalore → Bengaluru (IN); remote with/without country; multiple cities (incl. "New Delhi / Mumbai"); hybrid detection |
| Deduplication | Canonical URLs ignore tracking params/case/fragments; fingerprint stable; different cities distinct |
| TOTP 2FA | Base32 secret, current code verifies, wrong code fails |
| Classifier (DB) | Finance Manager → Finance & Accounts; M&E Officer → Monitoring & Evaluation; ≤ 3 categories |

Two real bugs were found by these tests and fixed: JobPostings inside `@graph` were collected twice, and "New Delhi" was dropped when listed with another city.

## Manual / integration
- `php -l` on all 190 PHP files: no syntax errors.
- **Public pages** (200, no PHP notices): home, /jobs (+ filters), job detail, /jobs-in-{city|state|country}, /{category}-jobs, /{category}-jobs-in-{city}, /remote-ngo-jobs, /ngo-internships, /browse-jobs, /saved-jobs, opportunities hub + fellowships/scholarships/grants/schemes, blog/news, organisations A–Z + profile, services, career-services, contact, report, about, privacy, terms, disclaimer, job-alerts, sitemap index + child sitemaps, robots.txt, ads.txt, RSS feed, manifest, suggest API. 404 for unknown pages; 301 for aliases (e.g. /jobs-in-bangalore → /jobs-in-bengaluru).
- **Scraper**: Greenhouse sources (GiveDirectly, Acumen) — test and full run: 26 found, 12 valid, 14 rejected (remote roles with no stated country — correct per Google's rules). Re-runs update instead of duplicating.
- **Structured data**: JobPosting JSON-LD present on a manually posted job; absent on summary-only scraped jobs (by design).
- **Public forms → admin**: contact enquiry, newsletter sign-up (double opt-in, pending), paid alert sign-up (monthly ₹299 → payment page) all stored and visible in admin; honeypot/time-guard/rate-limit active.
- **Admin** (`/adminhiring`): sign-in; all 46 admin screens load without errors; saves tested for jobs (manual + scraped with override tracking), posts, opportunities, pages, organisations, settings, ads, team member creation, newsletter test send, source test/run, category re-classification, alert "mark paid & activate" (payment + activation email recorded), bulk message status, demo-content deletion.
- Emails in local mode go to `storage/logs/mail.log` (`MAIL_DRIVER=log`); real SMTP must be tested on the server via *Settings → Email → Send test*.

## Round 2 — accounts, dashboard, alerts automation, promotions, content, speed
- **Job seeker accounts**: register → verification email (mail.log) → profile; sign in / wrong password / lockout; logout; forgot + reset password; open-redirect blocked (`next=//evil.example` lands on `/account`). All 9 dashboard pages load without notices.
- **Apply gating**: signed-out `/go/<id>` → `/login?next=/go/<id>&apply=<id>`; after sign-in → employer link, application logged under *Applications*. Job pages themselves stay public for Google. Setting can be switched off.
- **Saved jobs**: toggle + sync API; browser-saved jobs merge into the account on sign-in.
- **CV upload**: PDF accepted; a fake PDF (wrong magic bytes) rejected; CV served only to the owner, signed-in users (Spotlight) and admins.
- **Spotlight**: blocked until headline/city/bio/skills/CV are complete; manual activation → card on homepage and `/candidates`; email and phone hidden when signed out; expiry by cron.
- **Pro requests** stored, admin and candidate emailed, status updated in admin.
- **Admin**: Job seekers, Pro requests, Promotions & strips, Job alerts (tabs, bulk, pause/resume/send now/activate free, automatic sending switch, *Run now*), alert email designer (save, live preview, test email) — all 200, no PHP errors.
- **Promotions**: top strip and inline card render; click redirect counts clicks; visitor dismiss persists; no horizontal overflow on mobile.
- **Content/SEO**: Development Wala band in the footer of every page; homepage organisations carousel and Candidate Spotlight section; recruitment-services page rewritten; FAQPage JSON-LD on home, services, career services, Pro, advertise, job alerts and every job landing page with results.
- **Speed**: fonts self-hosted (no Google Fonts requests; CSP tightened); anonymous full-page cache verified with `PAGE_CACHE=1` — second request served from cache in ~11 ms with a fresh CSP nonce; signed-in visitors bypass it; admin saves clear it.
- **Installer**: CLI installer refactored into `App\Services\Installer` (also upgrades older databases); web installer `/install/<INSTALL_TOKEN>`: wrong token → 404, install → *Installation complete*, then locked (404).
- **Browser**: 375 px mobile (menu with Home icon, services, homepage, footer) and 1280 px desktop checked; one mobile overflow in the services headline found and fixed.
- `php tests/run.php`: 52 passed.

## Test data to remove before launch (all removed on 13 Dec 2026)
Only relevant if you upload the local development database (a fresh install has none of this):
- Candidate `seeker.test@example.org` (Admin → Job seekers → Delete — also deletes its CV in `storage/cvs`), its Pro request and its manual payment.
- Promotions #1 (top strip) and #2 (inline course) — Admin → Promotions & strips.
- Job alert design settings changed during testing — Job alerts → Design email → *Reset to default*.
- `storage/logs/mail.log` (local test emails).

## Not tested here (needs the live server / accounts)
- Google sign-in (needs your OAuth client for ngohiring.org), Resend delivery (needs the verified domain), Razorpay Spotlight checkout.
- Real SMTP delivery, Razorpay live/test checkout and webhook, AdSense ad serving, Hostinger cron execution, HTTPS/HSTS headers over TLS.
- 2FA enrolment on the owner account (logic covered by unit tests; enable it yourself from *Profile*).

## Retest — 12 Dec 2026
- PHP lint of every file: 0 errors. `php tests/run.php`: 52 passed.
- Smoke test: all public pages, landing pages, sitemaps and admin return the expected status (200; 404 for unknown pages).
- Mobile: no horizontal overflow at 320px on home, jobs, job detail, organisation, browse, landing, about, founder, contact, career services, services, pro, advertise, job alerts, blog, candidates, login and register.
- Newsletter: builder, live preview, schedule and repeat tested (`runSchedules` created and queued a child campaign).
- Page builder: unsafe code removed in preview and on the saved page.
- Users CSV export: 200, `text/csv`, one row per email, formula-injection guard applied.
- SEO: `geo.region` IN, `en-IN` hreflang, `areaServed` (India, its states and major countries) in Organization data, ProfilePage data on `/founder`; landing sitemap has no duplicates.
- Location data now covers 369 Indian cities and district towns and 255 international cities.

## Google for Jobs — 12 Dec 2026
- Validator over all 135 live job pages: 111 carry JobPosting markup, with **0 errors** (required fields, valid dates, location or remote rules, employment-type values, canonical URL, and the full description visible on the page). The other 24 are summary-only sources.
- Remaining warnings cover recommended fields only: no salary on 89 (never invented), country-only location on 11, no stated employment type on 9.
- Indexing API: a bad or wrong key is rejected; the key is stored encrypted. Nothing is sent from a non-production copy. Closed jobs are queued as URL_DELETED and edited jobs as URL_UPDATED. Retries stop after 5 failures. A signed request reached Google's token endpoint ("account not found" with a throwaway key, as expected).
- `php tests/run.php`: 60 passed (8 new Google for Jobs tests).

## Full pre-launch test — 13 Dec 2026
**Public site and accounts**
- Crawled 700 public pages and 16 assets: 699 × 200 and 1 × 302 (a sign-in redirect). 0 issues: no PHP errors, every page has a title, one H1 and a description, every image has alt text, no broken assets, nothing slower than 1.5 s.
- Forms, tested with real submissions (15 passed):
  - contact message stored, and the honeypot blocks bots
  - newsletter sign-up stored as pending
  - job-seeker registration, profile save and CV upload; the CV is stored privately and cannot be downloaded publicly
  - save a job, log out, wrong password rejected, log in, forgot password
  - a post without a form token is refused
  - job-alert sign-up stored. The expected emails were written to the mail log.
- **Bug found and fixed:** "Save job" reported success for a job that does not exist. It now refuses.

**Admin**
- 175 admin pages crawled: 0 errors.
- A job created by hand appears on its page with JobPosting data, in search and on the Pune page.
- Closing it removes the JobPosting data, marks the page `noindex` and takes it out of search; deleting it gives a 404.
- Every admin page, the users CSV and CVs redirect to sign-in when logged out.
- Source dry-run ("Test source") works for the new Ashby source.

**Production mode** (a copy with `APP_ENV=production`, `APP_DEBUG=false`)
- `robots.txt` allows crawling and pages are `index,follow`.
- The full-page cache serves anonymous visitors (`X-Page-Cache: HIT`), and a missing page gives a clean 404 with no error details.
- Security headers: CSP with nonces, X-Frame-Options, nosniff, Referrer-Policy and Permissions-Policy. HSTS is sent once the site is on HTTPS.

**Google for Jobs**
- 215 live job pages; 111 carry JobPosting data with **0 errors**.
- The others come from summary-only sources: the new employer sources are summary-only until employers allow the full text.

**Scraper**
- New Ashby adapter, plus Workday careers sites via their sitemaps (India jobs only).
- Imported on the first run here:
  - IDinsight 16, Ashoka 7, Teach For All 9, One Acre Fund 44, Omidyar 3, Dimagi 1
  - WRI India 1 (Workday, end to end)
- **Room to Read, PATH, Gates Foundation and FHI 360 (Workday):** set up, but not confirmed from this computer. Workday rate-limited this computer's connection after repeated testing (HTTP 429). The scraper now stops a source at the first 429/503 and marks the run as failed with a clear message. These sources run normally from the live server.
- **Bug found and fixed:** the scraper's default Accept header made Workday answer with a JSON redirect stub instead of the job page. Page fetches now ask for HTML only.
- Checked and rejected, see `docs/SOURCES.md`: SmartRecruiters (robots.txt blocks its API), Zoho Recruit and Keka (robots.txt blocks job pages), Darwinbox (no job data in the pages).
- **Seen on 13 Dec:** developmentwala.org's individual job pages return HTTP 500 to every visitor, while its homepage and job list load. Already-imported Development Wala jobs stay live, and new ones will import once that site is fixed.

**Code and data**
- PHP lint: 0 errors. `php tests/run.php`: **68 passed** (new tests for the Ashby mapping, the employer-name fallback, the Workday India filter and the Accept header).
- Demo and test data removed from the local database: demo promotions, the "Partner with us" page, test sign-ups, messages and accounts, and their CV files. Kept on purpose: the test job seeker `test.candidate@example.com` and draft campaign #2.
- The release package excludes `.env`, logs, caches, sessions, CVs, `storage/test` and the original photo folders.

## Organisation logos — 13 Dec 2026
- **How:** the scraper stores a *link* to each employer's own logo (`organisations.logo_url`); no image is copied to the server. Order: logo in the JobPosting data → `org_logo` in the source settings → the employer's own website (schema.org logo, app icon, large site icon, header logo) → the logo uploaded to its Greenhouse/Lever job board. Website lookups run after each full scrape, time-limited, at most once a month per organisation. A logo set by an admin is never replaced.
- **Result on the local data:** 53 of the 99 organisations with live jobs now have a logo. 54 of the 90 Development Wala employers had their website found from a link or e-mail address in the job text whose domain matches the organisation's name (e.g. ORF → orfonline.org); every match was checked by hand and was correct.
- **No logo yet (46):** websites that block automated visits (e.g. Azim Premji Foundation, Omidyar Network: HTTP 403), sites with broken security certificates (e.g. Tata STRIVE, SRF), Omidyar's job-board logo (2.3 MB, over the 1 MB limit), and employers whose job text names no website. They show initials; add them in *Content → Organisations → Missing logo*.
- **Quality rules added after review:** tiny icons (16–64 px, also when upscaled, e.g. `36x36-180x180`) and white/reversed logos (invisible on the white badge) are skipped; a job site's own logo is never used for an employer; a bare domain whose certificate fails is retried with `www.` (found Janaagraha).
- **On the site:** logos load with no referrer; if one fails to load, the initials underneath show instead (checked in the browser with a broken URL). JobPosting data carries `hiringOrganization.logo` where a logo exists (checked on the ORF job page).
- **Admin:** *Find missing logos* button tested (runs ~1 minute, explains when everything was already checked). *Missing logo* filter now also catches empty values.
- **Checks:** PHP lint 0 errors; `php tests/run.php` **81 passed** (13 new logo tests); IDinsight source re-run: 16 found, 16 valid, 0 errors; public pages 200.

## SEO system — 13 Dec 2026
- **Homepage:** title "NGO Jobs in India & Live International Social Sector Careers | NGOHiring", the requested description and the new H1 render server-side (checked in the HTML source).
- **20 page types checked with real records** (temporary fellowship, scholarship, grant, scheme, blog post and news article created for the test, then deleted; two jobs temporarily closed, then restored): homepage, city, state, country, category, employment type, remote, experience level, combination, job, organisation, fellowship, scholarship, grant, scheme, blog, news, fellowships and blog listings → HTTP 200, exactly one H1, self-canonical, `index`, unique title, in the right sitemap. Page 2, empty search and filter/sort variations → `noindex`, canonical to the clean page, not in sitemaps. Job closed 5 days ago → "(Closed)", `noindex`, no JobPosting. Job closed 90 days ago → **410 Gone**.
- **Structured data seen:** WebSite + Organization + FAQPage (home), BreadcrumbList + FAQPage (landing pages), BreadcrumbList + JobPosting (eligible jobs), Organization/NGO (organisations), WebPage (opportunities), BlogPosting / NewsArticle (posts). No JobPosting on any listing page (the SEO check looks for it).
- **JobPosting:** at first 111 of 216 live jobs carried it; the other 105 came from employer sources set to "summary only", which Google cannot accept. After the site owner enabled full descriptions for the 14 employer sources and they were re-run (44 + 16 + 12 + 12 + 9 + 7 + 3 + 1 + 1 jobs re-fetched, 0 errors), **216 of 216** carry it. Remote jobs that name no country now get no JobPosting rather than a guessed country.
- **SEO check (412 pages, 43 s):** started at 212 pages with notes (mostly titles over 65 characters once "| NGOHiring" was added, and 12 duplicate titles). After fixes: 6 notes, all explained in ADMIN-GUIDE → SEO.
- **Redirects:** `/work-from-home-ngo-jobs`, `/consultancy-jobs`, `/ngo-jobs`, `/jobs-in-remote`, `/sitemaps/jobs-1.xml`, `/sitemaps/landings.xml` → 301 to the right page.
- **Sitemaps:** index plus pages (19), locations (43), categories (33), organisations (99), jobs (216) on the local data; no URL twice, no query strings, no closed jobs.
- **robots.txt / llms.txt / IndexNow:** robots.txt blocks everything on a non-production copy and allows search engines and named AI crawlers on the live site (private paths blocked). llms.txt lists the main pages, the 30 biggest job pages and the 25 latest jobs. IndexNow key file served; the local copy refuses to send (sends only from an `https://` production site); the first live run will announce all ~410 URLs, then only changes.
- **Admin:** SEO page, page editor (live Google preview, character counters, focus-keyword check), save → visible on the public page at once (a 1-job Jaipur page with an introduction became indexable and entered the sitemap), *Reset to automatic*, and the SEO settings (defaults shown so saving never switches anything off) tested in the browser.
- **Checks:** PHP lint of 209 files, 0 errors; `php tests/run.php` **111 passed** (30 new SEO tests).
- **Not testable here:** Google's own Rich Results Test, Search Console, Bing Webmaster and IndexNow's reply need the public site.

## India / international versions (₹ / $) — 14 Dec 2026

**Automated:** 131 tests pass (20 new in "Country & currency"). All PHP files pass a syntax check.

| Check | Result |
|---|---|
| Googlebot (even with a UK country header) | India version, prices ₹, `priceCurrency` INR |
| Visitor with no signal | India version; browser time-zone check runs |
| UK time zone, first visit | switched to United Kingdom / $ with one reload |
| Flag menu → India, Kenya, Worldwide | cookie saved for a year, returns to the same page and filters |
| `/region` with `//other-site` or an unknown country | ignored (no outside redirect, no cookie) |
| Alerts page abroad | Weekly $3, Monthly $9; button and Product schema in USD |
| Salary filter ($5k+ / $10k+ / $20k+) | 19 / 11 / 2 jobs, matching the stored INR, EUR and USD salaries |
| Salary filter in India (₹3L+ / ₹5L+ / ₹12L+) | 24 / 16 / 5 jobs (now also counts EUR and USD salaries) |
| Job page abroad | "₹6.5 L – ₹7 L/yr ≈ $7,600–$8,200/yr"; JobPosting salary unchanged (INR) |
| Job list for a UK visitor | UK jobs first, then remote and international; total unchanged (216) |
| Admin alert pages | each payment shown in its own currency; totals "₹… + $…" |
| 320px phone | no sideways scroll; flag menu fits the screen; all 34 flags load |

**Not tested here:** a real dollar payment (needs Razorpay keys with International payments enabled) and a real CDN country header on the live host.

## Price tiers and My account menu — 14 Dec 2026

**Automated:** 141 tests pass (10 new for price tiers).

| Check | Result |
|---|---|
| Kenya (reduced tier) | Weekly $1.50 ≈ KES 195, Monthly $5 ≈ KES 649 "save 22%", note "Reduced price for Kenya…" |
| United Kingdom (standard) | Weekly $3 ≈ £2.36, Monthly $9 ≈ £7.09 "save 30%" |
| India | ₹49 / ₹149, monthly labelled "save 29%" (monthly price lowered from ₹299 on 14 Dec 2026) |
| Worldwide | $3 / $9, no local-currency hint |
| My account menu (signed in) | Dashboard, Saved jobs, Job alerts, Applications, Suggested jobs, Profile & CV, Settings, Set up a job alert, Sign out — all links work; Sign out signs out |
| Header at 1100, 1200, 1220, 1280, 1300px | fits on one line signed in and signed out |
| Phone menu (signed in) | new "My job alerts" button next to "My account" |