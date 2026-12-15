import { WPPost, plain, fmtDate } from "./wp";
import { BP } from "./theme";

const esc = (s: string) => s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/"/g, "&quot;");
export const readMins = (p: WPPost) => Math.max(1, Math.round(plain(p.content.rendered).split(/\s+/).length / 220));
export const cover = (p: WPPost, size = "large") => {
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
