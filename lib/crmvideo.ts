// Homepage "FizurPro CRM" section: a YouTube walkthrough (link set in wp-admin,
// Settings > Homepage CRM video, read at page load from
// /wp-json/fizurpro-headless/v1/home-video) beside how the free CRM works.
// Behaviour: public/theme/crmvideo.js, styles: public/theme/crmvideo.css
import { BP, WP } from "@/lib/theme";

const P: Record<string, string> = {
  contacts: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5.5 6.5-5.5s5.5 2 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2 .8 3.2 2.6 3.7 5.5"/>',
  accounts: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M10 21v-4h4v4"/>',
  sales: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
  service: '<path d="M4 13a8 8 0 0 1 16 0M4 13v4a2 2 0 0 0 2 2h1v-6H4zM20 13v4a2 2 0 0 1-2 2h-1v-6h3z"/>',
  marketing: '<path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1zM16 8a5 5 0 0 1 0 8M19 5a9 9 0 0 1 0 14"/>',
  automation: '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
};
const svg = (d: string) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;

const STEPS: [string, string][] = [
  ["Sign up free", "Enter your name, business and email on the Get started page. No card needed."],
  ["Set your password", "We email you a secure link. Open it and choose your password."],
  ["Log in", "Sign in at fizurpro.com/account with your email and new password."],
  ["Run your business", "Your own private workspace opens, ready for your team and customers."],
];

const MODS: [string, string, string][] = [
  ["contacts", "Contacts", "Every customer in one place"],
  ["accounts", "Accounts", "Companies and their people"],
  ["sales", "Sales", "Leads, deals and pipeline"],
  ["service", "Service", "Cases and customer support"],
  ["marketing", "Marketing", "Campaigns and lists"],
  ["automation", "Automation", "Rules that do the follow-up"],
];

export function crmVideoHtml() {
  return `<section class="fcrm" id="crm" aria-labelledby="fcrm-h">
<div class="fcrm-in">
  <div class="fcrm-head" data-fade>
    <span class="fcrm-tag"><i></i>New &middot; Free</span>
    <h2 id="fcrm-h">Meet the <em>FizurPro CRM</em></h2>
    <p>A free, Salesforce-style CRM for small businesses. Watch how it works, then open your own workspace in a minute.</p>
  </div>
  <div class="fcrm-grid">
    <div class="fcrm-media">
      <div class="fcrm-frame" id="fcrm-v" data-api="${WP}/wp-json/fizurpro-headless/v1/home-video">
        <div class="fcrm-ph" aria-hidden="true">
          <div class="fcrm-bar"><i></i><i></i><i></i><span>FizurPro CRM</span></div>
          <div class="fcrm-dash">
            <div class="fcrm-kpi"><b>Leads</b><em>128</em></div><div class="fcrm-kpi"><b>Deals</b><em>34</em></div><div class="fcrm-kpi"><b>Won</b><em>$12.4k</em></div>
            <div class="fcrm-chart">${[38, 56, 44, 70, 62, 84, 92].map((h, i) => `<i style="--h:${h}%;--d:${i * 0.12}s"></i>`).join("")}</div>
          </div>
        </div>
        <p class="fcrm-soon">Walkthrough video coming soon</p>
      </div>
      <p class="fcrm-cap" id="fcrm-cap"></p>
    </div>
    <div class="fcrm-how">
      <h3>How it works</h3>
      <ol class="fcrm-steps">${STEPS.map(([t, d], i) => `<li style="--d:${i * 0.1}s"><span>${i + 1}</span><div><b>${t}</b><p>${d}</p></div></li>`).join("")}</ol>
      <div class="fcrm-cta">
        <a class="fcrm-btn" href="${BP}/get-started/">Get started free<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg></a>
        <a class="fcrm-link" href="${BP}/account/">Log in</a>
      </div>
    </div>
  </div>
  <ul class="fcrm-mods">${MODS.map(([k, n, d]) => `<li><i>${svg(P[k])}</i><div><b>${n}</b><span>${d}</span></div></li>`).join("")}</ul>
</div>
</section>`;
}
