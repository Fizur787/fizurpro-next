// Text of every public page and article, read by the site search (public/theme/search.js).
import { BP, SERVICE_PAGES, STATIC_PAGES, html, meta } from "@/lib/theme";
import { getPosts, plain } from "@/lib/wp";

export const dynamic = "force-static";

const MAX = 9000;
const text = (h: string) =>
  plain(h.replace(/<(script|style|svg|noscript)[\s\S]*?<\/\1>/gi, " ").replace(/<input[^>]*>/gi, " ").replace(/<[^>]+>/g, " "))
    .replace(/&rarr;|&#8599;|&copy;|&trade;/g, " ").replace(/&mdash;/g, "—").replace(/&ndash;/g, "–").replace(/&ldquo;|&rdquo;/g, '"')
    .replace(/&[a-z]+;/gi, " ").replace(/\s+/g, " ").trim().slice(0, MAX);
const heads = (h: string) => text([...h.matchAll(/<h[1-3][^>]*>([\s\S]*?)<\/h[1-3]>/gi)].map((m) => m[1]).join(" . "));
const name = (t: string) => t.replace(/\s*\|\s*FizurPro\s*$/, "");

export async function GET() {
  const page = (key: string, url: string, type: string) => {
    const h = html(key);
    return { t: name(meta[key]?.title || key), d: meta[key]?.description || "", u: `${BP}${url}`, k: type, h: heads(h), b: text(h) };
  };
  const extra = (t: string, d: string, url: string) => ({ t, d, u: `${BP}${url}`, k: "Page", h: "", b: d });
  const items = [
    ...SERVICE_PAGES.map((s) => page(`services__${s}`, `/services/${s}/`, "Service")),
    ...(await getPosts()).map((p) => ({
      t: plain(p.title.rendered), d: text(p.excerpt.rendered).slice(0, 200), u: `${BP}/${p.slug}/`, k: "Article",
      h: heads(p.content.rendered), b: text(p.content.rendered),
    })),
    page("home", "/", "Page"),
    ...STATIC_PAGES.map((s) => page(s, `/${s}/`, "Page")),
    extra("Insights and guides", "Articles about n8n, AI automation, websites, SEO and project controls.", "/insights/"),
    extra("Free automation resource library", "Free templates and downloads for automation, data and project work.", "/resources/"),
    extra("Get started free with FizurPro CRM", "Create your free FizurPro CRM account for leads, contacts and sales.", "/get-started/"),
    extra("Get FizurPro POS early access", "3 months free POS for shops, restaurants and online stores, connected to your CRM.", "/get-started/pos/"),
  ];
  return Response.json(items);
}
