import type { MetadataRoute } from "next";
import { getPosts } from "@/lib/wp";
import { SERVICE_PAGES, STATIC_PAGES } from "@/lib/theme";
import { SITE } from "@/lib/seo";

export const dynamic = "force-static";

// Replaces WordPress's /wp-sitemap.xml once the Next.js site is live.
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const posts = await getPosts();
  const pages = ["", "insights", "resources", "get-started", ...STATIC_PAGES, ...SERVICE_PAGES.map((s) => `services/${s}`)];
  return [
    ...pages.map((p) => ({ url: `${SITE}/${p ? p + "/" : ""}`, changeFrequency: "monthly" as const, priority: p ? 0.7 : 1 })),
    ...posts.map((p) => ({ url: `${SITE}/${p.slug}/`, lastModified: p.modified || p.date, changeFrequency: "monthly" as const, priority: 0.6 })),
  ];
}
