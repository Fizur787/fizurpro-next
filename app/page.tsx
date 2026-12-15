import Link from "next/link";
import { getPosts } from "@/lib/wp";
import { PostCard } from "./components";

export default async function Home() {
  const posts = (await getPosts()).slice(0, 3);
  return (
    <>
      <section className="hero">
        <h1>Plan Smarter. Automate Faster.<br />Build Reliable Digital Operations.</h1>
        <p>AI automation, n8n workflows and project controls for growing businesses in the USA, UK, UAE and Europe.</p>
        <a className="btn" href="https://calendly.com/aiprofizur/consultation">Book a free consultation</a>
      </section>
      <section>
        <h2 className="sec">Latest insights</h2>
        <div className="grid">{posts.map((p) => <PostCard key={p.id} post={p} />)}</div>
        <p><Link href="/insights/">All insights →</Link></p>
        <div className="note">Next.js staging preview, step 2 of 5: posts load from WordPress. The full page designs come in step 3.</div>
      </section>
    </>
  );
}
