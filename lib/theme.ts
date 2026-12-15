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
