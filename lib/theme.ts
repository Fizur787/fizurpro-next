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
export const pageMeta = (key: string): Metadata => {
  const m = meta[key];
  if (!m) return {};
  const og = m.og || {};
  return {
    title: { absolute: m.title },
    description: m.description || undefined,
    alternates: m.canonical ? { canonical: m.canonical } : undefined,
    openGraph: !og.type ? undefined : {
      type: (og.type as "website" | "article") || "website",
      siteName: og.site_name, title: og.title, description: og.description, url: og.url,
      images: og.image ? [{ url: og.image, width: Number(og["image:width"]) || undefined, height: Number(og["image:height"]) || undefined, alt: og["image:alt"] }] : undefined,
    },
    twitter: !m.twitter?.card ? undefined : { card: (m.twitter?.card as "summary_large_image") || "summary_large_image", images: m.twitter?.image ? [m.twitter.image] : undefined },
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

/** Head scripts for analytics, as on the live site (Site Kit Google tag, Meta Pixel held until consent). */
export function analyticsHead(): { src?: string; code?: string }[] {
  if (!ANALYTICS) return [];
  const out: { src?: string; code?: string }[] = [];
  if (A.gt) {
    out.push({ src: `https://www.googletagmanager.com/gtag/js?id=${A.gt}` });
    out.push({ code: `window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("set","linker",{"domains":["fizurpro.com"]});gtag("js",new Date());gtag("config","${A.gt}");` });
  }
  if (A.pixel)
    out.push({ code: `!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');var c=null;try{c=localStorage.getItem('fzp_consent')}catch(e){}fbq('consent',c==='yes'?'grant':'revoke');fbq('init','${A.pixel}');fbq('track','PageView');` });
  return out;
}

/** Config for the theme's AI chat (chat.js). */
export const chatConfig = () =>
  `var FZCHAT=${JSON.stringify({ rest: `${WP}/wp-json/fzv2/v1/chat`, calendly: "https://calendly.com/aiprofizur/consultation", logo: "https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg" })};`;

export const fpVars = () =>
  `window.FP_WP=${JSON.stringify(WP)};window.fpLink=function(u){return String(u||"").replace(/^https?:\\/\\/[^\\/]+/,${JSON.stringify(BP)})};`;
