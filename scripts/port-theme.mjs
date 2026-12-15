// One-off port of the live FizurPro v2 theme into the Next.js app.
// Usage: node scripts/port-theme.mjs <snapshot-dir>
// Reads the live-page snapshot (branch `snapshot`) and writes:
//   content/*.html  – page bodies, nav and footer (internal links -> __BP__/path/)
//   content/meta.json – title + description per page
//   public/theme/*  – theme CSS/JS (WordPress REST calls pointed at fizurpro.com)
import fs from "node:fs";
import path from "node:path";
const snap = process.argv[2];
const out = path.resolve("content");
const pub = path.resolve("public/theme");
fs.mkdirSync(out, { recursive: true });
fs.mkdirSync(pub, { recursive: true });

const INTERNAL = /(href|action)="https:\/\/fizurpro\.com\/(?!wp-content|wp-json|wp-admin|wp-includes|crm)([^"]*)"/g;
const fixLinks = (h) => h.replace(INTERNAL, (_m, attr, p) => `${attr}="__BP__/${p}"`).replace(/(href|action)="\/(?!\/)/g, "$1=\"__BP__/");
const between = (h, a, b) => { const s = h.indexOf(a), e = h.indexOf(b, s); return s < 0 || e < 0 ? "" : h.slice(s, e); };
const decode = (s) => s.replace(/&#8211;/g, "–").replace(/&#8212;/g, "—").replace(/&amp;/g, "&").replace(/&#8217;/g, "’").replace(/&quot;/g, '"');

const pages = {
  home: "index.html", about: "about/index.html", services: "services/index.html", contact: "contact/index.html",
  insights: "insights/index.html", terms: "terms/index.html", "privacy-policy": "privacy-policy/index.html",
  "cookie-policy": "cookie-policy/index.html",
};
for (const d of fs.readdirSync(path.join(snap, "services"))) {
  if (fs.existsSync(path.join(snap, "services", d, "index.html"))) pages[`services__${d}`] = `services/${d}/index.html`;
}
const meta = {};
// SEO tags the live theme prints in <head>: canonical, Open Graph, Twitter and JSON-LD.
const head = (h) => h.slice(0, h.indexOf("</head>"));
function seoOf(h) {
  const hd = head(h);
  const og = {}, tw = {};
  for (const [, k, v] of hd.matchAll(/<meta property="og:([^"]+)" content="([^"]*)"/g)) og[k] = decode(v);
  for (const [, k, v] of hd.matchAll(/<meta name="twitter:([^"]+)" content="([^"]*)"/g)) tw[k] = decode(v);
  const ld = [...hd.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].map((m) => JSON.parse(m[1]));
  const canonical = (hd.match(/<link rel="canonical" href="([^"]*)"/) || [])[1] || "";
  return { canonical, og, twitter: tw, ld };
}
for (const [key, file] of Object.entries(pages)) {
  const h = fs.readFileSync(path.join(snap, file), "utf8");
  let body = between(h, '<div id="main-content"></div>', '<footer class="site-foot">').replace('<div id="main-content"></div>', "");
  fs.writeFileSync(path.join(out, `${key}.html`), fixLinks(body).trim() + "\n");
  meta[key] = {
    title: decode((h.match(/<title>([^<]*)<\/title>/) || [])[1] || ""),
    description: decode((h.match(/<meta name="description" content="([^"]*)"/) || [])[1] || ""),
    ...seoOf(h),
  };
  if (key === "home") {
    fs.writeFileSync(path.join(out, "nav.html"), fixLinks(between(h, '<nav class="nav"', '<div id="main-content">').trimEnd()) + "\n");
    // Widgets after the footer: agent data (webmcp), cookie notice, website assistant, visitor stats.
    fs.writeFileSync(path.join(out, "tail.html"), fixLinks(between(h, '<script id="fizurpro-webmcp">', "</body>")).trim() + "\n");
    const hd0 = head(h);
    meta._analytics = { gt: (hd0.match(/gtag\/js\?id=([A-Z0-9-]+)/) || [])[1] || "", pixel: (hd0.match(/initPixel\("(\d+)"/) || [])[1] || "" };
    fs.writeFileSync(path.join(out, "footer.html"), fixLinks(between(h, '<footer class="site-foot">', "</footer>") + "</footer>") + "\n");
    const fonts = (h.match(/href='(https:\/\/fonts\.googleapis\.com[^']+)'/) || [])[1] || "";
    meta._fonts = fonts.replace(/&#038;/g, "&");
    meta._icons = [...head(h).matchAll(/<link rel="(icon|apple-touch-icon)" href="([^"]*)"(?: sizes="([^"]*)")?/g)].map(([, rel, url, sizes]) => ({ rel, url, sizes }));
    // Site-wide organisation graph used on blog posts (same as other pages' first JSON-LD block).
    const post = fs.readdirSync(snap).find((d) => !["services", "wp-content", "wp-includes", ...Object.values(pages).map((f) => f.split("/")[0])].includes(d) && fs.existsSync(path.join(snap, d, "index.html")));
    if (post) meta._postLd = seoOf(fs.readFileSync(path.join(snap, post, "index.html"), "utf8")).ld[0];
  }
}
fs.writeFileSync(path.join(out, "meta.json"), JSON.stringify(meta, null, 2) + "\n");

const assets = path.join(snap, "wp-content/themes/fizurpro-v2/assets");
for (const f of fs.readdirSync(assets)) {
  const name = f.replace(/\?ver=[^.]*(\.[0-9]+)*(\.css)?$/, "");
  let txt = fs.readFileSync(path.join(assets, f), "utf8");
  txt = txt.replace(/(['"])\/wp-json\//g, "(window.FP_WP||'https://fizurpro.com')+$1/wp-json/").replace(/href="'\+p\.link\+'"/g, "href=\"'+(window.fpLink?fpLink(p.link):p.link)+'\"");
  fs.writeFileSync(path.join(pub, name), txt);
}
console.log(Object.keys(pages).join(" "), "\n", fs.readdirSync(pub).join(" "));
