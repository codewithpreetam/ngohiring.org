# Admin guide

Sign in at **/adminhiring**. Five failed attempts lock an account for 15 minutes; the IP is rate-limited too.

## Roles
| Role | Can do |
|---|---|
| Super Administrator | Everything, including **Team members** (add/deactivate admins, reset 2FA, sign people out) |
| Administrator | All content, sources & scraper, ads, settings, logs |
| Editor | Jobs, opportunities, posts, pages, organisations, messages, newsletter, paid alerts; can delete |
| Content Manager | Create, edit and publish content; cannot delete or change system settings |

Add colleagues under **Team members → Add team member**. Give each person their own login, never share yours.

## Daily routine (5 minutes)
1. **Dashboard** — check "Needs review", failing sources, new messages and job reports.
2. **Jobs → Needs review** — publish or reject jobs from sources that are not auto-published.
3. **Job reports** — close jobs reported as expired/fake.
4. **Duplicates** — merge or dismiss possible duplicates (merges can be undone).

## Jobs
- *Add job* for jobs you receive directly (these are "manual" and always eligible for Google for Jobs once required fields are filled — see the checklist on the right of the form).
- Editing a scraped job protects the fields you changed from being overwritten by the next scraper run.
- Leave categories unticked to let the classifier choose; tick them to fix the choice.
- **Never invent salary or deadline.** Leave them empty if the employer did not publish them.
- Bulk actions: publish, close, archive, feature, re-classify, delete.

## Scraper (Sources)
- Each source has a method (Greenhouse API, Lever API, ReliefWeb API, Google JobPosting JSON-LD on career pages, sitemap, RSS).
- **Test source** fetches 5 jobs and shows whether each meets Google's JobPosting requirements — nothing is saved.
- **Permission**: choose *Full description permitted* only with written permission or terms that allow it, and record the evidence. Otherwise the site shows a summary plus a link to the original, and does not output JobPosting structured data for that job.
- Runs happen automatically at 02:00 and 14:00 UTC; *Run now* runs one source immediately. See **Runs & logs** and **Raw records** to understand rejections (e.g. "Remote job is missing applicantLocationRequirements" — we never guess a country).
- Categories → keywords control auto-classification; *Re-classify all jobs* applies new rules to existing jobs.

## Opportunities, blog, pages
Fellowships, scholarships, grants and schemes each have their own pages and SEO landing pages. Blog/news posts get an in-article ad automatically. Pages (About, Privacy, Terms, Disclaimer…) are editable; legal pages are templates — have them reviewed.

The editor: H2/H3 headings, lists, links, images from the **Media library** (uploads are converted to WebP and stripped of metadata), and `</>` to edit HTML. All HTML is sanitised on save.

## Audience
- **Messages** — contact, recruitment, advertising and career-service enquiries. Reply by email from the message page; add internal notes; export CSV.
- **Newsletter** — see/export/import subscribers, write campaigns (`{{name}}` personalises), send a test, then *Send to all*. Emails go out in batches each hour; *Send next batch now* sends immediately.
- **Job alerts** (Audience → Job alerts) — everyone who asked for alerts, with status tabs (pending payment, active, paused, expired, cancelled). Per alert: *Mark paid & activate*, *Activate free*, *Pause*, *Resume*, *Send now*, *Cancel*. Tick several rows for bulk pause/resume/cancel.
  - **Automatic sending**: the *Automatic alerts* switch at the top. When on, the hourly mail cron emails every active alert on its schedule (daily/weekly/monthly) with no manual work; *Run now* sends everything that is due immediately. Expired passes stop automatically.
  - **Design** (Job alerts → *Design email*): heading, intro, accent colour, number of jobs, button text, a promo block (top or bottom) and footer note, with live preview and *Send test*. Placeholders: `{name}`, `{count}`, `{site}`, `{until}`.
- **Paid alerts** — in India weekly pass ₹49, monthly pass ₹149; outside India $3 and $9, or $1.50 and $5 in lower-income countries (change them in Settings → Payments & alerts). The price and currency are fixed when the person signs up. With Razorpay keys, payment activates the alert automatically. Without keys, people are shown a "we'll contact you" message: mark them paid with *Manage → Mark paid & activate* after you receive UPI/bank payment.

## Job seekers, Pro and Spotlight
- **Job seekers** — every registered candidate (email or Google), with profile completeness, CV, saved and applied jobs. Filter, export CSV, verify, deactivate, send a password-reset link, add notes or delete.
- **Candidate Spotlight** (paid, default ₹499 in India, $15 elsewhere or $8 in lower-income countries, for 30 days): the candidate's profile appears on the homepage and on `/candidates`. Visitors who are signed in can open the CV; email and phone stay hidden from anyone who is not signed in. With Razorpay it activates automatically after payment; otherwise use *Activate Spotlight* on the candidate page after you receive payment. It expires automatically. Spotlight profiles are `noindex` unless you switch *Spotlight profiles in Google* on.
- **Pro requests** — mentorship, CV review, SOP, mock interview, LinkedIn review and other Pro services that candidates request from their dashboard or `/pro`. Update the status (new → contacted → completed) and add notes; the candidate and you both get an email when a request comes in.

## Promotions & ad strips (System → Promotions & strips)
For organisations that ask to advertise events, jobs, courses or campaigns (they can enquire at `/advertise`).
- **Placements**: top strip (above the header, every page), inline card (in job lists, opportunities and articles), sidebar card (job and opportunity pages) and footer strip.
- Choose pages (home, listings, job pages, articles, other pages), devices (all / desktop / mobile), start and end dates, colour theme, text, button and link. Visitors can close a strip (hidden for 3 days).
- Impressions and clicks are counted for each promotion — useful for reporting to advertisers. Clicks go through `/promo/<id>`, which is `nofollow`.
- Promotions and AdSense work side by side: promotions are your own direct-sold space, AdSense fills the ad placements below.

## Ads & AdSense
Turn ads on, enter the AdSense publisher ID, then paste each AdSense ad-unit slot ID into a placement (header, in-feed, job sidebar, in-article, footer…). Choose pages and devices per placement, or paste a sponsor banner as custom HTML. Ads load only after cookie consent. Exclude sensitive pages (contact, payments) under *Never show ads on these paths*.

## Settings
General, Contact & founder (Topmate / LinkedIn links), Social, SEO & analytics (Search Console, Bing, GA4), Email delivery (Resend or SMTP, with test), Payments, Newsletter, Scraper, Job seekers & sign-in (login to apply, Google sign-in keys, Spotlight price/days, automatic alerts). Secret values are stored encrypted and never shown again.

## Security checklist
- Use a long unique password and turn on **two-factor authentication** (Profile).
- Deactivate team members who leave (they are signed out instantly).
- The **Audit log** records who changed what.
- **System health** shows PHP extensions, writable folders, cron status and recent PHP errors.

## Updates — December 2026

### Newsletter builder (Newsletter → Campaigns)
- Build emails from sections: heading, text, image, button, columns, latest jobs, video, quote, divider, spacer and custom HTML. The preview updates as you type; switch between Desktop and Mobile.
- Every email has a fixed header (logo and tagline) and footer: links to the website, developmentwala.org (job board), developmentwala.com (recruitment services) and Topmate (career guidance), then a full-width **Join WhatsApp channel** button.
- **Sending options:** send once (now, or at an IST date and time), or repeat every N weeks on a chosen day and time. "Skip if there are no new jobs" stops an empty email. Each repeat run is saved as its own campaign ("Sent by automation #id").

### Page builder (Content → Pages)
Pages use the same section builder, with a live preview. Custom code is cleaned: scripts, `on…` attributes and `javascript:` links are removed; https embeds such as YouTube are kept.

### AdSense (Monetisation → Ads)
Paste your publisher ID (`ca-pub-…`). The site then adds Google's verification tag and `ads.txt`. Tick **Auto ads** to let Google place ads automatically. The checklist on the page shows what is still missing.

### Users export (Dashboard → Export all users)
Downloads one CSV row per person (by email) across job-seeker accounts, job alerts and newsletter subscribers. It includes name, email, mobile, city, domain of work, interested positions, alert keywords, skills, alert and newsletter status, and the CV link. A CV link opens only for a signed-in admin. Each export is recorded in the activity log.

### Socials and WhatsApp channel (Settings → Social)
- The WhatsApp channel, LinkedIn, Instagram, YouTube and Facebook are pre-filled with the Development Wala accounts.
- They appear in the footer, on the Contact page, on every job page ("Jobs on WhatsApp") and in the homepage WhatsApp band before the FAQ.
- Clear a field to hide that icon. Clearing the WhatsApp channel hides the band and the job-page card.

### Founder
- Founder page: `/founder`, linked from the footer, the About page and Career services.
- Wherever the founder's name appears, it links to the "Founder profile page" setting, https://developmentwala.com/founder-kumar-preetam-puri/.
- The LinkedIn and Topmate links come from Settings → Founder.

### Scraper
- **Development Wala source:** reads developmentwala.org's sitemap and job data; it is enabled.
- **Backup run:** if the server cron misses a run (more than 12.5 hours since the last scrape), the next visitor's page view starts a scrape in the background after the page is sent. Turn this off with the setting `scraper_backup_autorun = 0`.
- **Missed-run warning:** the dashboard shows a warning when no scheduled run has happened for 14 hours.

- **More official sources (13 Dec 2026):** IDinsight (Ashby), Ashoka (Lever), Teach For All, One Acre Fund, Omidyar Network and Dimagi (Greenhouse), plus the Workday careers sites of Room to Read, PATH, WRI India, Gates Foundation, World Vision International and FHI 360 (India jobs only). See `docs/SOURCES.md` for how the scraper works, every source, and why LinkedIn, Indeed, Glassdoor, Naukri and Google Jobs are not scraped.
- **Polite by design:** a site that answers "too many requests" (HTTP 429/503) is left alone until the next run, and a failed sitemap marks the run as failed so you see it in *Runs & logs*.
- **Organisation logos:** the scraper links each employer's logo from its own website. Nothing is uploaded here, and a logo you set by hand is never replaced. *Content → Organisations → Find missing logos* checks up to 25 organisations with live jobs and no logo, for about a minute (press it again to continue); filter by *Missing logo* to add the rest by hand (paste a logo URL or upload one). If a linked logo stops loading, the site shows the organisation's initials. Details: `docs/SOURCES.md` → *Organisation logos*.
- **Recruitment services on the homepage:** the section "Recruitment services that understand impact work" links to /services and to Development Wala's services, capacity-building and research pages.

### Test data
- A fresh install on Hostinger has no test data.
- Your local copy keeps one test job seeker, `test.candidate@example.com`, on purpose. Its sign-in is in `storage/test/TEST-ACCOUNTS.md`, which is never uploaded.
- Newsletter campaign #2 is a draft template for the weekly update, not a test. Delete it if you don't want it.
- The demo promotions, the "Partner with us" page and the earlier test sign-ups have been deleted.

### Google for Jobs (Settings → SEO & analytics)
- Every live job with a full description carries Google's **JobPosting** data: title, full description, date posted, closing date, employer, logo, location, employment type, salary when the source gives one, and remote-work details. Expired, closed and unpublished jobs lose this data and are marked `noindex`, as Google requires.
- Since 13 Dec 2026 every employer source shows the full description (your decision, recorded in each source's permission history), so all live jobs can appear in Google Jobs. A source you add later starts as *summary only*; its jobs can't appear in Google Jobs until you set it to *Full description permitted*. Jobs → filter "Not eligible" lists any that can't.
- **One-time setup:**
  1. Verify the site in Google Search Console and submit `https://ngohiring.org/sitemap.xml`.
  2. To have Google pick up new jobs within hours instead of days, connect the **Google Indexing API**. The step-by-step guide is in the "Google for Jobs" card on the SEO tab.
- **Once connected:** the hourly mail cron tells Google about new or changed jobs and withdraws expired or closed ones, up to the daily limit (190 by default). "Send now" sends up to 100 straight away. "Test connection" checks the key.
- **Search engines blocked:** the dashboard warns you if `APP_ENV` in `.env` is not `production`. On such a copy, robots.txt blocks every search engine.

## SEO (System → SEO) — 13 Dec 2026
Every public page writes its own title, meta description, H1, canonical URL, robots tag, social-sharing tags and structured data from the real data on that page. You only step in where you want different wording.

- **Automatic titles.** Job: "Programme Manager Jobs at XYZ Foundation, Delhi". Organisation: "XYZ Foundation Jobs and Careers". Landing pages: "NGO Jobs in Delhi – Latest NGO Vacancies", "Monitoring, Evaluation & Learning Jobs in India & Worldwide", "Senior NGO Jobs for 5–10 Years Experience". "| NGOHiring" is added when it fits within ~65 characters.
- **Landing pages** exist for every city, state and country with live jobs, every category, job type (full-time, part-time, contract/consultancy, volunteer, internships), experience level (freshers, entry, mid, senior, leadership), remote and hybrid, international development, CSR, and useful combinations ("M&E jobs in Delhi", "Remote IT & Data jobs", "Senior NGO jobs in Bengaluru").
- **Which pages Google may index.** A single-filter page needs 3 live jobs; a combination needs 5 (change both in *Settings → SEO & analytics*). A page you give a written introduction needs only 1. Empty pages, searches, sort/filter variations and page 2+ are `noindex` but still followed, so their jobs are found. On 13 Dec: 78 landing pages indexable out of 495.
- **Duplicates are redirected (301):** `/ngo-jobs`, `/social-sector-jobs` and `/development-sector-jobs` → `/jobs`; `/work-from-home-ngo-jobs` → `/remote-ngo-jobs`; `/consultancy-jobs` → `/contract-ngo-jobs`; `/jobs-in-remote` → `/remote-ngo-jobs`; `www.` and trailing-slash addresses → the main address.
- **Closed jobs:** marked "(Closed)", `noindex`, no JobPosting data; after 60 days (setting) the page answers **410 Gone** so search engines drop it.
- **Edit SEO for any page:** *SEO → Edit SEO for any page*, or the **More SEO options** link under the SEO fields of a job, opportunity, post or page. Fields: SEO title, meta description, H1, focus keyword (your guide only: it ticks whether title, description and H1 contain it), an introduction shown above listings, search-engine setting (automatic / index / noindex), canonical URL, share title/description/image, and custom structured data (FAQPage, HowTo, Event, Course and similar; JobPosting is always automatic). The **Google preview** updates as you type. *Reset to automatic* removes your values.
- **SEO check.** Runs daily from the mail cron (or *Run SEO check now*). It opens every sitemap page like a search engine and lists: missing or short/long titles and descriptions, duplicate titles or descriptions, missing or extra H1s, a canonical pointing elsewhere, noindex pages in the sitemap, images without alt text, broken structured data, and JobPosting markup on the wrong kind of page. Guidance, not rules: titles ~50–60 characters, descriptions ~140–160. On 13 Dec it flagged 6 of 412 pages: the homepage title and description (the wording you chose is longer than Google shows in full), four short legal-page titles (fine), and one long category title.
- **Sitemaps:** `/sitemap.xml` is an index of `sitemap-pages`, `-locations`, `-categories`, `-organisations`, `-jobs` (5,000 per file), and `-fellowships`, `-scholarships`, `-grants`, `-schemes`, `-blogs`, `-news` once they have content. Only indexable, canonical pages are listed, with real last-changed dates. The old `/sitemaps/*.xml` addresses redirect.
- **Instant indexing:**
  - *Google:* jobs go through the Google Indexing API (Google allows it for job pages only); everything else is found through the sitemap and Search Console.
  - *Bing, Yandex, Seznam, Naver, Yep:* switch on **IndexNow** in *Settings → SEO & analytics*. The hourly cron then sends every new, changed and removed page. Bing's index also feeds ChatGPT search and Microsoft Copilot. A key file is created automatically at `/indexnow-key.txt`.
- **AI assistants.** `robots.txt` lets ChatGPT, Claude, Perplexity, Gemini, Copilot, Apple and Meta assistants read public pages (switch off in settings), and `/llms.txt` gives them a plain summary of the site with the main pages and latest jobs. Admin, account, apply-redirect and payment pages are blocked for every crawler.

## India and international visitors (₹ / $) — 14 Dec 2026

The site shows one of two versions, chosen per visitor:

- **India (₹):** rupee prices, salary filter in lakh per year, Indian cities on the homepage. This is also what Google and other search engines always see.
- **Everyone else ($):** prices in US dollars, salary filter in thousand US$ per year, and the homepage leads with remote jobs, countries and cities abroad. Job lists put the visitor's own country first, then remote and international jobs; no job is hidden.

**How the country is chosen**, in order:
1. The flag menu in the header (remembered for a year).
2. A country header from a CDN such as Cloudflare (`CF-IPCountry`), if you put one in front of the site.
3. On the first visit, the browser's time zone: India's time zone keeps the rupee version; any other time zone switches to dollars and reloads the page once.
4. Otherwise India.

**Salaries** are always shown in the employer's own currency. Visitors who see a different currency also get an approximate figure, e.g. "≈ $7,600–$8,200/yr". It is only for comparison: Google's job data keeps the original salary. The salary filter compares all currencies at fixed approximate rates; you can update the rupee rate in Settings → Payments & alerts.

**Prices** (Settings → Payments & alerts, and Job seekers & sign-in for Spotlight):

There are three price tiers, so people pay a fair amount for where they live:

| | India (₹) | Lower-income countries (US$) | Everywhere else and Worldwide (US$) |
|---|---|---|---|
| Weekly alert pass (7 days) | ₹49 | $1.50 | $3 |
| Monthly alert pass (30 days) | ₹149 | $5 | $9 |
| Profile Spotlight | ₹499 | $8 | $15 |

- **Lower-income countries** are the World Bank's low and lower-middle income groups (for example Nepal, Bangladesh, Kenya, Nigeria, Uganda). You can edit the list in Settings → Payments & alerts.
- **Local currency hint:** visitors in the UK, Europe, Kenya and other listed countries also see an approximate amount in their own currency (e.g. "$3 ≈ £2.36"). They are still charged in dollars.
- **Savings label:** the monthly pass shows "save X%" only when it really is cheaper than buying weekly passes for 30 days. With the current prices it is true in every tier: save 29% in India (₹149 against about ₹210 in weekly passes), 30% at $9 and 22% at $5. If a price change ever makes the monthly pass the more expensive option, the label switches to "Most features" automatically.
- **Choosing India to pay less:** anyone can pick India in the flag menu and pay in rupees. The fairer dollar prices make this less tempting, and the amounts involved are small.

**Payments in dollars** go through the same Razorpay account. Razorpay only accepts them once **International payments** is switched on for your account (Razorpay Dashboard → Account & Settings → International payments; Razorpay checks your website and may ask for documents). Until then, dollar payments fail at checkout; Indian payments are unaffected. Each payment is stored in its own currency, and the admin totals show rupees and dollars separately (e.g. "₹1,245 + $27").

## Updates — 17 Dec 2026
- **Merge all duplicates:** *Dashboard → Scraper card* and *Duplicates* have a **Merge all** button. In each pair it keeps the live job with the fuller description (then the older one) and archives the other. Every merge can still be undone under *Duplicates → Merged*.
- **When a job went live:** the dashboard's **Latest jobs live on the site** card and the **Live on site** column in *Jobs* (sortable) show the date and time (IST) each job appeared on NGOHiring. Approving a job from *Needs review* now records the approval time as its live time.
- **Scraper:** sitemap-based sources (Development Wala, Workday career sites) now read job pages they have never seen first, then the ones checked longest ago, so new vacancies are added on every run even when a run hits its time limit. The scheduled cron run gets up to 20 minutes (setting `scraper_cron_time_budget`, default 1200 seconds) and looks up up to 60 missing organisation logos per run.
- **Employment type:** also taken from the job title ("Intern", "Consultant", "Part-time"), from an explicit sentence ("This is a full-time position") and from a Greenhouse board's own "Employment Type" field. Nothing is guessed beyond that.
- **Old WordPress addresses** (about-us, contact-us, /category/…, old sitemaps) redirect permanently to their new pages.
- **Employers page (/services):** "Post a job" sends employers to Development Wala's employer sign-up (developmentwala.org/auth/signup/employer); "Advertise your jobs with Development Wala" opens the contact form with *Advertising & sponsorship* selected.
