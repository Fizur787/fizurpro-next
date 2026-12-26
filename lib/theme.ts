import fs from "node:fs";
import path from "node:path";
import type { Metadata } from "next";

// Ported FizurPro v2 theme markup (see scripts/port-theme.mjs).
export const BP = process.env.NEXT_PUBLIC_BASE_PATH || "";
const dir = path.join(process.cwd(), "content");
type Seo = { canonical?: string; og?: Record<string, string>; twitter?: Record<string, string>; ld?: unknown[] };
type PageInfo = { title: string; description: string } & Seo;
export const meta: Record<string, PageInfo> & { _fonts?: string; _icons?: { rel: string; url: string; sizes?: string }[]; _postLd?: unknown } =
  JSON.parse(fs.readFileSync(path.join(dir, "meta.json"), "utf8"));

export const fontsHref = (meta._fonts as unknown as string) || "";
export const html = (key: string) => fs.readFileSync(path.join(dir, `${key}.html`), "utf8").replaceAll("__BP__", BP);
export const hasPage = (key: string) => fs.existsSync(path.join(dir, `${key}.html`));
/** Default sharing tags (the site share image) for pages that have none of their own. */
export const shareMeta = (title: string, description: string, url?: string): Pick<Metadata, "openGraph" | "twitter"> => {
  const og = meta.home.og!;
  return {
    openGraph: { type: "website", siteName: og.site_name, title, description, url,
      images: [{ url: og.image, width: Number(og["image:width"]), height: Number(og["image:height"]), alt: og["image:alt"] }] },
    twitter: { card: "summary_large_image", images: [og.image] },
  };
};
export const pageMeta = (key: string): Metadata => {
  const m = meta[key];
  if (!m) return {};
  const og = m.og || {};
  return {
    ...(og.image ? {} : shareMeta(m.title, m.description, m.canonical)),
    title: { absolute: m.title },
    description: m.description || undefined,
    alternates: m.canonical ? { canonical: m.canonical } : undefined,
    ...(og.type && { openGraph: {
      type: (og.type as "website" | "article") || "website",
      siteName: og.site_name, title: og.title, description: og.description, url: og.url,
      images: og.image ? [{ url: og.image, width: Number(og["image:width"]) || undefined, height: Number(og["image:height"]) || undefined, alt: og["image:alt"] }] : undefined,
    } }),
    ...(m.twitter?.card && { twitter: { card: m.twitter.card as "summary_large_image", images: m.twitter.image ? [m.twitter.image] : undefined } }),
  };
};
export const pageLd = (key: string) => meta[key]?.ld || [];
export const STATIC_PAGES = ["about", "services", "contact", "terms", "privacy-policy", "cookie-policy"];
export const SERVICE_PAGES = fs.readdirSync(dir).filter((f) => f.startsWith("services__")).map((f) => f.slice(10, -5));

/** Primary nav with the current section marked active. */
export function navHtml(active: string) {
  return html("nav")
    .replace(' class="active" aria-current="page"', "")
    .replace(`href="${BP}/${active ? active + "/" : ""}">`, `href="${BP}/${active ? active + "/" : ""}" class="active" aria-current="page">`);
}

/** WordPress back end that handles forms, chat and stats (staging WP for the preview). */
export const WP = (process.env.NEXT_PUBLIC_WP_FORMS || "https://staging.fizurpro.com").replace(/\/$/, "");
/** Google tag, Meta Pixel and visitor stats only run on the real site (FP_ANALYTICS=1). */
export const ANALYTICS = process.env.FP_ANALYTICS === "1";
const A = (meta as unknown as { _analytics?: { gt: string; pixel: string } })._analytics || { gt: "", pixel: "" };

/** GA4 measurement ID, read from the cookie notice script so it is only set in one place. */
const GA_ID = html("tail").match(/var GA="(G-[A-Z0-9]+)"/)?.[1] || "";

/** Widgets the live theme prints after the footer: cookie notice, website assistant, agent data, visitor stats. */
export function tailHtml() {
  const esc = (s: string) => s.replace(/\//g, "\\/");
  let t = html("tail")
    .replaceAll("https://fizurpro.com/wp-", `${WP}/wp-`)
    .replaceAll("https:\\/\\/fizurpro.com\\/wp-", `${esc(WP)}\\/wp-`)
    .replaceAll("https:\\/\\/fizurpro.com\\/privacy-policy\\/", `${esc(BP)}\\/privacy-policy\\/`);
  if (!ANALYTICS) {
    // Keep the cookie notice working, but send nothing to Google, Meta or the stats endpoint.
    t = t.replace(/var GA="G-[A-Z0-9]+"/, 'var GA=""').replace("if(loaded){return;}", "if(loaded||!GA){return;}");
    t = t.replace(/<script>\s*\(function\(\)\{\s*if\(false\|\|navigator\.webdriver\)[\s\S]*?<\/script>/, "");
  }
  return t;
}

/** Head scripts for analytics, as on the live site (Meta Pixel held until consent). */
export function analyticsHead(): { src?: string; code?: string }[] {
  if (!ANALYTICS) return [];
  const out: { src?: string; code?: string }[] = [];
  // Owner/team devices: opening any page with ?fp_internal=on stops Google Analytics on that browser, =off turns it back on.
  // Must run before the Google tag loads.
  if (GA_ID)
    out.push({ code: `(function(){var K='fzp_internal',m=location.search.match(/[?&]fp_internal=(on|off)(&|$)/),on=false;try{if(m){if(m[1]==='on')localStorage.setItem(K,'1');else localStorage.removeItem(K)}on=localStorage.getItem(K)==='1'}catch(e){}if(on)window['ga-disable-${GA_ID}']=true;if(m)addEventListener('load',function(){setTimeout(function(){try{var u=new URL(location.href);u.searchParams.delete('fp_internal');history.replaceState(history.state,'',u.pathname+u.search+u.hash)}catch(e){}var d=document.createElement('div');d.setAttribute('role','status');d.textContent=on?'Your visits on this browser are no longer counted in Google Analytics.':m[1]==='on'?'Could not save the setting. This browser is blocking site storage.':'Your visits on this browser are counted in Google Analytics again.';d.style.cssText='position:fixed;left:50%;top:20px;transform:translateX(-50%);z-index:100000;max-width:90vw;background:#0e1524;color:#fff;border:1px solid #4F46E5;border-radius:10px;padding:12px 18px;font:15px/1.4 Roboto,Arial,sans-serif';document.body.appendChild(d);setTimeout(function(){d.remove()},8000)},300)})})();` });
  // Google Analytics is loaded once, by the cookie notice in tail.html, and only after the visitor accepts.
  if (A.pixel)
    out.push({ code: `!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');var c=null;try{c=localStorage.getItem('fzp_consent')}catch(e){}fbq('consent',c==='yes'?'grant':'revoke');fbq('init','${A.pixel}');fbq('track','PageView');` });
  return out;
}

/** Config for the theme's AI chat (chat.js). */
export const chatConfig = () =>
  `var FZCHAT=${JSON.stringify({ rest: `${WP}/wp-json/fzv2/v1/chat`, calendly: "https://calendly.com/aiprofizur/consultation", logo: "https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg" })};`;

export const fpVars = () =>
  `window.FP_WP=${JSON.stringify(WP)};window.fpLink=function(u){return String(u||"").replace(/^https?:\\/\\/[^\\/]+/,${JSON.stringify(BP)})};`;
