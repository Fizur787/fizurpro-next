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
for (const [key, file] of Object.entries(pages)) {
  const h = fs.readFileSync(path.join(snap, file), "utf8");
  let body = between(h, '<div id="main-content"></div>', '<footer class="site-foot">').replace('<div id="main-content"></div>', "");
  fs.writeFileSync(path.join(out, `${key}.html`), fixLinks(body).trim() + "\n");
  meta[key] = {
    title: decode((h.match(/<title>([^<]*)<\/title>/) || [])[1] || ""),
    description: decode((h.match(/<meta name="description" content="([^"]*)"/) || [])[1] || ""),
  };
  if (key === "home") {
    fs.writeFileSync(path.join(out, "nav.html"), fixLinks(between(h, '<nav class="nav"', '<div id="main-content">').trimEnd()) + "\n");
    fs.writeFileSync(path.join(out, "footer.html"), fixLinks(between(h, '<footer class="site-foot">', "</footer>") + "</footer>") + "\n");
    const fonts = (h.match(/href='(https:\/\/fonts\.googleapis\.com[^']+)'/) || [])[1] || "";
    meta._fonts = fonts.replace(/&#038;/g, "&");
  }
}
fs.writeFileSync(path.join(out, "meta.json"), JSON.stringify(meta, null, 2) + "\n");

const assets = path.join(snap, "wp-content/themes/fizurpro-v2/assets");
for (const f of fs.readdirSync(assets)) {
  const name = f.replace(/\?ver=[^.]*(\.[0-9]+)*(\.css)?$/, "");
  if (/^chat\./.test(name)) continue; // chat comes with the forms/CRM step
  let txt = fs.readFileSync(path.join(assets, f), "utf8");
  txt = txt.replace(/(['"])\/wp-json\//g, "$1https://fizurpro.com/wp-json/");
  fs.writeFileSync(path.join(pub, name), txt);
}
console.log(Object.keys(pages).join(" "), "\n", fs.readdirSync(pub).join(" "));
