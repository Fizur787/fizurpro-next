import { html, navHtml } from "@/lib/theme";

/** Theme nav + page body + footer, as raw markup from the ported theme. */
export default function Shell({ active, body, ld = [] }: { active: string; body: string; ld?: unknown[] }) {
  return (
    <>
      <div dangerouslySetInnerHTML={{ __html: navHtml(active) }} style={{ display: "contents" }} />
      <div dangerouslySetInnerHTML={{ __html: body }} style={{ display: "contents" }} />
      <div dangerouslySetInnerHTML={{ __html: html("footer") }} style={{ display: "contents" }} />
      {ld.map((d, i) => (
        <script key={i} type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(d).replace(/</g, "\\u003c") }} />
      ))}
    </>
  );
}
