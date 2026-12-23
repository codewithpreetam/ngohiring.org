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
| 12 | Room to Read | Workday careers site | see TEST-REPORT | All jobs worldwide since 23 Dec 2026 (India only before) |
| 13 | PATH | Workday careers site | see TEST-REPORT | All jobs worldwide since 23 Dec 2026 |
| 14 | WRI India | Workday careers site | see TEST-REPORT | WRI India's own board |
| 15 | Gates Foundation | Workday careers site | see TEST-REPORT | All jobs worldwide since 23 Dec 2026 |
| 16 | World Vision International | Workday careers site | see TEST-REPORT | All jobs worldwide since 23 Dec 2026 |
| 17 | FHI 360 | Workday careers site | see TEST-REPORT | All jobs worldwide since 23 Dec 2026 |

### Added 23 December 2026 (open jobs counted that day)
| Organisation | Method | Open jobs |
|---|---|---|
| Save the Children International | Oracle Recruiting Cloud | 82 |
| Catholic Relief Services | Oracle Recruiting Cloud | 57 |
| Norwegian Refugee Council | Oracle Recruiting Cloud | 61 |
| IOM (UN Migration) | Oracle Recruiting Cloud | 187 |
| UNFPA | Oracle Recruiting Cloud | 41 |
| Abt Global | Oracle Recruiting Cloud | 15 |
| International Rescue Committee | Workday | 100+ |
| Compassion International | Workday | 32 |
| The Global Fund | Workday | 9 |
| Habitat for Humanity International | Workday | 12 |
| Ford Foundation, MacArthur Foundation, Open Society Foundations | Workday | 3–4 each |
| Wellcome | Workday | 0 that day |
| World Resources Institute (global), RMI, Ipas | Workday | a few each |
| Plan International | SuccessFactors (sitemap) | 64 |
| ICRC | SuccessFactors (sitemap) | 91 |
| UNESCO | SuccessFactors (sitemap) | 88 |
| UNIDO | SuccessFactors (sitemap) | 19 |
| ACTED | Teamtailor (sitemap) | ~15 |
| Prosper Global (formerly Mercy Corps), Heifer International, Earthjustice | Jobvite (JSON-LD) | 39, 22, 16 |
| Living Goods, Last Mile Health, IREX | JazzHR (JSON-LD) | a few each |
| Trócaire, CIFF, Evidence Action | Workable API | 5, 1, several |
| ActionAid International, 350.org | BambooHR API | 1, 4 |
| GiveWell, Wikimedia Foundation, Human Rights Watch, ONE Campaign, Educate!, Luminate, Resolve to Save Lives, Code for America, Khan Academy, Candid | Greenhouse API | 1–19 each |
| charity: water, World Relief | Lever API | 4, 38 |
| Centre for Effective Altruism | Ashby API | 6 |
| ITU, Islamic Development Bank, Council of Europe Development Bank | SuccessFactors (sitemap) | 55, 6, 8 |
| Human Appeal, IsraAID, Refugees International, Asylum Access, African Wildlife Foundation, Digital Green, E3G, Equality Fund, Equality Now, Fòs Feminista, CPJ, Itad, BlueOrchard, Access Now, Malala Fund, Global Fund for Women, Women for Women International | BambooHR API | 39 for Human Appeal; 0–6 for the others |
| Winrock International, Global Fishing Watch, Bezos Earth Fund | Greenhouse API | 8, 2, 6 |
| Street Child, Nutrition International, Water.org, iDE | Workable API | 55, 24, 4, 5 |
| International Justice Mission, Norwegian People's Aid | Workday | 59, 33 |
| AGRA | Oracle Recruiting Cloud | 1 |
| CDP, Kvinna till Kvinna, LEGO Foundation, SIWI, Swedfund | Teamtailor (sitemap) | 1–6 each |
| Women's Refugee Commission | JazzHR (JSON-LD) | 2 |
| International Crisis Group | Recruitee API | 1 |
| Forest Stewardship Council (FSC), IKEA Foundation | Personio XML feed | 2 each |

Workday limits how often one server may read its sites. The new Workday sources take at most 25 pages a run (4 seconds apart); a source that gets *429 Too Many Requests* stops and carries on at the next run.

On 13 Dec 2026 the site owner chose to show the full description for every employer source (each is the employer's own public job board or careers site, and every listing credits and links to the employer). Only ReliefWeb stays **summary only**: it is switched off, and its terms require crediting ReliefWeb.

**Checked on 23 Dec 2026 and not added** (the scraper never gets around bot protection, and these systems have no public feed it may read):
- *Anti-bot challenge or HTTP 403 to automated visits:* UNICEF (jobs.unicef.org), UNDP, ADB, AfDB, UNHCR, OECD, IFRC, DRC, Islamic Relief, WaterAid, Transparency International, Bloomberg Philanthropies, Azim Premji Foundation, Partners In Health, IISD, IRENA, C40, Saferworld; Amnesty, Christian Aid and Oxfam GB return an empty challenge page (HTTP 202).
- *Taleo* (FAO, WHO, Conservation International, Internews), *Cornerstone* (World Bank Group, AFD), *Dayforce* (WWF International), *Brassring* (WCS, Aga Khan Development Network), *ADP Workforce Now* (DAI, Food for the Hungry, Grameen Foundation, Rockefeller Foundation, Global Communities), *Paylocity* (Population Council), *Cezanne/Occupop* (MSF UK, CAFOD): job lists are built by JavaScript, with no JobPosting data.
- *Inter-American Development Bank* (SuccessFactors): its job pages give only the title, with no date or location.
- *UKG / UltiPro* (Asia Foundation, Pathfinder, Rainforest Alliance, Search for Common Ground): robots.txt disallows the job-list feed.
- *iCIMS* (CHAI, SOS Children's Villages, NRDC, Pact, ACDI/VOCA, Accion, The Carter Center, DNDi, Oxford Policy Management, IDLO): the sites refuse automated connections.
- *SmartRecruiters* (ELMA, IEA, SNV), *Dayforce* (MSI Reproductive Choices), the older SuccessFactors pages (AIIB, Caribbean Development Bank, Fred Hollows Foundation, Welthungerhilfe), *Networx* (Saferworld, Start Network) and *Emply, Betterteam, Recman, HR Manager, Trakstar, Impactpool, ClearCompany, HR4You, Breezy, Homerun* (DanChurchAid, Anera, Norwegian Church Aid, International Media Support, Namati, Geneva Call, HIAS, Diakonie, mothers2mothers, GOGLA): no public feed and no job data in the pages.
- Most other organisations in the 23 Dec lists (UN conventions, think tanks, foundations, development banks and agencies such as GIZ, JICA, KfW, Sida, Norad) post vacancies as plain web pages or PDFs.
- *SmartRecruiters* (PSI, Marie Curie): the API is blocked by robots.txt.
- *UN Careers* (careers.un.org) blocks automated visits. Most UN, NGO and humanitarian vacancies are on ReliefWeb: request an appname (https://apidoc.reliefweb.int/#appname) and turn the ReliefWeb source on to cover them.
- Indian NGOs (Pratham, Akshaya Patra, CRY, Smile, Magic Bus, Tata Trusts, PRADAN, Goonj and others) post jobs as plain pages or PDFs without JobPosting data; many already reach the site through Development Wala. Oxfam India and HelpAge India use Zoho Recruit (disallowed by robots.txt); Bal Raksha Bharat uses greytHR (app-rendered).
- Government jobs (embassies, high commissions, ministries) are published as web pages and PDFs, with no shared job system or feed; USAJOBS has an official API that needs a free key.

**Checked earlier and not added:**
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
| `oracle` | Careers page is `<host>.oraclecloud.com/hcmUI/CandidateExperience/en/sites/<site>/…` (Oracle Recruiting Cloud) | `{"host":"hcri.fa.em2.oraclecloud.com","site":"CX_1"}`; optional `"countries":["IN"]` |
| `workable` | Careers page is `apply.workable.com/<account>` | `{"account":"trocaire"}` |
| `bamboohr` | Careers page is `<company>.bamboohr.com/careers` | `{"company":"actionaidinternational"}` |
| `recruitee` | Careers site runs on Recruitee (`<company>.recruitee.com`, or the NGO's own domain) | `{"careers_host":"jobs.crisisgroup.org"}` |
| `personio` | Careers page is `<company>.jobs.personio.com` | `{"company":"fsc","default_country":"DE"}` |

**SuccessFactors** career sites (`/job/<title>/<number>/` pages; their job data is schema.org *microdata*, which the scraper reads as well as JSON-LD) and **Teamtailor** sites work with `sitemap`: `{"sitemap_url":"https://jobs.plan-international.org/sitemap.xml","url_pattern":"/\\/job\\//"}`. **Jobvite** (`jobs.jobvite.com/<name>/jobs`) and **JazzHR** (`<name>.applytojob.com/apply`) work with `jsonld`, using the job list page as `listing_urls`.

Optional for every method:
- `org_logo`: an https link to the employer's logo, for *Employer* sources whose website blocks automated visits. It is used only if the job data has no logo.
- `org_name` and `org_website`: used when a job page leaves the employer out. This applies only to *Employer* sources; aggregators never get a guessed name.
- `default_country`: an ISO code, used only when a listing names a city but no country.
- `use_org_name`: `true` makes the source's `org_name` replace the employer name written on the job page (ICRC's pages say "icrc").
- `url_pattern`: for `sitemap`, takes only matching job URLs. A value between `/…/` is a regular expression; the Workday India filter above is one.

## Organisation logos
Logos are stored as a link to the organisation's own image (`organisations.logo_url`); nothing is downloaded to this server. The scraper fills a logo only when the organisation has none, so a logo you set in *Content → Organisations* is never replaced. It looks, in this order:
1. The logo inside the job's own JobPosting data (`hiringOrganization.logo`).
2. `org_logo` in the source settings (employer sources only).
3. The organisation's own website: its schema.org logo, then its app icon (apple-touch-icon), then a large site icon, then the header image marked as the logo. The website comes from the job data, the source settings, or a link or e-mail address in the job text whose domain clearly matches the organisation's name (for example *Observer Research Foundation (ORF)* → orfonline.org). Gmail, Google Forms, LinkedIn and other shared services are never used.
4. For Greenhouse and Lever sources, the logo the employer uploaded to its job board (never the job-board service's own icon).

A page on another site (such as an aggregator's job or profile page) is used only for the hiring organisation's logo in its JobPosting data, never for that site's own logo. Each candidate must load as a real image under 1 MB, robots.txt is respected, and social networks are never visited. Logos given in the job data or source settings are saved while jobs import. Website lookups take a few seconds each, so they run after each full scrape instead, for up to 20 organisations and only in the time the run has left (at most 2½ minutes). Each organisation is looked up at most once a month. On the site, a logo that fails to load shows the organisation's initials instead, and logos are requested with no referrer.

**Finding an NGO's job system:** open its careers page and look at where the "Apply" link goes. *myworkdayjobs.com* means Workday, *greenhouse.io* Greenhouse, *lever.co* Lever, *ashbyhq.com* Ashby, *oraclecloud.com* Oracle, *workable.com* Workable, *bamboohr.com* BambooHR, *successfactors* SuccessFactors, *jobvite.com* Jobvite and *applytojob.com* JazzHR. Then check `https://<that host>/robots.txt` allows it.

Before enabling, press **Test source** and check that most items show *Valid*. For Workday sites, keep *Rate limit* at 4000 ms or more.
