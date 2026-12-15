import type { Metadata } from "next";
import Shell from "./Shell";
import { html, pageLd, pageMeta } from "@/lib/theme";
import { getPosts } from "@/lib/wp";
import { cardHtml } from "@/lib/cards";

export const metadata: Metadata = pageMeta("home");

export default async function Home() {
  const posts = (await getPosts()).slice(0, 3);
  const body = html("home").replace(
    /(<div class="in-grid2" id="posts-x">)[\s\S]*?(<\/div>\s*<\/div>\s*<\/section>)/,
    (_m, a, b) => `${a}${posts.map(cardHtml).join("")}${b}`,
  );
  return <Shell active="" body={body} ld={pageLd("home")} />;
}
