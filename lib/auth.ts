import { BP } from "@/lib/theme";

/** Blurred CRM screen behind the sign-up and log-in cards (Salesforce-style). */
const backdrop = `<div class="au-bg" aria-hidden="true"><div class="au-app">
<div class="au-side">${"<i></i>".repeat(7)}</div>
<div class="au-main"><div class="au-top"><b></b><s></s><span></span></div>
<div class="au-kpis">${'<div class="au-kpi"><s></s><b></b><em></em></div>'.repeat(4)}</div>
<div class="au-pipe">${["New", "Contacted", "Proposal", "Won"].map((c) => `<div class="au-col"><s>${c}</s>${'<div class="au-deal"><b></b><em></em></div>'.repeat(3)}</div>`).join("")}</div>
</div></div></div>`;

/** Full auth screen: logo bar, centred card, legal links. */
export function authScreen(card: string, topRight: string) {
  return `<link rel="stylesheet" href="${BP}/theme/auth.css?v=${(process.env.GITHUB_SHA || "dev").slice(0, 7)}">
<div class="au">${backdrop}
<header class="au-bar"><a class="au-logo" href="${BP}/"><img src="https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg" alt="" width="28" height="28">FizurPro&trade;</a><span>${topRight}</span></header>
<main class="au-wrap">${card}</main>
<footer class="au-foot"><a href="${BP}/terms/">Terms</a><a href="${BP}/privacy-policy/">Privacy Policy</a><a href="${BP}/cookie-policy/">Cookie Policy</a><a href="${BP}/contact/">Contact</a><span>&copy; ${new Date().getFullYear()} FizurPro</span></footer>
</div>`;
}
