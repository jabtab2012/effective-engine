// Render each live GoDaddy page in a real browser and serialize its visible content sections
// into clean, semantic HTML that keeps GoDaddy's layout (section backgrounds, columns,
// carousels, overlay tiles, buttons). Output: inventory/sections/<name>.json
//
//   node tools/serialize_live.js            # all URLs in inventory/urls.csv
//   node tools/serialize_live.js /the-magnolia /   # just these paths
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const SITE = 'https://jtcollectivetinyhomes.com';
const OUT = path.join(ROOT, 'inventory', 'sections');

function pathsFromCsv() {
  const lines = fs.readFileSync(path.join(ROOT, 'inventory', 'urls.csv'), 'utf8').trim().split('\n').slice(1);
  return lines.map(l => l.split(',')[0].replace(SITE, '') || '/');
}
const nameFor = p => (p.toLowerCase().replace(/[^a-z0-9%]+/g, '_').replace(/%/g, '_').replace(/^_+|_+$/g, '') || 'home');

// Runs inside the page.
function serializePage() {
  const BASE = u => (u || '').split('/:/')[0].replace(/^\/\//, 'https://');
  const isWs = u => /img1\.wsimg\.com\/isteam\/ip\//.test(u || '');
  const esc = s => (s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const visible = el => {
    const cs = getComputedStyle(el);
    if (cs.display === 'none' || cs.visibility === 'hidden' || +cs.opacity === 0) return false;
    const r = el.getBoundingClientRect();
    return r.width > 0 && r.height > 0;
  };
  const bgUrl = el => {
    const bgi = getComputedStyle(el).backgroundImage || '';
    const m = bgi.match(/url\("([^"]+)"\)/) || bgi.match(/url\(([^)]+)\)/);
    return m && isWs(m[1]) ? BASE(m[1]) : null;
  };
  const imgSrc = img => {
    for (const a of ['data-srclazy', 'src']) {
      const v = img.getAttribute(a);
      if (v && isWs(v) && !/transparent_placeholder/.test(v)) return BASE(v);
    }
    const c = img.currentSrc || '';
    return isWs(c) && !/transparent_placeholder/.test(c) ? BASE(c) : null;
  };
  const lum = c => {
    const m = (c || '').match(/rgba?\(([\d.]+),\s*([\d.]+),\s*([\d.]+)(?:,\s*([\d.]+))?/);
    if (!m || (m[4] !== undefined && +m[4] < 0.5)) return null;
    return (0.2126 * m[1] + 0.7152 * m[2] + 0.0722 * m[3]) / 255;
  };

  const INLINE = new Set(['STRONG', 'B', 'EM', 'I', 'BR', 'U', 'SPAN', 'A']);
  function inline(el) {
    let out = '';
    el.childNodes.forEach(n => {
      if (n.nodeType === 3) out += esc(n.textContent);
      else if (n.nodeType === 1) {
        if (!visible(n) && n.tagName !== 'BR') return;
        const t = n.tagName;
        if (t === 'BR') out += '<br>';
        else if (t === 'STRONG' || t === 'B') out += '<strong>' + inline(n) + '</strong>';
        else if (t === 'EM' || t === 'I') out += '<em>' + inline(n) + '</em>';
        else if (t === 'A') {
          const h = n.getAttribute('href');
          out += h && h !== '#' ? `<a href="${esc(h)}">${inline(n)}</a>` : inline(n);
        } else out += inline(n);
      }
    });
    return out;
  }

  function walk(el, depth) {
    if (el.nodeType === 3) {
      const t = el.textContent.trim();
      return t ? `<p>${esc(t)}</p>` : '';
    }
    if (el.nodeType !== 1) return '';
    const ux = el.getAttribute('data-ux') || '';
    const tag = el.tagName;
    // FAQ accordion item: <button> question + hidden answer -> <details>
    if (el.nodeType === 1 && el.querySelector(':scope > button [data-aid^="FAQ_QUESTION"]')) {
      const q = el.querySelector('[data-aid^="FAQ_QUESTION"]').textContent.trim();
      const a = el.querySelector('[data-aid^="FAQ_ANSWER"]');
      let ans = '';
      if (a) a.querySelectorAll('p, li').forEach(n => { if (n.tagName === 'P' && n.closest('li')) return; const t = n.textContent.trim(); if (t) ans += n.tagName === 'LI' ? `<li>${esc(t)}</li>` : `<p>${esc(t)}</p>`; });
      ans = ans.replace(/(<li>.*?<\/li>)+/g, m => `<ul>${m}</ul>`);
      return `<details class="faq"><summary>${esc(q)}</summary>${ans}</details>`;
    }
    if (['SCRIPT', 'STYLE', 'NOSCRIPT', 'SVG', 'svg', 'BUTTON', 'INPUT', 'TEXTAREA', 'LABEL', 'SELECT'].includes(tag)) return '';
    if (/^(Icon|SVG|Loader|CarouselButton|CloseIcon|IconSocial)/.test(ux)) return '';
    if (ux === 'Form' || tag === 'FORM') return '<div class="jtc-form">[jtc_contact_form]</div>';
    if (!visible(el) && ux !== 'Carousel') return '';

    if (tag === 'IFRAME') {
      const s = el.getAttribute('src') || el.getAttribute('data-src');
      return s ? `<div class="embed"><iframe src="${esc(s)}" loading="lazy" allowfullscreen title="${esc(el.title || 'Embedded content')}"></iframe></div>` : '';
    }
    if (/^H[1-6]$/.test(tag)) {
      const t = inline(el).trim();
      return t ? `<${tag.toLowerCase()}>${t}</${tag.toLowerCase()}>` : '';
    }
    if (tag === 'IMG') {
      const s = imgSrc(el);
      const r = el.getBoundingClientRect();
      if (!s || r.width < 60) return '';
      return `<img src="${esc(s)}" alt="${esc(el.getAttribute('alt') || '')}" data-w="${Math.round(r.width)}" data-h="${Math.round(r.height)}">`;
    }
    if (ux === 'Carousel') {
      const seen = new Set(), imgs = [];
      el.querySelectorAll('img').forEach(i => {
        const s = imgSrc(i);
        const r = i.getBoundingClientRect();
        if (s && !seen.has(s) && r.width > 100) { seen.add(s); imgs.push(`<img src="${esc(s)}" alt="${esc(i.getAttribute('alt') || '')}">`); }
      });
      el.querySelectorAll('*').forEach(d => { const b = bgUrl(d); if (b && !seen.has(b) && d.getBoundingClientRect().width > 100) { seen.add(b); imgs.push(`<img src="${esc(b)}" alt="">`); } });
      // Carousels of cards (reviews) have text content; keep cards instead of images.
      const cards = [...el.querySelectorAll('[data-ux="ContentCard"]')];
      if (cards.length) {
        const seenText = new Set(); let out = '';
        cards.forEach(c => { const k = c.innerText.trim(); if (k && !seenText.has(k)) { seenText.add(k); out += `<div class="card">${children(c, depth + 1)}</div>`; } });
        return `<div class="cards">${out}</div>`;
      }
      return imgs.length ? `<div class="slideshow">${imgs.join('')}</div>` : '';
    }
    if (/^Button|ContentCardButton|^Link$/.test(ux) || (tag === 'A' && /Button/.test(ux))) {
      const h = el.getAttribute('href');
      const t = el.innerText.trim();
      if (!t) return '';
      return `<p class="btn-wrap"><a class="btn" href="${esc(h || '#')}">${esc(t)}</a></p>`;
    }
    if (tag === 'P' || ux === 'ContentText' && el.children.length === 0) {
      const t = inline(el).trim();
      return t ? `<p>${t}</p>` : '';
    }
    if (tag === 'UL' || tag === 'OL') {
      const items = [...el.children].filter(li => visible(li)).map(li => {
        const hasBlock = li.querySelector('img,h1,h2,h3,h4,h5,h6,p,div[data-ux]');
        return hasBlock ? `<li>${children(li, depth + 1)}</li>` : `<li>${inline(li).trim()}</li>`;
      }).filter(x => x !== '<li></li>');
      return items.length ? `<${tag.toLowerCase()}>${items.join('')}</${tag.toLowerCase()}>` : '';
    }
    if (tag === 'BLOCKQUOTE') return `<blockquote>${children(el, depth + 1)}</blockquote>`;

    // Overlay tile: element with a big background photo and text on top.
    const bg = bgUrl(el);
    const r = el.getBoundingClientRect();
    if (bg && r.width > 150 && r.height > 150 && depth > 0) {
      return `<div class="tile"><img class="tile-bg" src="${esc(bg)}" alt=""><div class="tile-body">${children(el, depth + 1)}</div></div>`;
    }
    if (ux === 'Grid') {
      const cells = [...el.children].filter(c => visible(c));
      const total = cells.reduce((a, c) => a + c.getBoundingClientRect().width, 0) || 1;
      const rows = new Map();
      cells.forEach(c => { const y = Math.round(c.getBoundingClientRect().top); if (!rows.has(y)) rows.set(y, []); rows.get(y).push(c); });
      const single = [...rows.values()].every(rr => rr.length === 1);
      if (single) return cells.map(c => children(c, depth + 1)).join('');
      const perRow = Math.max(...[...rows.values()].map(rr => rr.length));
      const inner = cells.map(c => {
        const w = c.getBoundingClientRect().width;
        const html = children(c, depth + 1);
        return html.trim() ? `<div class="col" style="--w:${Math.max(1, Math.round((w / total) * 12 * rows.size))}">${html}</div>` : '';
      }).join('');
      return `<div class="row" data-cols="${perRow}">${inner}</div>`;
    }
    if (ux === 'ContentCard') return `<div class="card">${children(el, depth + 1)}</div>`;
    if (ux === 'HR') return '<hr>';
    return children(el, depth + 1);
  }
  const children = (el, depth) => [...el.childNodes].map(n => walk(n, depth)).join('');

  // Content widgets = everything between the header widget and the footer widget.
  let widgets = [...document.querySelectorAll('[data-ux="Widget"],[data-ux="WidgetBanner"]')]
    .filter(w => !w.parentElement.closest('[data-ux="Widget"],[data-ux="WidgetBanner"]'));
  // Some pages (e.g. /the-madera, /financing) use plain <section> blocks without Widget wrappers.
  if (!widgets.length) {
    widgets = [...document.querySelectorAll('section')]
      .filter(sec => !sec.parentElement.closest('section'))
      .filter(sec => !sec.querySelector('nav, [data-ux^="Nav"]') && !/Copyright ©/.test(sec.innerText));
  }
  const sections = [];
  widgets.forEach(w => {
    if (w.querySelector('[data-ux="Header"],[data-ux="FooterDetails"],[data-ux="NavFooter"]')) return;
    if (/cookie/i.test(w.innerText) && w.innerText.length < 400) return;
    // Section style
    let bgColor = null, bgImg = null, overlay = 0;
    const cands = [w, ...w.querySelectorAll('[data-ux^="Section"],[data-ux="Background"]')];
    for (const c of cands) {
      const cs = getComputedStyle(c);
      if (!bgColor && lum(cs.backgroundColor) !== null) bgColor = cs.backgroundColor;
      const b = bgUrl(c);
      if (b && !bgImg && c.getBoundingClientRect().width > document.documentElement.clientWidth * 0.9) {
        bgImg = b;
        const g = cs.backgroundImage.match(/rgba\([^)]*,\s*([\d.]+)\)/); overlay = g ? +g[1] : 0;
      }
    }
    const L = lum(bgColor);
    const html = children(w, 0).replace(/(<p>\s*<\/p>)+/g, '');
    if (!html.trim()) return;
    const fullBleed = !!w.querySelector('[data-ux="Carousel"]') && [...w.querySelectorAll('[data-ux="Carousel"]')].some(c => c.getBoundingClientRect().width >= document.documentElement.clientWidth - 2);
    sections.push({ id: w.id, ux: w.getAttribute('data-ux'), dark: !!bgImg || (L !== null && L < 0.35), alt: L !== null && L >= 0.35 && L < 0.985, bg: bgColor, bgImg, overlay, fullBleed, html });
  });
  // Page hero/header image (GoDaddy header widget with a big background photo).
  let hero = null;
  const hdr = document.querySelector('[data-ux="Header"]');
  if (hdr) hdr.querySelectorAll('*').forEach(e => { const b = bgUrl(e); if (b && !hero && e.getBoundingClientRect().width > document.documentElement.clientWidth * 0.9 && e.getBoundingClientRect().height > 200) hero = b; });
  return { hero, sections };
}

(async () => {
  const targets = process.argv.slice(2).length ? process.argv.slice(2) : pathsFromCsv();
  fs.mkdirSync(OUT, { recursive: true });
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1280, height: 900 } });
  for (const t of targets) {
    for (let attempt = 0; attempt < 3; attempt++) {
      try {
        await p.goto(SITE + t, { waitUntil: 'networkidle', timeout: 90000 });
        await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 400) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } window.scrollTo(0, 0); });
        await p.waitForTimeout(1500);
        const data = await p.evaluate(serializePage);
        fs.writeFileSync(path.join(OUT, nameFor(t) + '.json'), JSON.stringify({ path: t, ...data }, null, 1));
        console.log(t, data.sections.length, 'sections', data.hero ? 'hero' : '');
        break;
      } catch (e) {
        console.log('retry', t, e.message.slice(0, 80));
        await p.waitForTimeout(3000);
      }
    }
  }
  await b.close();
})();
