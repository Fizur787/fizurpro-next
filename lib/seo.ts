import type { Metadata } from "next";
import { WPPost, plain } from "./wp";
import { meta } from "./theme";
import { cover } from "./cards";

/** The public site. Canonical URLs always point here, also on the staging preview. */
export const SITE = "https://fizurpro.com";
/** Only the real site may be indexed; the staging preview stays noindex. */
export const INDEXABLE = process.env.FP_INDEX === "1";

export const robotsMeta: Metadata["robots"] = INDEXABLE
  ? { index: true, follow: true, "max-image-preview": "large" }
  : { index: false, follow: false };

const short = (s: string, n = 160) => (s.length <= n ? s : s.slice(0, n).replace(/\s+\S*$/, "") + "…");
const postUrl = (p: WPPost) => `${SITE}/${p.slug}/`;

export function postMeta(p: WPPost): Metadata {
  const title = plain(p.title.rendered);
  const description = short(plain(p.excerpt.rendered));
  const img = cover(p, "large");
  return {
    title: { absolute: `${title} | FizurPro` },
    description,
    alternates: { canonical: postUrl(p) },
    openGraph: { type: "article", siteName: "FizurPro", title, description, url: postUrl(p), images: img ? [img] : undefined,
      publishedTime: p.date, modifiedTime: p.modified },
    twitter: { card: "summary_large_image", images: img ? [img] : undefined },
  };
}

/** Same JSON-LD blocks the live theme prints on a post. */
export function postLd(p: WPPost) {
  const title = plain(p.title.rendered);
  const url = postUrl(p);
  const img = cover(p, "large");
  return [
    meta._postLd,
    { "@context": "https://schema.org", "@type": "BlogPosting", "@id": `${url}#article`, headline: title, url,
      datePublished: p.date, dateModified: p.modified || p.date, ...(img ? { image: img } : {}),
      author: { "@type": "Person", name: "Md Mostafizur Rahman", url: `${SITE}/about/` },
      publisher: { "@id": `${SITE}/#organization` }, mainEntityOfPage: url },
    { "@context": "https://schema.org", "@type": "BreadcrumbList", itemListElement: [
      { "@type": "ListItem", position: 1, name: "Home", item: `${SITE}/` },
      { "@type": "ListItem", position: 2, name: title, item: url }] },
  ].filter(Boolean);
}
