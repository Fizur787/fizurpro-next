// WordPress REST API client. WordPress (fizurpro.com) stays the content back end.
const WP_URL = (process.env.WP_URL || "https://fizurpro.com").replace(/\/$/, "");
const OFFLINE = process.env.WP_OFFLINE === "1"; // local builds without network

export type WPPost = {
  id: number;
  slug: string;
  date: string;
  modified?: string;
  link: string;
  title: { rendered: string };
  excerpt: { rendered: string };
  content: { rendered: string };
  _embedded?: {
    "wp:featuredmedia"?: { source_url?: string; media_details?: { sizes?: Record<string, { source_url: string }> } }[];
    "wp:term"?: { name: string }[][];
  };
};

async function wp<T>(path: string, fallback: T): Promise<T> {
  if (OFFLINE) return fallback;
  let lastErr: unknown;
  for (let attempt = 1; attempt <= 4; attempt++) {
    try {
      const res = await fetch(`${WP_URL}/wp-json/wp/v2/${path}`, {
        headers: { Accept: "application/json" },
        cache: "force-cache",
        signal: AbortSignal.timeout(30000),
      });
      if (!res.ok) throw new Error(`WordPress API ${res.status} for ${path}`);
      return (await res.json()) as T;
    } catch (e) {
      lastErr = e;
      await new Promise((r) => setTimeout(r, attempt * 3000)); // network blips: retry
    }
  }
  throw lastErr;
}

const FIELDS = "id,slug,date,modified,link,title,excerpt,content,_links,_embedded&_embed=wp:featuredmedia,wp:term";

/** All published posts, newest first (pages through the API). */
export async function getPosts(): Promise<WPPost[]> {
  const all: WPPost[] = [];
  for (let page = 1; page <= 20; page++) {
    const batch = await wp<WPPost[]>(`posts?per_page=100&page=${page}&_fields=${FIELDS}`, []);
    all.push(...batch);
    if (batch.length < 100) break;
  }
  return all;
}

export async function getPost(slug: string): Promise<WPPost | null> {
  const list = await wp<WPPost[]>(`posts?slug=${encodeURIComponent(slug)}&_fields=${FIELDS}`, []);
  return list[0] ?? null;
}

export async function getPage(slug: string): Promise<WPPost | null> {
  const list = await wp<WPPost[]>(`pages?slug=${encodeURIComponent(slug)}&_fields=${FIELDS}`, []);
  return list[0] ?? null;
}

/** Strip tags and decode the few entities WordPress uses in titles/excerpts. */
export function plain(html: string): string {
  return html
    .replace(/<[^>]+>/g, "")
    .replace(/&#8217;|&rsquo;/g, "’").replace(/&#8216;/g, "‘")
    .replace(/&#8220;|&#8221;/g, '"').replace(/&#8211;/g, "–").replace(/&#8212;/g, "—")
    .replace(/&quot;|&#0?34;/g, '"').replace(/&#0?39;|&apos;/g, "'")
    .replace(/&#(\d+);/g, (_m, n) => String.fromCodePoint(Number(n)))
    .replace(/&amp;/g, "&").replace(/&nbsp;/g, " ").replace(/\[&hellip;\]|&hellip;/g, "…")
    .trim();
}

export const fmtDate = (d: string) =>
  new Date(d).toLocaleDateString("en-US", { year: "numeric", month: "short", day: "numeric" });

/** The SEO title and description WordPress prints for a post (set per post, not exposed in the REST API). */
export async function getPostSeo(link: string): Promise<{ title?: string; description?: string }> {
  if (process.env.WP_OFFLINE === "1") return {};
  for (let attempt = 1; attempt <= 3; attempt++) {
    try {
      const res = await fetch(link, { cache: "force-cache", signal: AbortSignal.timeout(30000) });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const head = (await res.text()).split("</head>")[0];
      const pick = (re: RegExp) => { const m = head.match(re); return m ? plain(m[1]) : undefined; };
      return { title: pick(/<title>([\s\S]*?)<\/title>/), description: pick(/<meta name="description" content="([^"]*)"/) };
    } catch {
      await new Promise((r) => setTimeout(r, attempt * 3000));
    }
  }
  return {};
}
