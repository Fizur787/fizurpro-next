import type { MetadataRoute } from "next";
import { getPosts } from "@/lib/wp";
import { SERVICE_PAGES, STATIC_PAGES } from "@/lib/theme";
import { SITE } from "@/lib/seo";

export const dynamic = "force-static";

// Replaces WordPress's /wp-sitemap.xml once the Next.js site is live.
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const posts = await getPosts();
  const pages = ["", "insights", "resources", "get-started", "get-started/pos", ...STATIC_PAGES, ...SERVICE_PAGES.map((s) => `services/${s}`)];
  // WordPress dates have no time zone, which Google rejects as "Invalid date", so only the day is sent.
  return [
    ...pages.map((p) => ({ url: `${SITE}/${p ? p + "/" : ""}`, changeFrequency: "monthly" as const, priority: p ? 0.7 : 1 })),
    ...posts.map((p) => ({ url: `${SITE}/${p.slug}/`, lastModified: (p.modified || p.date).slice(0, 10), changeFrequency: "monthly" as const, priority: 0.6 })),
  ];
}
