import type { Metadata } from "next";
import Script from "next/script";
import Shell from "./Shell";
import { BP, html, pageLd, pageMeta } from "@/lib/theme";
import { contactForm } from "@/lib/contactForm";
import { getPosts } from "@/lib/wp";
import { articleCard } from "@/lib/cards";
import { stackHtml } from "@/lib/stack";
import { processHtml } from "@/lib/process";
import { crmVideoHtml } from "@/lib/crmvideo";
import { posHtml } from "@/lib/pos";

export const metadata: Metadata = pageMeta("home");

export default async function Home() {
  const posts = (await getPosts()).slice(0, 3);
  const body = html("home").replace(
    /(<div class="in-grid2" id="posts-x">)[\s\S]*?(<\/div>\s*<\/div>\s*<\/section>)/,
    (_m, _a, b) => `<div class="ac-grid inview" id="posts-x" data-ssr="1">${posts.map(articleCard).join("")}${b}`,
  );
  // AI services and the before/after table come first, then the wider service cards and the CRM tour
  const withStack = body.replace('<section class="benefits wrap" id="why">', `${stackHtml()}\n${crmVideoHtml()}\n${posHtml()}\n<section class="benefits wrap" id="why">`);
  // Swap the old Structured Delivery heading and pillars for the animated heading + player
  const PILLARS = '<div class="pillars"><div class="p-desk" id="pdesk"></div><div class="p-mob" id="pmob"></div></div>';
  const ha = withStack.indexOf('<div class="p-head" data-fade>');
  const pa = withStack.indexOf(PILLARS);
  const withProcess = ha > -1 && pa > ha
    ? withStack.slice(0, ha) + processHtml() + withStack.slice(pa + PILLARS.length)
    : withStack.replace(PILLARS, processHtml());
  return (
    <>
      <Shell active="" body={contactForm(withProcess)} ld={pageLd("home")} />
      <Script src={`${BP}/theme/form-bridge.js`} strategy="afterInteractive" />
    </>
  );
}
