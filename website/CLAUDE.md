# JT Collective Tiny Homes — GoDaddy → WordPress rebuild

Project brief for Claude Code. Read this first every session.

**Goal:** Rebuild https://jtcollectivetinyhomes.com (currently GoDaddy Website Builder) in WordPress
without losing search rankings, and make marketing and lead tracking better than it is today.

Anything marked `TODO` is unknown. Never fill it with a guess — ask, or pull it from the live site.

---

## 1. Status

| Item | Status |
|---|---|
| Hosting | **SiteGround** — temporary site https://jacobb295.sg-host.com (admin: /wp-admin). Created 2026-11-30; real domain still on GoDaddy — was: Undecided — WordPress.com Business+, or self-hosted (SiteGround / WP Engine / GoDaddy Managed WP). Build so either works; start with a local WordPress copy. |
| Site inventory (crawl) | **Done 2026-11-30** via Composio/Firecrawl (the session's network blocks the domain directly). 34 URLs → `inventory/urls.csv`. |
| Page text + images.csv | **Copied** into `inventory/pages/` (34 files) and `inventory/images.csv`, byte-identical to the crawl |
| WordPress build | **v0.1 running locally**: all 34 URLs, titles and descriptions match the live site (verified). Custom theme `wp-content/themes/jtcollective`; content from `tools/build_import.py` → `import/content.json` → `tools/import.php`. |
| Photo originals | **Backed up**: all 281 original files (full resolution) are in Google Drive (jacob@jtcollective.net) → "JT Collective Website Photos (GoDaddy originals)" https://drive.google.com/drive/folders/1DlEGeGcsKJm4n-xqGfXkNOsx2K1WtLY8. The 171 used on pages are in the WordPress Media Library; no page links to `img1.wsimg.com`. Four macOS screenshot names had a narrow no-break space; Drive shows a normal space. |
| Brief details from the claude.ai planning chat | Partially captured; see section 8 for what's missing |

---

## 2. Business facts

- **Business:** JT Collective (tiny homes on wheels + modular homes)
- **Domain:** jtcollectivetinyhomes.com · **Email domain:** jtcollective.net
- **Phone:** (408) 825-3707 — keep this as the main number in the footer and Google Business Profile (local SEO).
- **Hours:** Mon–Fri 8am–4pm
- **Address:** 1433 Menlo Avenue Ste 102, Clovis, CA 93611
- **Contact on site:** Jacob Brown, (408) 825-3707
- **CSLB license:** #1164730 (must stay in the footer)
- **CA DMV Dealer #49299 · Manufacturer #47278** (must stay in the footer, exactly: `CSLB #1164730 · CA DMV Dealer #49299 · Manufacturer #47278`)
- **Certifications:** ANSI A119.5 (tiny homes on wheels / park model RV); CA Title 24 (modular)
- **Financing partner:** 21st Mortgage
- **Build time:** 3–6 months, then delivery and setup
- **Google rating:** 4.9 stars (Google Business Profile cid=14520676458067943764)
- **Social:** Facebook, Instagram @jt_collective, Yelp, YouTube @JTCollective
- **Press / "As Seen In":**
  - Built America Magazine: The Modular Movement (**live link is broken — points to `/#`**; link to the blog post or the magazine)
  - New Atlas: The Summit — https://newatlas.com/tiny-houses/summit-tiny-house-jt-collective/
  - Yanko Design: The Magnolia — https://www.yankodesign.com/2026/09/23/the-tiny-home-design-that-has-americans-rethinking-where-the-bedroom-should-go/
  - Tiny Living: Best Builders in California — https://tinyliving.com/tiny-house-builders-california/
- **Review quotes:** on the home page (e.g. Simon Parish). Pull the full text from the page export. Google reviews live on Google, so they're unaffected by the move.

### Models (from live page titles/descriptions)
| Model | Type | Key specs | Price | URL |
|---|---|---|---|---|
| The Magnolia | On wheels | 26 ft, single loft, full kitchen, 36" shower | From $105,000 | /the-magnolia |
| Cedar Ridge | On wheels | Two lofts, wood-look exterior, farmhouse kitchen | From $129,000 | /cedar-ridge-model |
| Cedar Ridge XL | On wheels | Two lofts, bay window seating, full kitchen | From $159,000 | /cedar-ridge-xl |
| Summit | **On wheels AND CA Title 24 modular** | 399 sq ft single level, ground-floor bedroom, trifold glass doors, 6' French door | $179k on wheels / $185k modular | /the-summit |
| The Duo | On wheels | `TODO` (no page of its own; only in the /tiny-homes-on-wheels description) | $185k | — |
| The Madera | `TODO` | "Our biggest build yet" | `TODO` | /the-madera |
| Grill & Chill Pods | Outdoor kitchen pod | Delivered fully assembled | `TODO` | /pods |

All on-wheels models: ANSI A119.5 certified.

---

## 3. Site map — 34 live URLs (see `inventory/urls.csv`)

Every URL must stay exactly the same, or get a 301 redirect. `inventory/urls.csv` has each page's
title, meta description, H1 and image counts. Reproduce titles and descriptions exactly.

- **Main (12):** / · /tiny-homes-on-wheels · /modular-homes · /gallery · /pods · /our-story · /build-with-us · /financing · /faqs · /contact-us · /vacation-rentals · /blog
- **Models (5):** /the-magnolia · /cedar-ridge-model · /cedar-ridge-xl · /the-summit · /the-madera
- **City (1):** /tiny-homes-fresno
- **Customer builds (5):** /jareds-cedar-ridge-xl · /kyles-cedar-ridge · /drews-man-cave · /chris-custom-studio · /mikes-dual-loft-1 (the gallery also links these)
- **Blog posts (11):** all under `/blog/f/<slug>`. GoDaddy's `/blog/f/` prefix isn't WordPress's default. Either set the post permalink structure to `/blog/f/%postname%/`, or keep the old URLs with 301s. One slug contains an em dash and a curly apostrophe (`tiny-fest-costa-mesa—here’s-what-happened`), so test that redirect explicitly.
- **Not in the sitemap but must still work:** `/sitemap.xml` (index) → `/sitemap.website.xml`, `/sitemap.blog.xml`. Once Rank Math/Yoast is on, 301 the old child sitemaps to the new sitemap index.
- **Trailing slashes:** GoDaddy URLs have none; WordPress adds them. WordPress's automatic 301 covers this, but make sure canonical tags match.

Professional photo shoots to download as originals: Summit, Voelz, Madera, Nelson. All current images are on `img1.wsimg.com` (GoDaddy's CDN), which **goes away when GoDaddy is cancelled**: download every one before cancelling.

### Problems found on the live site (fix them in the rebuild)
- **No schema markup** on any page: add LocalBusiness, Product and FAQPage.
- **Open Graph:** `og:title` is "JT Collective" and `og:image` is the same Nelson photo on every page. Set a per-page OG title and image.
- **Broken widgets:** "An error occurred." shows as an H1 on /cedar-ridge-model, /gallery (×2) and /mikes-dual-loft-1.
- **Several H1s per page:** the blog template wraps every post in an H1 "Blogs", and some posts use H1s for section headings. Use one H1 per page.
- **Missing image alt text:** 74 of the images on /tiny-homes-fresno have none; the home page is missing 4, /tiny-homes-on-wheels 6, /cedar-ridge-xl 5, and /blog/f/the-cedar-ridge 5.
- **Weak titles/descriptions:** /the-madera, /vacation-rentals, the 5 customer-build pages (their descriptions are generic or wrong; Mike's reads "Explore our collection…"), and /blog/f/the-cedar-ridge (its description is just "Exterior").
- **The Duo** is priced in the /tiny-homes-on-wheels description but has no page.
- **Contact form:** GoDaddy's form collects only name, email and phone. Replace it with the HubSpot form (section 6).
- The **cookie banner** says the site uses analytics cookies; keep a compliant one.

---

## 4. Content decisions already made

- **Fresno page rules:** `TODO` — copy from the planning chat
- **Waiting on the City:** `TODO` — copy from the planning chat
- **Approved / rejected wording:** `TODO`
- **Email rules:** `TODO`
- City pages use one reusable template so Clovis, Madera, Visalia etc. are quick to add after Fresno.

---

## 5. Cautions (don't lose what exists)

1. **Rankings:** Keep URLs identical; 301 anything that changes. Crawl before, re-crawl after launch and diff. Expect a small dip for a few weeks.
2. **Inbound links:** Google Business Profile, New Atlas, Yanko and directory listings all point at current URLs — they must keep working.
3. **Email/DNS:** Before touching DNS, export **every** record (MX, SPF/DKIM/DMARC, Google/Microsoft verification TXT). Change only the records that point at the website.
4. **No downtime:** Build on a temporary address, test every form, then switch. Keep GoDaddy running until the new site is confirmed, then cancel.
5. **Plugins:** Quality theme, fewer than ~15 plugins, auto-updates, daily backups, a security plugin.
6. **Ownership:** Hosting, domain, Google accounts and paid plugins in JT Collective's name. Freelancers get their own user accounts.
7. **Legal:** CSLB + DMV numbers in the footer, a privacy policy, and a cookie notice once tracking is on (CCPA).

---

## 6. Marketing & tracking build

1. **HubSpot lead capture:** HubSpot forms (or WP forms synced to HubSpot). Every lead tagged with the page it came from, model of interest and source.
2. **Form fields:** name, email, phone, model interest, intended use (ADU / rental / full-time / vacation), placement city or county, timeline, budget range, financing interest.
3. **GA4 + Google Tag Manager:** conversion events for form submits, `tel:` clicks, `mailto:` clicks, spec-sheet downloads, "Book a Tour" clicks.
4. **Google Search Console:** verify it, then submit the sitemap on launch day. Watch it daily for 2–4 weeks.
5. **Ad pixels:** Meta pixel + Google Ads conversion tag (install now, even before running ads).
6. **UTMs** on Instagram, email and Google Business Profile links.
7. **Call tracking (optional):** never replace (408) 825-3707 in the footer or Google Business Profile.
8. **SEO:** Rank Math or Yoast; schema: LocalBusiness, Product per model (with price), FAQPage on FAQs.
9. **Speed:** WebP, lazy loading, compressed images, hosting with caching.
10. **Blog:** 2–4 posts a month (costs, ADU rules by city, build stories).

---

## 7. Build order

1. Pick hosting.
2. ~~Crawl and inventory the current site~~ → done, see `inventory/`.
3. Build on a temporary address (local first).
4. Forms → HubSpot, GA4/GTM, Search Console, pixels, redirects.
5. Testing checklist (every URL, every form, every tracking event, mobile, speed).
6. Domain switch (DNS: website records only).
7. Monitor Search Console daily for 2–4 weeks.

---

## 8. Running the local copy

This cloud session can't reach wordpress.org, GitHub downloads or GoDaddy's image CDN. The local copy uses
WordPress 6.5.5 + SQLite from the npm package `@wp-playground/wordpress-builds` (core CSS/JS assets
stripped, so wp-admin is mostly unstyled; the front end uses only the theme's own CSS).

```bash
cd /home/user/wp-local/site && php -S 127.0.0.1:8080 ../router.php   # site at http://localhost:8080 (router.php + wpcli.php are kept in website/tools/local/)
python3 website/tools/build_import.py                                  # rebuild import/content.json
php /home/user/wp-local/wpcli.php <script.php>                          # run PHP inside WordPress (no WP-CLI here)
```

On a real host: install WordPress, upload `wp-content/themes/jtcollective`, set permalinks to
`/blog/f/%postname%` (no trailing slash, matching GoDaddy), then `wp eval-file tools/import.php`
followed by `JTC_PHOTO_DIR=<photos folder> wp eval-file tools/localize_images.php` (downloads any missing photos itself).
Local dev: `DISABLE_WP_CRON` and `WP_HTTP_BLOCK_EXTERNAL` are on, and the server runs with `PHP_CLI_SERVER_WORKERS=4` (otherwise loopback requests hang the single-threaded server).

### Layout rebuild (v0.2)
`tools/serialize_live.js` opens each live GoDaddy page in a real browser and serializes what a visitor
sees into clean HTML sections (`inventory/sections/*.json`): hero photo, dark/light/background-photo bands,
column grids, photo tiles with overlay headings, review/model cards, slideshows, FAQ accordions (`<details>`),
buttons. `tools/build_import.py` turns those into page content (falls back to the markdown export for
/the-madera, /financing and blog posts), and the theme's `style.css` styles them to match.
Raw live HTML is cached in `inventory/html/`. Pipeline:

```bash
node website/tools/serialize_live.js            # needs jtcollectivetinyhomes.com reachable
python3 website/tools/build_import.py
php wpcli.php run_import.php run_loc.php        # import.php then localize_images.php
```

Deliberate differences from GoDaddy: dark header (the logo is white and was invisible on GoDaddy's white
inner-page headers); dead "Built America" button now links to its blog post; contact forms are a
`[jtc_contact_form]` placeholder until HubSpot; LocalBusiness + FAQPage schema added.

### Rebuild v0.1: what's carried over as-is, and what isn't yet
- Same: every URL, `<title>`, meta description, page text, headings, image alt text, menu structure, footer licenses.
- Done in v0.2: GoDaddy's visual layouts (see above).
- Not yet: HubSpot token on the host (form is built, see §9), GA4/GTM, SEO plugin.

## 9. HubSpot lead capture (built)

- Portal: hub **248112820** (jacob@jtcollective.net). Custom Contact properties created 2026-11-30
  (group "Custom information"): `jtc_model_interest` (multi-checkbox), `jtc_intended_use`,
  `jtc_placement_location`, `jtc_timeline`, `jtc_budget`, `jtc_financing_interest`. Option values are
  hard-coded in `inc/lead-form.php` → `jtc_lead_options()`; keep them in sync if edited in HubSpot.
- Form: `[jtc_contact_form]` (theme `inc/lead-form.php`) on Home, Contact, Modular Homes, Fresno.
  Server-side upsert by email → `/crm/v3/objects/contacts/batch/upsert` (sets lifecycle stage Lead when
  allowed), then a Note on the contact with the message, source page and UTM/gclid/fbclid/referrer.
  Every lead is also emailed to jacob@jtcollective.net; subject starts `[ACTION NEEDED]` if HubSpot failed.
  Spam: honeypot + 3-second minimum. Fires `dataLayer` event `generate_lead` for GA4/GTM.
- **Needs before launch:** a HubSpot private app token with scopes `crm.objects.contacts.read` +
  `crm.objects.contacts.write`, set on the host in wp-config.php as `JTC_HUBSPOT_TOKEN` (never commit it).
  Also configure SMTP (e.g. WP Mail SMTP) so the backup emails actually deliver.
- Tested locally against a mock HubSpot API (payloads verified) and the no-HubSpot fallback.

## 10. Deploying to SiteGround (chosen host)

SSH/SFTP from the cloud session isn't possible (the sandbox only allows HTTPS through its proxy), so
deployment is two uploads in wp-admin. Build them with `tools/package.sh` → `dist/`:
1. `jtcollective-theme.zip` → Appearance → Themes → Add New → Upload Theme → Activate.
2. `jtc-site-importer.zip` → Plugins → Add New → Upload Plugin → Activate → Tools → JTC Site Import →
   **Run import**. Builds pages/posts/menus/settings, sets permalinks `/blog/f/%postname%`, turns on
   "Discourage search engines" (turn off at launch), then copies every photo from GoDaddy in resumable
   40-second rounds. Safe to re-run. Deactivate + delete the plugin afterwards.
Tested 2026-11-30 on a blank WordPress: 34/34 URLs/titles/descriptions match, 178 photos copied, no GoDaddy image links.
Latest zips are also in Google Drive (jacob@jtcollective.net) → "JT Collective Website – Install Files".
Then on the host: `JTC_HUBSPOT_TOKEN` in wp-config.php, WP Mail SMTP, SG Optimizer caching.

### Deployed 2026-11-30
Theme + import done on https://jacobb295.sg-host.com (via Claude in Chrome). Verified from the cloud session:
33/34 URLs/titles/descriptions match; 0 GoDaddy image refs; no broken images; importer deleted; noindex on.
Exception: the Tiny Fest post's slug was sanitized by WordPress to
`/blog/f/we-took-a-tiny-home-to-tiny-fest-costa-mesa-heres-what-happened`; the original
`…costa-mesa%E2%80%94here%E2%80%99s-what-happened` 301s there via WordPress's guess — add an explicit
redirect in Rank Math (Redirections) so it doesn't depend on the guess.

## 11. Open items

- [ ] Choose hosting
- [x] Crawl and inventory the live site (34 URLs)
- [x] Bring the full page text and image list into `inventory/`
- [x] Import all pages/posts into WordPress with identical URLs, titles and descriptions
- [x] Network now allows `img1.wsimg.com`, `wordpress.org`, `jtcollectivetinyhomes.com`
- [x] Photos downloaded and moved into the Media Library (`tools/localize_images.php`)
- [x] Back up the original photos to Google Drive (281 files)
- [x] Site live on SiteGround temporary domain (current WordPress)
- [ ] Explicit 301 for the Tiny Fest post (see §10)
- [ ] HubSpot token in wp-config.php, WP Mail SMTP, SiteGround Speed Optimizer
- [x] Match GoDaddy section layouts (hero, image/text rows, reviews, galleries, FAQ accordions)
- [x] /the-madera (plain <section> fallback in the serializer) and /financing (hand-built in `inventory/overrides/financing.json`, since GoDaddy puts its content inside the header block)
- [ ] Download all original photos before GoDaddy is cancelled
- [ ] Fill the remaining `TODO`s from the planning chat
- [ ] Edits to the cost blog post
- [ ] Isaac follow-up (details `TODO`)
- [ ] Wording for step 3 (wheel removal) — `TODO`
- [ ] More city pages after Fresno (Clovis, Madera, Visalia, …)
