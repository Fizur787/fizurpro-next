import { BP } from "@/lib/theme";

const MARK = "https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg";
const css = () => `<link rel="stylesheet" href="${BP}/theme/auth.css?v=${(process.env.GITHUB_SHA || "dev").slice(0, 7)}">`;
const year = () => new Date().getFullYear();

/** Faded CRM screen behind the sign-up card (rail, header, cards), like a loading workspace. */
const backdrop = `<div class="au-bg" aria-hidden="true"><div class="au-side">${"<i></i>".repeat(8)}</div>
<div class="au-main"><div class="au-top"><img src="${MARK}" alt="" width="34" height="34"><s></s><span><i></i><i></i><i></i><b></b></span></div>
<div class="au-tabs"><b></b><s></s></div>
<div class="au-row1"><div class="au-blk au-wide"><b></b><s></s><em></em></div><div class="au-blk"><i></i><b></b><s></s><s></s></div><div class="au-blk"><i></i><b></b><s></s><s></s></div></div>
<div class="au-row2"><div class="au-blk"><i></i><b></b><span></span></div><div class="au-blk"><i></i><b></b><span></span></div></div>
</div></div>`;

/** Sign-up screen: one card over the faded CRM screen, legal footer at the bottom. */
export function signupScreen(card: string) {
  return `${css()}<div class="au au-su">${backdrop}
<main class="au-wrap">${card}</main>
<footer class="au-foot"><nav><a href="${BP}/terms/">Terms of Service</a><a href="${BP}/privacy-policy/">Privacy Policy</a><a href="${BP}/cookie-policy/">Cookie Policy</a><a href="${BP}/contact/">Contact</a></nav><p>&copy; Copyright ${year()} FizurPro. All rights reserved. House 29, Road 03, Block C, Aftabnagar, Dhaka-1212.</p></footer>
</div>`;
}

/** Log-in screen: card on the left, free-CRM offer on the right. */
export function loginScreen(card: string) {
  const ticks = ["Quick set-up with a guided start", "Sales and service in one place: leads, deals, contacts and cases", "Pipeline, tasks and a sales dashboard", "Free for small teams"];
  return `${css()}<div class="au au-li">
<main class="au-left">${card}</main>
<aside class="au-promo"><h2>Get FizurPro CRM for free.</h2>
<p class="au-pb">No credit card required, no software to install.</p>
<p>Your free CRM gives you:</p>
<ul>${ticks.map((t) => `<li>${t}</li>`).join("")}</ul>
<a class="au-start" href="${BP}/get-started/">Start for free</a>
<div class="au-shot" aria-hidden="true"><div class="au-win"><div class="au-wtop"><img src="${MARK}" alt="" width="18" height="18"><s></s></div><div class="au-wbody"><i></i><div><b></b><em></em><em></em><em></em></div></div></div>
<div class="au-task"><strong>My Tasks</strong><span>Call the new lead</span><span>Follow up on proposal</span></div><div class="au-tick">&#10003;</div></div>
</aside>
</div>`;
}
