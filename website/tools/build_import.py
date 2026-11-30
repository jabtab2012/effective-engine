#!/usr/bin/env python3
"""Turn the scraped GoDaddy page exports (inventory/pages/*.md + inventory/urls.csv)
into website/import/content.json, which tools/import.php loads into WordPress.

Content is carried over as-is: same text, same headings, same images and alt text.
Only GoDaddy chrome is removed (menu, footer, cookie banner, carousel duplicates,
70px thumbnails, "An error occurred." widget errors, the dead GoDaddy form).
"""
import csv
import json
import re
import sys
from pathlib import Path

import markdown

ROOT = Path(__file__).resolve().parent.parent
INV = ROOT / "inventory"
OUT = ROOT / "import" / "content.json"
SITE = "https://jtcollectivetinyhomes.com"

IMG_MD = re.compile(r"!\[([^\]]*)\]\((https://img1\.wsimg\.com/[^)\s]+)\)")


def clean_img_url(url: str) -> str:
    """Drop GoDaddy crop/resize params and request a 1600px-wide rendition."""
    base = url.split("/:/")[0]
    return base + "/:/rs=w:1600,m"


def slug_to_file(url: str) -> str:
    path = url.replace(SITE, "")
    return (re.sub(r"[^a-z0-9]+", "_", path.lower()).strip("_") or "home") + ".md"


def extract_body(md: str, is_post: bool) -> tuple[str, str | None]:
    lines = md.split("\n")
    # Start: first H1 after the navigation block.
    start = next(i for i, l in enumerate(lines) if l.startswith("# "))
    date = None
    if is_post:
        # Blog template: "# Blogs" then the post. Skip to the post title (the line after "# Blogs"
        # that is either an H1/H2 heading or the post title text).
        rest = lines[start + 1 :]
        for j, l in enumerate(rest):
            m = re.match(r"^(?:#+\s*)?(.+)$", l.strip())
            if l.strip() and not l.startswith("![") and not l.startswith("[") and m:
                start = start + 1 + j
                break
    end = next(i for i, l in enumerate(lines) if l.startswith("Copyright ©"))
    if is_post:  # drop GoDaddy's share bar + "Recent Posts" widget
        end = next((i for i, l in enumerate(lines) if l.strip() == "Share this post:"), end)
    body = lines[start:end]
    if is_post:
        for l in body[:12]:
            m = re.search(r"\b([A-Z][a-z]+ \d{1,2}, 20\d\d)\b", l)
            if m:
                date = m.group(1)
                break
    return "\n".join(body), date


def scrub(md: str) -> str:
    out, seen_list_imgs = [], set()
    for line in md.split("\n"):
        s = line.strip()
        if s in ("An error occurred.", "Try again", "Send", "Cancel", "Get directions") or s.startswith(
            "This site is protected by reCAPTCHA"
        ):
            continue
        if "rs=w:70,h:70" in s:  # carousel thumbnails
            continue
        if re.fullmatch(r"\[#\]\([^)]*\)", s) or s.startswith("[All Posts]("):  # GoDaddy anchor/back widgets
            continue
        if s.startswith("- ![") or s.startswith("* !["):
            m = IMG_MD.search(s)
            if m:
                key = m.group(2).split("/:/")[0]
                if key in seen_list_imgs:  # carousel clones
                    continue
                seen_list_imgs.add(key)
        out.append(line)
    text = "\n".join(out)
    # GoDaddy contact form leftovers -> shortcode (HubSpot form goes here).
    text = re.sub(r"#### Contact Us\s*\n\s*Name\s*\n\s*Email\\?\*\s*\n\s*Phone\s*\n", "[jtc_contact_form]\n", text)

    def fix(m):
        alt = m.group(1)
        if alt.startswith("//img1.wsimg.com") or re.fullmatch(r"image\d+", alt):
            alt = ""  # placeholder alt on the live site; TODO real alt text
        return f"![{alt}]({clean_img_url(m.group(2))})"

    text = IMG_MD.sub(fix, text)
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip() + "\n"


def to_html(md: str) -> str:
    html = markdown.markdown(md, extensions=["extra", "sane_lists"])
    # Lists made only of images (galleries) -> grid.
    html = re.sub(
        r"<ul>\s*((?:<li><img[^>]*></li>\s*)+)</ul>",
        lambda m: '<div class="gallery-grid">' + re.sub(r"</?li>", "", m.group(1)) + "</div>",
        html,
    )
    html = re.sub(r'<img[^>]*src="data:image/svg\+xml[^"]*"[^>]*/?>', "", html)  # GoDaddy widget arrow icons
    html = html.replace("<img ", '<img loading="lazy" ')
    # Internal links: absolute live URLs -> root-relative so they work on any host.
    html = html.replace(f'href="{SITE}/', 'href="/').replace(f'href="{SITE}"', 'href="/"')
    return html


SECTIONS = INV / "sections"


def section_name(path: str) -> str:
    return (re.sub(r"[^a-z0-9%]+", "_", path.lower()).replace("%", "_").strip("_") or "home") + ".json"


def polish(html: str) -> str:
    """Small fixes to serialized GoDaddy sections."""
    # Overlay tiles: GoDaddy positions the heading over the photo; move it inside the tile.
    html = re.sub(
        r'(<h([1-6])>(?:(?!<h\d|</h\d).)*</h\2>)<div class="tile">(<img class="tile-bg"[^>]*>)<div class="tile-body"></div></div>',
        r'<div class="tile">\3<div class="tile-body">\1</div></div>',
        html,
    )
    # Review avatars: a lone initial letter.
    html = re.sub(r"<p>([A-Z])</p>", r'<p class="avatar" aria-hidden="true">\1</p>', html)
    html = re.sub(r'\sdata-[wh]="\d+"', "", html)
    html = re.sub(r'alt="(?://img1\.wsimg\.com[^"]*|image\d+)"', 'alt=""', html)  # GoDaddy placeholder alts
    html = html.replace(f'href="{SITE}/', 'href="/').replace(f'href="{SITE}"', 'href="/"')
    html = html.replace('href="//', 'href="https://')
    # Dead GoDaddy buttons (href="#"): link the Built America one to its post, drop the rest.
    html = re.sub(r'<a class="btn" href="(?:/?#)?">(BUILT AMERICA[^<]*)</a>',
                  r'<a class="btn" href="/blog/f/jt-collective-tiny-homes-was-featured-in-built-america-magazines">\1</a>', html, flags=re.I)
    html = re.sub(r'<p class="btn-wrap"><a class="btn" href="(?:/?#)?">[^<]*</a></p>', "", html)
    html = re.sub(r"<img ", '<img loading="lazy" ', html)
    return html


def sections_html(path: str) -> str | None:
    f = INV / "overrides" / section_name(path)  # hand-built pages win
    if not f.exists():
        f = SECTIONS / section_name(path)
    if not f.exists():
        return None
    data = json.loads(f.read_text(encoding="utf-8"))
    if not data["sections"]:
        return None
    out = []
    if data.get("hero"):
        out.append(f'<section class="jtc-hero"><img class="hero-img" src="{data["hero"]}" alt=""></section>')
    for sec in data["sections"]:
        cls = ["jtc-sec"]
        if sec["dark"]:
            cls.append("is-dark")
        elif sec["alt"]:
            cls.append("is-alt")
        if sec.get("fullBleed"):
            cls.append("is-bleed")
        bg = ""
        if sec.get("bgImg"):
            cls.append("has-bg")
            bg = f'<img class="sec-bg" src="{sec["bgImg"]}" alt="" style="--overlay:{sec.get("overlay") or 0.3}">'
            # The serializer wraps the whole banner in a tile; unwrap it.
            sec["html"] = re.sub(r'^<div class="tile"><img class="tile-bg"[^>]*><div class="tile-body">(.*)</div></div>$', r"\1", sec["html"], flags=re.S)
        style = f' style="background-color:{sec["bg"]}"' if sec["dark"] and sec.get("bg") and not sec.get("bgImg") else ""
        inner = polish(sec["html"])
        # GoDaddy's "Contact us" button opened a pop-up form; put the HubSpot-connected form inline.
        if path in ("/", "/contact-us") and re.search(r"<h[12]>Contact Us</h[12]>", inner) and "jtc_contact_form" not in inner:
            inner += '<div class="jtc-form">[jtc_contact_form]</div>'
        out.append(f'<section class="{" ".join(cls)}"{style}>{bg}<div class="sec-inner">{inner}</div></section>')
    return "\n".join(out)


def main():
    rows = list(csv.DictReader(open(INV / "urls.csv", encoding="utf-8")))
    items, missing = [], []
    for r in rows:
        f = INV / "pages" / slug_to_file(r["url"])
        if not f.exists():
            missing.append(f.name)
            continue
        is_post = r["type"] == "blog-post"
        body, date = extract_body(f.read_text(encoding="utf-8"), is_post)
        path = r["url"].replace(SITE, "").strip("/")
        items.append(
            {
                "type": "post" if is_post else "page",
                "kind": r["type"],
                "path": path,  # '' = home
                "slug": path.split("/")[-1] if path else "home",
                "title_tag": r["title"],
                "description": r["meta_description"],
                "h1": r["h1"].split(" | ")[0],
                "date": date,
                "html": ""
                if r["type"] == "blog-index"
                else (None if is_post else sections_html(r["url"].replace(SITE, "") or "/")) or to_html(scrub(body)),
            }
        )
    OUT.parent.mkdir(parents=True, exist_ok=True)
    OUT.write_text(json.dumps(items, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"{len(items)} items -> {OUT}")
    if missing:
        print("MISSING page files:", ", ".join(missing), file=sys.stderr)
        sys.exit(1)


if __name__ == "__main__":
    main()
