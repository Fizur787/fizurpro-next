import Link from "next/link";
import { WPPost, plain, fmtDate } from "@/lib/wp";

export function PostCard({ post }: { post: WPPost }) {
  return (
    <article className="card">
      <time>{fmtDate(post.date)}</time>
      <h3><Link href={`/insights/${post.slug}/`}>{plain(post.title.rendered)}</Link></h3>
      <p>{plain(post.excerpt.rendered).slice(0, 180)}</p>
    </article>
  );
}
