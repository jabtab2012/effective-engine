# JT Collective Tiny Homes — GoDaddy → WordPress rebuild

Project brief for Claude Code. Read this first every session.

**Goal:** Rebuild https://jtcollectivetinyhomes.com (currently GoDaddy Website Builder) in WordPress
without losing search rankings, and make marketing and lead tracking better than it is today.

Anything marked `TODO` is unknown. Never fill it with a guess — ask, or pull it from the live site.

---

## 1. Status

| Item | Status |
|---|---|
| Hosting | **Undecided** — WordPress.com Business+, or self-hosted (SiteGround / WP Engine / GoDaddy Managed WP). Build so either works; start with a local WordPress copy. |
| Site inventory (crawl) | **Not started.** The cloud session's network policy blocks `jtcollectivetinyhomes.com`; add it under Allowed domains, or run the crawl locally. |
| Photo originals | Not downloaded |
| Brief details from the claude.ai planning chat | Partially captured; see section 8 for what's missing |

---

## 2. Business facts

- **Business:** JT Collective (tiny homes on wheels + modular homes)
- **Domain:** jtcollectivetinyhomes.com · **Email domain:** jtcollective.net
- **Phone:** (408) 825-3707 — keep this as the main number in the footer and Google Business Profile (local SEO).
- **Hours:** Mon–Fri 8am–4pm
- **Address:** `TODO`
- **CSLB license:** #1164730 (must stay in the footer)
- **DMV license numbers:** `TODO` (must stay in the footer)
- **Certifications:** `TODO`
- **Press / "As Seen In":** New Atlas, Yanko Design (article URLs `TODO`) — others `TODO`
- **Review quotes:** `TODO` (Google reviews live on Google; they're unaffected by the move)

### Models
| Model | Type | Sizes | Price | Current URL |
|---|---|---|---|---|
| The Magnolia | `TODO` | `TODO` | `TODO` | /the-magnolia |
| Cedar Ridge | `TODO` | `TODO` | `TODO` | /cedar-ridge-model |
| Cedar Ridge XL | `TODO` | `TODO` | `TODO` | `TODO` |
| Summit | **Both on wheels AND modular** | `TODO` | `TODO` | `TODO` |
| Pods | `TODO` | `TODO` | `TODO` | `TODO` |

---

## 3. Site map (to verify against the crawl)

Every URL must stay exactly the same, or get a 301 redirect. Record the title, meta description and
image alt text for every page in `inventory/urls.csv` (create it during the crawl).

- Home
- Tiny Homes on Wheels
- Modular
- Model pages: Magnolia (/the-magnolia), Cedar Ridge (/cedar-ridge-model), Cedar Ridge XL, Summit
- Gallery · Pods · Our Story · Build With Us · Financing · FAQs · Contact
- Fresno city page (/tiny-homes-fresno)
- 6 customer-build pages (URLs `TODO`)
- All blog posts (URLs `TODO`)
- Footer: CSLB + DMV numbers, hours, phone

Professional photo shoots to download as originals: Summit, Voelz, Madera, Nelson.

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
2. Crawl and inventory the current site → `inventory/`.
3. Build on a temporary address (local first).
4. Forms → HubSpot, GA4/GTM, Search Console, pixels, redirects.
5. Testing checklist (every URL, every form, every tracking event, mobile, speed).
6. Domain switch (DNS: website records only).
7. Monitor Search Console daily for 2–4 weeks.

---

## 8. Open items

- [ ] Choose hosting
- [ ] Allow `jtcollectivetinyhomes.com` in the cloud network settings (or crawl locally) and run the inventory
- [ ] Fill every `TODO` above from the planning chat or the crawl
- [ ] Edits to the cost blog post
- [ ] Isaac follow-up (details `TODO`)
- [ ] Wording for step 3 (wheel removal) — `TODO`
- [ ] More city pages after Fresno (Clovis, Madera, Visalia, …)
