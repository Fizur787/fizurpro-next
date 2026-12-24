import type { Metadata } from "next";
import Script from "next/script";
import Shell from "../Shell";
import { BP, html, pageLd, pageMeta } from "@/lib/theme";
import { getPosts } from "@/lib/wp";
import { articleCard, subscribeBand } from "@/lib/cards";

export const metadata: Metadata = pageMeta("insights");

export default async function Insights() {
  const posts = await getPosts();
  const body = html("insights")
    .replace(
      /(<div class="in-grid2" id="insGrid"[^>]*>)[\s\S]*?(<\/div>\s*<button class="c-btn ins-more)/,
      (_m, a, b) => `${a.replace('class="in-grid2"', 'class="ac-grid inview"')}${posts.slice(0, 12).map(articleCard).join("")}${b}`,
    )
    .replace(/(id="insMore"[^>]*>[^<]*<\/button>\s*<\/div>\s*<\/section>)/, `$1${subscribeBand()}`);
  return (
    <>
      <Shell active="insights" body={body} ld={pageLd("insights")} />
      <Script src={`${BP}/theme/insights.js`} strategy="afterInteractive" />
      <Script src={`${BP}/theme/newsletter.js?v=2`} strategy="afterInteractive" />
    </>
  );
}
