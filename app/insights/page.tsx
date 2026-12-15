import type { Metadata } from "next";
import Script from "next/script";
import Shell from "../Shell";
import { BP, html, pageLd, pageMeta } from "@/lib/theme";
import { getPosts } from "@/lib/wp";
import { cardHtml } from "@/lib/cards";

export const metadata: Metadata = pageMeta("insights");

export default async function Insights() {
  const posts = await getPosts();
  const body = html("insights").replace(
    /(<div class="in-grid2" id="insGrid"[^>]*>)[\s\S]*?(<\/div>\s*(?:<div class="ins-more|<\/div>\s*<\/section>))/,
    (_m, a, b) => `${a.replace('class="in-grid2"', 'class="in-grid2 inview"')}${posts.slice(0, 9).map(cardHtml).join("")}${b}`,
  );
  return (
    <>
      <Shell active="insights" body={body} ld={pageLd("insights")} />
      <Script src={`${BP}/theme/insights.js`} strategy="afterInteractive" />
    </>
  );
}
