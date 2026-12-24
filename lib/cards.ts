import { WPPost, plain, fmtDate } from "./wp";
import { BP } from "./theme";

const esc = (s: string) => s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/"/g, "&quot;");
export const readMins = (p: WPPost) => Math.max(1, Math.round(plain(p.content.rendered).split(/\s+/).length / 220));
/** Two uploaded article pictures were saved with empty boxes instead of letters. These replace them until the uploads are fixed. */
const COVER_FIX: Record<string, string> = {
  "copilot-studio-agents-lose-old-defender-blocking": "copilot-studio.jpg",
  "deepmind-adds-a-security-guard-to-ai-agents": "deepmind-guard.jpg",
};
export const cover = (p: WPPost, size = "large") => {
  if (COVER_FIX[p.slug]) return `${BP}/theme/covers/${COVER_FIX[p.slug]}`;
  const m = p._embedded?.["wp:featuredmedia"]?.[0];
  return m?.media_details?.sizes?.[size]?.source_url || m?.source_url || "";
};
export const category = (p: WPPost) => p._embedded?.["wp:term"]?.[0]?.[0]?.name || "Blog";

/** Same markup as the theme's post card (.pv). */
export function cardHtml(p: WPPost) {
  const img = cover(p, "large");
  const ex = plain(p.excerpt.rendered);
  return `<a class="pv" href="${BP}/${p.slug}/"><div class="pv-media">${img ? `<img src="${esc(img)}" alt="" loading="lazy">` : ""}<span class="pv-cat">${esc(category(p))}</span><span class="pv-time">${readMins(p)} min read</span></div><div class="pv-b"><span class="pv-d">${fmtDate(p.date)}</span><h3>${esc(plain(p.title.rendered))}</h3><p>${esc(ex.length > 130 ? ex.slice(0, 127).replace(/\s+\S*$/, "") + "..." : ex)}</p><span class="more">Read article <i>&rarr;</i></span></div></a>`;
}

/** Blog card in the "Related articles" style: rounded cover, bold title, read time. */
export function articleCard(p: WPPost) {
  const img = cover(p, "large");
  const t = plain(p.title.rendered);
  const media = img ? `<img src="${esc(img)}" alt="" loading="lazy">` : `<span class="ac-art">${esc(t.charAt(0))}</span>`;
  return `<a class="ac" href="${BP}/${p.slug}/"><span class="ac-img">${media}</span><h3>${esc(t)}</h3><span class="ac-time">${readMins(p)} min read</span></a>`;
}

/** Newsletter subscribe band (same look as the pop-up). */
export const subscribeBand = () =>
  `<section class="nl-band"><div class="nl-card nl-inline"><i class="nl-star s1"></i><i class="nl-star s2"></i><i class="nl-star s3"></i><i class="nl-star s4"></i><h2>Insight, Automation, News, and Data</h2><p>Subscribe to FizurPro News &amp; Insights, direct to your inbox.</p><form class="nl-form" novalidate><div class="nl-field"><label>Email *<input type="email" name="email" required autocomplete="email" placeholder="you@company.com"></label><input type="text" name="website" class="nl-hp" tabindex="-1" autocomplete="off" aria-hidden="true"></div><button type="submit">Subscribe now</button></form><p class="nl-msg" role="status"></p><p class="nl-fine">No spam. Unsubscribe anytime. See our <a href="${BP}/privacy-policy/">privacy policy</a>.</p></div></section>`;
