import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { getPost, getPosts, plain, fmtDate } from "@/lib/wp";

type Props = { params: Promise<{ slug: string }> };

export const dynamicParams = false;

export async function generateStaticParams() {
  const posts = await getPosts();
  return posts.length ? posts.map((p) => ({ slug: p.slug })) : [{ slug: "placeholder" }];
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const post = await getPost((await params).slug);
  if (!post) return {};
  return { title: `${plain(post.title.rendered)} | FizurPro`, description: plain(post.excerpt.rendered).slice(0, 155) };
}

export default async function PostPage({ params }: Props) {
  const post = await getPost((await params).slug);
  if (!post) notFound();
  return (
    <article className="post">
      <time>{fmtDate(post.date)}</time>
      <h1>{plain(post.title.rendered)}</h1>
      <div className="content" dangerouslySetInnerHTML={{ __html: post.content.rendered }} />
    </article>
  );
}
