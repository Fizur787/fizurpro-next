import type { Metadata } from "next";
import Script from "next/script";
import Shell from "../Shell";
import { BP, WP, shareMeta } from "@/lib/theme";
import { SITE } from "@/lib/seo";

const title = "Free Automation Resource Library | FizurPro";
const description = "Free n8n workflow template, 30 AI prompts for small business and an automation readiness checklist. Sign up free to download.";

export const metadata: Metadata = {
  title: { absolute: title },
  description,
  alternates: { canonical: `${SITE}/resources/` },
  ...shareMeta(title, description, `${SITE}/resources/`),
};

const F = `${BP}/library/fp-k7q2`;
const items = [
  { t: "n8n Lead Capture Workflow", k: "n8n template · JSON", d: "Import into n8n: a new website enquiry is saved to Google Sheets and gets an instant personal reply by Gmail.", f: `${F}/n8n-lead-capture-workflow.json` },
  { t: "30 AI Prompts for Small Business", k: "PDF guide · 3 pages", d: "Ready-to-use prompts for sales, customer service, operations, marketing and admin. Fill in the brackets and paste.", f: `${F}/ai-prompts-small-business.pdf` },
  { t: "Automation Readiness Checklist", k: "PDF checklist · 20 checks", d: "Score your processes, data, tools and team in 10 minutes and see which workflow to automate first.", f: `${F}/automation-readiness-checklist.pdf` },
];

export default function Resources() {
  const cards = items
    .map((i) => `<article class="lib-card"><span class="lib-kind">${i.k}</span><h3>${i.t}</h3><p>${i.d}</p><a class="lib-dl" data-href="${i.f}" href="#lib-join" download>Download free</a></article>`)
    .join("");
  const body = `<header class="c-hero sm"><div class="veil"></div><div class="c-hero-in"><h1 data-fade>Free resource library</h1><p data-fade>Templates, prompts and checklists we use with clients. Sign up free and download them all.</p></div></header>
<section class="lib-sec" id="lib">
<div class="lib-grid">${cards}</div>
<form class="acc-card lib-join" id="lib-join" data-api="${WP}/wp-json/fizurpro-headless/v1/library" novalidate>
<h2>Get free access</h2>
<p class="lib-sub">One sign-up unlocks every download, now and as we add more.</p>
<label>Your name<input type="text" name="name" autocomplete="name" required maxlength="120"></label>
<label>Email<input type="text" name="email" autocomplete="email" inputmode="email" required></label>
<label>Business <span class="opt">(optional)</span><input type="text" name="business" autocomplete="organization" maxlength="190"></label>
<label class="hp" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
<label class="lib-consent"><input type="checkbox" name="consent" value="1" required><span>I agree FizurPro may email me about these resources and its services. I can unsubscribe any time. See the <a href="${BP}/privacy-policy/">Privacy Policy</a>.</span></label>
<button type="submit">Unlock the library</button>
<p class="lib-msg" role="status" aria-live="polite"></p>
</form>
<div class="acc-card lib-done"><h2>You're in</h2><p class="lib-sub">Every download above is now unlocked. Want one of these set up for your business? <a href="https://calendly.com/aiprofizur/consultation" target="_blank" rel="noopener">Book a free call</a>.</p></div>
</section>`;
  return (
    <>
      <Shell active="resources" body={body} />
      <Script src={`${BP}/theme/library.js?v=2`} strategy="afterInteractive" />
    </>
  );
}
