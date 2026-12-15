import type { Metadata } from "next";
import Script from "next/script";
import { notFound } from "next/navigation";
import Shell from "../Shell";
import { BP, STATIC_PAGES, html, pageLd, pageMeta } from "@/lib/theme";
import { postLd, postMeta } from "@/lib/seo";
import { getPost, getPosts, fmtDate } from "@/lib/wp";
import { category, cover, readMins } from "@/lib/cards";

// One route for the theme's pages (/about/, /contact/, ...) and blog posts (/<post-slug>/),
// matching the live WordPress URLs.
type Props = { params: Promise<{ slug: string }> };
export const dynamicParams = false;

export async function generateStaticParams() {
  const posts = await getPosts();
  return [...STATIC_PAGES, ...posts.map((p) => p.slug)].map((slug) => ({ slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  if (STATIC_PAGES.includes(slug)) return pageMeta(slug);
  const post = await getPost(slug);
  return post ? postMeta(post) : {};
}

export default async function Page({ params }: Props) {
  const { slug } = await params;
  if (STATIC_PAGES.includes(slug)) {
    const active = ["about", "services", "contact"].includes(slug) ? slug : "";
    return (
      <>
        <Shell active={active} body={html(slug)} ld={pageLd(slug)} />
        {slug === "contact" && <Script src={`${BP}/theme/contact.js`} strategy="afterInteractive" />}
      </>
    );
  }
  const post = await getPost(slug);
  if (!post) notFound();
  const img = cover(post, "large");
  const body = `<header class="c-hero sm"><div class="veil"></div><div class="c-hero-in">
<span class="crumb" data-fade><a href="${BP}/insights/">Insights</a> / ${category(post)}</span>
<h1 data-fade>${post.title.rendered}</h1>
<div class="post-meta" data-fade><span>${fmtDate(post.date)}</span><span>${readMins(post)} min read</span></div></div></header>
<section class="pg-sec"><div class="pg-in">${img ? `<div class="post-cover"><img src="${img}" alt=""></div>` : ""}
<article class="prose">${post.content.rendered.replace(/(href)="https:\/\/fizurpro\.com\/(?!wp-content|wp-json|wp-admin|wp-includes|crm)/g, `$1="${BP}/`)}</article></div></section>`;
  return <Shell active="insights" body={body} ld={postLd(post)} />;
}
