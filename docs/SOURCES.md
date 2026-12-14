# Source register

## How the scraper works
1. **When:** twice a day (cron `0 2,14 * * *` = 07:30 and 19:30 IST). If a run is missed, the next visitor to the site starts a backup run. You can also press *Sources → Run all enabled* or *Run now* on one source.
2. **Where from:** only the sources listed below. Each one is either an official public jobs API, or the employer's own careers site, which publishes Google **JobPosting** data and allows crawling in its `robots.txt`.
3. **Checks:** every job must have what Google requires: title, description, date posted, employer, and a location (or, for remote jobs, the countries applicants may live in). Jobs missing any of these are kept in *Raw records* and never published. Missing salary or deadline are only warnings, and the scraper never makes them up.
4. **Cleaning:** HTML is sanitised; locations are matched to 369 Indian cities and 255 international ones; each job gets up to 3 categories; the employment type is taken only from what the job states.
5. **Duplicates:** the same job from two sources is merged (same URL, or same employer, title and city). Near-matches go to *Duplicates* for you to decide.
6. **Publishing:** sources with *auto publish* on go live straight away; others wait in *Jobs → Review*. Each source records whether the employer allows the full text to be shown. Under *summary only*, the site shows a short summary, the employer's name and an "Apply on the original site" button.
7. **Expiry:** jobs close automatically when their deadline passes, or when they disappear from a source that lists all its jobs (the APIs).
8. **Logos:** each employer's logo is *linked* from its own website; the image is never copied to this server. See *Organisation logos* below.
9. **Afterwards:** caches and the sitemap are refreshed, and Google is told about new and closed jobs (Google Indexing API, once connected).

## Rules (do not break these)
- Never scrape Google, LinkedIn, Indeed, Glassdoor, Naukri or any site whose terms forbid it. Never log in, never bypass CAPTCHAs or bot protection, and always obey `robots.txt`.
- When a site answers *429 Too Many Requests* or *503*, the scraper stops that source until the next run.
- A new source starts as **summary only**. Choosing *Full description permitted* records who decided, when and why in the source's permission history; add the email or terms URL to *Terms notes* where there is one. Only full-description jobs can appear in Google Jobs.

### Why LinkedIn, Indeed, Glassdoor, Naukri and Google Jobs are not sources
- **LinkedIn, Indeed, Glassdoor, Naukri:** their terms of service forbid automated collection. They use bot detection, which the scraper must not bypass, and they offer no public listing API. Scraping them risks legal notices and having Hostinger's IP blocked.
- **Google Jobs** is a search feature, not a source, and there is no API to read it. Google *reads* NGOHiring (every job page carries JobPosting data, and the Indexing API tells Google about changes). That is how NGOHiring jobs appear in Google Jobs.
- **Most jobs on those portals come from the employers' own careers sites**: Workday, Greenhouse, Lever, Ashby, or the NGO's own website. Adding those employers here is the legal way to cover the same jobs.

## Sources (verified 13 December 2026)
| # | Source | Method | Jobs on first run | Notes |
|---|---|---|---|---|
| 1 | GiveDirectly | Greenhouse API | as before | Remote roles that don't name a country are rejected by design |
| 2 | Acumen | Greenhouse API | as before | Includes Bangalore roles |
| 3 | ReliefWeb Jobs (India) | ReliefWeb API | — | **Disabled**: needs a free approved `appname` from reliefweb.int/help/api |
| 4 | Development Wala job board | Sitemap + JobPosting | 111 | Full text permitted (own network) |
| 5 | IDinsight | Ashby API | 16 | Delhi and other India roles, plus global |
| 7 | Ashoka | Lever API | 7 | Includes Bangalore roles |
| 8 | Teach For All | Greenhouse API | 9 | Remote roles, India eligible |
| 9 | One Acre Fund | Greenhouse API | 44 | Mostly Africa: turn off if you want India-only |
| 10 | Omidyar Network | Greenhouse API | 3 | Mostly US |
| 11 | Dimagi | Greenhouse API | 1 | |
| 12 | Room to Read India | Workday careers site | see TEST-REPORT | India jobs only (~70 open: Delhi, Jharkhand, Telangana, Bihar…) |
| 13 | PATH India | Workday careers site | see TEST-REPORT | India jobs only (~13 open) |
| 14 | WRI India | Workday careers site | see TEST-REPORT | WRI India's own board |
| 15 | Gates Foundation India | Workday careers site | see TEST-REPORT | India jobs only (New Delhi) |
| 16 | World Vision International India | Workday careers site | see TEST-REPORT | India jobs only (none open on 13 Dec) |
| 17 | FHI 360 India | Workday careers site | see TEST-REPORT | India jobs only (none open on 13 Dec) |

On 13 Dec 2026 the site owner chose to show the full description for every employer source (each is the employer's own public job board or careers site, and every listing credits and links to the employer). Only ReliefWeb stays **summary only**: it is switched off, and its terms require crediting ReliefWeb.

**Checked and not added:**
- *Swades Foundation (SmartRecruiters)*: the SmartRecruiters API is blocked by its `robots.txt`.
- *FSG (Greenhouse)*: no open jobs.

**Found but not usable yet:**
- *Zoho Recruit* (IFMR LEAD, Wadhwani AI, Khushi Baby, Saajha) and *Keka* (The Nudge, Leadership for Equity): `robots.txt` disallows crawling the job pages.
- *Darwinbox* (Dasra, IPE Global): pages are app-rendered, with no JobPosting data.
- For these, ask the NGO for permission or an RSS/XML feed, or post their jobs manually.

## Adding a source (Admin → Sources → Add source)
| Method | Use when | Config example |
|---|---|---|
| `greenhouse` | Careers page is `boards.greenhouse.io/<board>` or `job-boards.greenhouse.io/<board>` | `{"board":"acumen"}` |
| `lever` | Careers page is `jobs.lever.co/<site>` | `{"site":"ashoka"}` |
| `ashby` | Careers page is `jobs.ashbyhq.com/<board>` | `{"board":"idinsight"}` |
| `sitemap` | Job pages are listed in an XML sitemap and carry JobPosting data. **Workday:** use `https://<tenant>.myworkdayjobs.com/<Site>/siteMap.xml` | `{"sitemap_url":"https://path.wd1.myworkdayjobs.com/External/siteMap.xml","url_pattern":"/\\/job\\/[^\\/]*India/"}` |
| `jsonld` | The organisation's own job pages contain JobPosting data | `{"listing_urls":["https://org.org/careers"],"link_pattern":"/careers/","max_listing_pages":3}` |
| `rss` | The organisation publishes a jobs RSS feed | `{"feed_url":"https://org.org/jobs/feed","follow_links":true,"default_location":"New Delhi, India"}` |
| `reliefweb` | Humanitarian jobs via the ReliefWeb API | `{"appname":"ngohiring","countries":["India"],"limit":50}` |

Optional for every method:
- `org_logo`: an https link to the employer's logo, for *Employer* sources whose website blocks automated visits. It is used only if the job data has no logo.
- `org_name` and `org_website`: used when a job page leaves the employer out. This applies only to *Employer* sources; aggregators never get a guessed name.
- `default_country`: an ISO code, used only when a listing names a city but no country.
- `url_pattern`: for `sitemap`, takes only matching job URLs. A value between `/…/` is a regular expression; the Workday India filter above is one.

## Organisation logos
Logos are stored as a link to the organisation's own image (`organisations.logo_url`); nothing is downloaded to this server. The scraper fills a logo only when the organisation has none, so a logo you set in *Content → Organisations* is never replaced. It looks, in this order:
1. The logo inside the job's own JobPosting data (`hiringOrganization.logo`).
2. `org_logo` in the source settings (employer sources only).
3. The organisation's own website: its schema.org logo, then its app icon (apple-touch-icon), then a large site icon, then the header image marked as the logo. The website comes from the job data, the source settings, or a link or e-mail address in the job text whose domain clearly matches the organisation's name (for example *Observer Research Foundation (ORF)* → orfonline.org). Gmail, Google Forms, LinkedIn and other shared services are never used.
4. For Greenhouse and Lever sources, the logo the employer uploaded to its job board (never the job-board service's own icon).

A page on another site (such as an aggregator's job or profile page) is used only for the hiring organisation's logo in its JobPosting data, never for that site's own logo. Each candidate must load as a real image under 1 MB, robots.txt is respected, and social networks are never visited. Logos given in the job data or source settings are saved while jobs import. Website lookups take a few seconds each, so they run after each full scrape instead, for up to 20 organisations and only in the time the run has left (at most 2½ minutes). Each organisation is looked up at most once a month. On the site, a logo that fails to load shows the organisation's initials instead, and logos are requested with no referrer.

**Finding an NGO's job system:** open its careers page and look at where the "Apply" link goes. *myworkdayjobs.com* means Workday, *greenhouse.io* Greenhouse, *lever.co* Lever and *ashbyhq.com* Ashby. Then check `https://<that host>/robots.txt` allows it.

Before enabling, press **Test source** and check that most items show *Valid*. For Workday sites, keep *Rate limit* at 4000 ms or more.
