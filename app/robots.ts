import type { MetadataRoute } from "next";
import { INDEXABLE, SITE } from "@/lib/seo";

export const dynamic = "force-static";

// Same rules as the live WordPress robots.txt; the staging preview blocks all crawling.
export default function robots(): MetadataRoute.Robots {
  if (!INDEXABLE) return { rules: { userAgent: "*", disallow: "/" } };
  return {
    rules: { userAgent: "*", disallow: "/wp-admin/", allow: "/wp-admin/admin-ajax.php" },
    sitemap: `${SITE}/sitemap.xml`,
  };
}
