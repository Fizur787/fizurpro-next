import { html, navHtml } from "@/lib/theme";

/** Theme nav + page body + footer, as raw markup from the ported theme. */
export default function Shell({ active, body }: { active: string; body: string }) {
  return (
    <>
      <div dangerouslySetInnerHTML={{ __html: navHtml(active) }} style={{ display: "contents" }} />
      <div dangerouslySetInnerHTML={{ __html: body }} style={{ display: "contents" }} />
      <div dangerouslySetInnerHTML={{ __html: html("footer") }} style={{ display: "contents" }} />
    </>
  );
}
