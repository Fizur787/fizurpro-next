import type { Metadata } from "next";
import { getPosts } from "@/lib/wp";
import { PostCard } from "../components";

export const metadata: Metadata = { title: "Insights | FizurPro" };

export default async function Insights() {
  const posts = await getPosts();
  return (
    <section>
      <h1 className="sec">Insights</h1>
      <div className="grid">{posts.map((p) => <PostCard key={p.id} post={p} />)}</div>
    </section>
  );
}
