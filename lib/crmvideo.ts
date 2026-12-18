// Homepage "FizurPro CRM" section: a guided tour with a tab for each part of
// the CRM. The first tab is the YouTube walkthrough (link set in wp-admin,
// Settings > Homepage CRM video, read at page load from
// /wp-json/fizurpro-headless/v1/home-video); the others show a small live-style
// preview of each module. Below it: how the free CRM works.
// Behaviour: public/theme/crmvideo.js, styles: public/theme/crmvideo.css
import { BP, WP } from "@/lib/theme";

const P: Record<string, string> = {
  video: '<path d="M8 5v14l11-7z"/>',
  contacts: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5.5 6.5-5.5s5.5 2 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2 .8 3.2 2.6 3.7 5.5"/>',
  accounts: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M10 21v-4h4v4"/>',
  sales: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
  service: '<path d="M4 13a8 8 0 0 1 16 0M4 13v4a2 2 0 0 0 2 2h1v-6H4zM20 13v4a2 2 0 0 1-2 2h-1v-6h3z"/>',
  marketing: '<path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1zM16 8a5 5 0 0 1 0 8M19 5a9 9 0 0 1 0 14"/>',
  automation: '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
};
const svg = (d: string) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
const ico = (k: string) => (k === "video" ? `<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">${P.video}</svg>` : svg(P[k]));

const STEPS: [string, string][] = [
  ["Sign up free", "Enter your name, business and email on the Get started page. No card needed."],
  ["Set your password", "We email you a secure link. Open it and choose your password."],
  ["Log in", "Sign in at fizurpro.com/account with your email and new password."],
  ["Run your business", "Your own private workspace opens, ready for your team and customers."],
];

const row = (a: string, b: string, c: string, t: string) => `<li><i>${a}</i><div><b>${b}</b><span>${c}</span></div><em class="${t}">${t}</em></li>`;

// [key, tab label, headline, three points, preview]
const MODS: [string, string, string, string[], string][] = [
  ["contacts", "Contacts", "Every customer, one clear record",
    ["Calls, emails and notes in one timeline", "Tags and filters to find anyone fast", "Import your list in a few clicks"],
    `<div class="fm-search">Search contacts</div><ul class="fm-list">${row("SA", "Sara Ahmed", "Owner, Bloom Cafe", "lead")}${row("JR", "James Roy", "Manager, Nova Gym", "client")}${row("NK", "Nadia Karim", "Founder, Petal Studio", "lead")}${row("TO", "Tom Okafor", "Buyer, Urban Tiles", "client")}</ul>`],
  ["accounts", "Accounts", "See each company at a glance",
    ["People, deals and cases under one company", "Know who decides and who pays", "Spot accounts that need attention"],
    `<div class="fm-acc"><div class="fm-acc-h"><i>NG</i><div><b>Nova Gym Ltd.</b><span>Fitness &middot; 3 locations</span></div><em class="client">Active</em></div><div class="fm-stats"><div><span>Contacts</span><b>6</b></div><div><span>Open deals</span><b>2</b></div><div><span>Lifetime</span><b>$8.2k</b></div></div><ul class="fm-list">${row("JR", "James Roy", "Main contact", "client")}${row("LM", "Lina Moss", "Finance", "client")}</ul></div>`],
  ["sales", "Sales", "Move every deal forward",
    ["Drag deals across your pipeline stages", "Forecast what will close this month", "Never lose a lead in a busy inbox"],
    `<div class="fm-board">${[["New", [["Bloom Cafe", "$1,200"], ["Petal Studio", "$900"]]], ["Proposal", [["Urban Tiles", "$3,400"]]], ["Won", [["Nova Gym", "$2,750"]]]].map(([s, cs]) => `<div><h5>${s}</h5>${(cs as string[][]).map(([n, v]) => `<p><b>${n}</b><span>${v}</span></p>`).join("")}</div>`).join("")}</div>`],
  ["service", "Service", "Answer customers faster",
    ["Every request becomes a tracked case", "See what is open, waiting or solved", "Reply with the full history in view"],
    `<ul class="fm-list">${row("#41", "Booking time change", "Sara Ahmed &middot; 5 min ago", "open")}${row("#40", "Invoice copy", "Tom Okafor &middot; 1 h ago", "waiting")}${row("#39", "Login help", "Nadia Karim &middot; today", "solved")}</ul><div class="fm-chat"><p>Hi, can we move Friday to 3 PM?</p><p class="me">Done! You're booked for Friday at 3 PM.</p></div>`],
  ["marketing", "Marketing", "Reach the right people",
    ["Build lists from your own customers", "Send campaigns and see who opens", "Turn replies into new leads"],
    `<div class="fm-camp"><div class="fm-acc-h"><i>${svg(P.marketing)}</i><div><b>Winter offer</b><span>Sent to 1,240 contacts</span></div><em class="client">Sent</em></div><div class="fm-stats"><div><span>Opened</span><b>48%</b></div><div><span>Clicked</span><b>12%</b></div><div><span>New leads</span><b>37</b></div></div><div class="fm-bars">${[30, 52, 46, 68, 74, 61, 88].map((h, i) => `<i style="--h:${h}%;--d:${i * 0.1}s"></i>`).join("")}</div></div>`],
  ["automation", "Automation", "Let the follow-up run itself",
    ["Simple if-this-then-that rules", "Welcome, assign and remind on time", "No code and no extra tools"],
    `<ol class="fm-flow">${[["When", "A new lead signs up"], ["Then", "Send a welcome email"], ["Then", "Assign it to your sales rep"], ["After 2 days", "Remind them to follow up"]].map(([a, b], i) => `<li style="--d:${i * 0.15}s"><span>${a}</span><b>${b}</b></li>`).join("")}</ol>`],
];

export function crmVideoHtml() {
  const tabs = [["video", "Watch the tour"], ...MODS.map(([k, n]) => [k, n])];
  return `<section class="fcrm" id="crm" aria-labelledby="fcrm-h">
<div class="fcrm-in">
  <div class="fcrm-head" data-fade>
    <span class="fcrm-tag"><i></i>New &middot; Free CRM</span>
    <h2 id="fcrm-h">Your whole business, <em>connected in one CRM</em></h2>
    <p>Sales, service and marketing share the same customer record, so every team sees the full picture. Pick a part below to see it in action.</p>
  </div>
  <div class="fcrm-stage" data-fade>
    <div class="fcrm-nav">
      <div class="fcrm-tabs" role="tablist" aria-label="FizurPro CRM tour">${tabs.map(([k, n], i) => `<button type="button" role="tab" id="fcrm-t-${k}" aria-controls="fcrm-p-${k}" aria-selected="${i === 0}" tabindex="${i === 0 ? 0 : -1}"${i === 0 ? ' class="is-on"' : ""}><i>${ico(k)}</i>${n}<s></s></button>`).join("")}</div>
      <div class="fcrm-ctl">
        <button type="button" class="fcrm-r" data-go="-1" aria-label="Previous part">${svg('<path d="M15 6l-6 6 6 6"/>')}</button>
        <button type="button" class="fcrm-r" data-go="1" aria-label="Next part">${svg('<path d="M9 6l6 6-6 6"/>')}</button>
        <button type="button" class="fcrm-r fcrm-pause" aria-label="Pause the tour" aria-pressed="false">${svg('<path d="M9 5v14M15 5v14"/>')}${svg('<path d="M8 5v14l11-7z"/>')}</button>
        <a class="fcrm-btn sm" href="${BP}/get-started/">Get started free</a>
      </div>
    </div>
    <div class="fcrm-panes">
      <div class="fcrm-pane is-on" role="tabpanel" id="fcrm-p-video" aria-labelledby="fcrm-t-video">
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
${MODS.map(([k, n, h, pts, mock]) => `      <div class="fcrm-pane" role="tabpanel" id="fcrm-p-${k}" aria-labelledby="fcrm-t-${k}" hidden>
        <div class="fcrm-copy"><i>${svg(P[k])}</i><span>${n}</span><h3>${h}</h3><ul>${pts.map((p) => `<li>${p}</li>`).join("")}</ul><a class="fcrm-link" href="${BP}/get-started/">Try ${n} free</a></div>
        <div class="fcrm-mock" aria-hidden="true"><div class="fcrm-bar"><i></i><i></i><i></i><span>FizurPro CRM &middot; ${n}</span></div><div class="fm-body">${mock}</div></div>
      </div>`).join("\n")}
    </div>
  </div>
  <div class="fcrm-how" data-fade>
    <h3>How it works</h3>
    <ol class="fcrm-steps">${STEPS.map(([t, d], i) => `<li><span>${i + 1}</span><b>${t}</b><p>${d}</p></li>`).join("")}</ol>
    <div class="fcrm-cta">
      <a class="fcrm-btn" href="${BP}/get-started/">Get started free<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg></a>
      <a class="fcrm-link" href="${BP}/account/">Log in</a>
    </div>
  </div>
</div>
</section>`;
}
