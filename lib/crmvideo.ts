// Homepage "FizurPro CRM" section: a guided tour with a tab for each part of
// the CRM. The first tab is the YouTube walkthrough (link set in wp-admin,
// Settings > Homepage CRM video, read at page load from
// /wp-json/fizurpro-headless/v1/home-video); the others show a full app-style
// screen of that module with a live activity feed. Below it: how it works.
// Behaviour: public/theme/crmvideo.js, styles: public/theme/crmvideo.css
import { BP, WP } from "@/lib/theme";

const P: Record<string, string> = {
  video: '<path d="M8 5v14l11-7z"/>',
  home: '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
  contacts: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5.5 6.5-5.5s5.5 2 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2 .8 3.2 2.6 3.7 5.5"/>',
  accounts: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M10 21v-4h4v4"/>',
  sales: '<path d="M3 17l6-6 4 4 8-8M15 7h6v6"/>',
  service: '<path d="M4 13a8 8 0 0 1 16 0M4 13v4a2 2 0 0 0 2 2h1v-6H4zM20 13v4a2 2 0 0 1-2 2h-1v-6h3z"/>',
  marketing: '<path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1zM16 8a5 5 0 0 1 0 8M19 5a9 9 0 0 1 0 14"/>',
  automation: '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
  bell: '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  check: '<path d="M5 12l5 5 9-10"/>',
};
const svg = (d: string) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
const ico = (k: string) => (k === "video" ? `<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">${P.video}</svg>` : svg(P[k]));
const av = (t: string, n: number) => `<i class="fx-av a${n}">${t}</i>`;
const pill = (t: string, c: string) => `<em class="fx-pill ${c}">${t}</em>`;

const STEPS: [string, string][] = [
  ["Sign up free", "Enter your name, business and email on the Get started page. No card needed."],
  ["Set your password", "We email you a secure link. Open it and choose your password."],
  ["Log in", "Sign in at fizurpro.com/account with your email and new password."],
  ["Run your business", "Your own private workspace opens, ready for your team and customers."],
];

// Main screen of each module (invented sample data)
const SCREEN: Record<string, string> = {
  contacts: `<div class="fx-h"><div><small>Contacts</small><b>All contacts <span>248</span></b></div><button tabindex="-1">${svg(P.plus)}New contact</button></div>
<table class="fx-tbl"><thead><tr><th>Name</th><th>Company</th><th>Stage</th><th>Owner</th></tr></thead><tbody>
<tr class="sel"><td>${av("SA", 1)}Sara Ahmed</td><td>Bloom Cafe</td><td>${pill("Hot lead", "warm")}</td><td>Rina</td></tr>
<tr><td>${av("JR", 2)}James Roy</td><td>Nova Gym</td><td>${pill("Customer", "ok")}</td><td>Tanvir</td></tr>
<tr><td>${av("NK", 3)}Nadia Karim</td><td>Petal Studio</td><td>${pill("New", "info")}</td><td>Rina</td></tr>
<tr><td>${av("TO", 4)}Tom Okafor</td><td>Urban Tiles</td><td>${pill("Customer", "ok")}</td><td>Asif</td></tr>
<tr><td>${av("ML", 5)}Maya Lee</td><td>Lumen Dental</td><td>${pill("Follow up", "warm")}</td><td>Tanvir</td></tr></tbody></table>`,
  accounts: `<div class="fx-rec"><i class="fx-logo">NG</i><div><small>Account</small><b>Nova Gym Ltd.</b><span>Fitness &middot; 3 locations &middot; Dhaka</span></div>${pill("Active", "ok")}</div>
<div class="fx-kpis"><div><small>Lifetime value</small><b>$8,240</b><i class="up">+18%</i></div><div><small>Open deals</small><b>2</b><i>$4,100</i></div><div><small>Open cases</small><b>1</b><i>Low</i></div></div>
<div class="fx-two"><div class="fx-card"><h6>People</h6><p>${av("JR", 2)}<b>James Roy</b><span>Owner</span></p><p>${av("LM", 6)}<b>Lina Moss</b><span>Finance</span></p></div><div class="fx-card"><h6>Open deals</h6><p><b>Annual plan renewal</b><span>$2,750 &middot; Proposal</span></p><p><b>New branch setup</b><span>$1,350 &middot; Qualified</span></p></div></div>`,
  sales: `<div class="fx-kpis"><div><small>Pipeline</small><b>$48.6k</b><i class="up">+12%</i></div><div><small>Won this month</small><b>12</b><i class="up">+4</i></div><div><small>Meetings today</small><b>5</b><i>Next 2:30 PM</i></div></div>
<div class="fx-board">${[["New", "info", [["Bloom Cafe", "$1,200", 1], ["Petal Studio", "$900", 3]]], ["Proposal", "warm", [["Urban Tiles", "$3,400", 4], ["Lumen Dental", "$2,100", 5]]], ["Won", "ok", [["Nova Gym", "$2,750", 2]]]].map(([s, c, cs]) => `<div><h6>${pill(s as string, c as string)}</h6>${(cs as [string, string, number][]).map(([n, v, a]) => `<p><b>${n}</b><span>${v}</span>${av(n.split(" ").map((w) => w[0]).join(""), a)}</p>`).join("")}</div>`).join("")}</div>`,
  service: `<div class="fx-rec"><i class="fx-logo s">#41</i><div><small>Case</small><b>Change booking time</b><span>Sara Ahmed &middot; Bloom Cafe</span></div>${pill("Open", "info")}</div>
<div class="fx-sum"><b>${svg(P.check)}Case summary</b>The customer wants to move Friday's visit to 3 PM. The slot is free.</div>
<div class="fx-chat"><p class="them">Hi, can we move Friday to 3 PM instead?</p><p class="me">Of course! You're now booked for Friday at 3 PM.</p><p class="them">Perfect, thank you!</p></div>`,
  marketing: `<div class="fx-h"><div><small>Campaign</small><b>Winter offer</b></div>${pill("Sent", "ok")}</div>
<div class="fx-kpis"><div><small>Sent</small><b>1,240</b><i>contacts</i></div><div><small>Opened</small><b>48%</b><i class="up">+9%</i></div><div><small>New leads</small><b>37</b><i class="up">this week</i></div></div>
<div class="fx-card"><h6>Opens per day</h6><div class="fx-bars">${[30, 52, 46, 68, 74, 61, 88].map((h, i) => `<i style="--h:${h}%;--d:${i * 0.1}s"></i>`).join("")}</div></div>`,
  automation: `<div class="fx-h"><div><small>Automation</small><b>New lead welcome</b></div>${pill("On", "ok")}</div>
<ol class="fx-flow">${[["automation", "When", "A new lead fills your website form"], ["marketing", "Then", "Send the welcome email"], ["contacts", "Then", "Assign the lead to Rina"], ["bell", "After 2 days", "Remind Rina to follow up"]].map(([k, a, b], i) => `<li style="--d:${i * 0.2}s"><i>${svg(P[k])}</i><div><small>${a}</small><b>${b}</b></div></li>`).join("")}</ol>`,
};

// Live activity feed beside each screen
const FEED: Record<string, [number, string, string][]> = {
  contacts: [[1, "Sara Ahmed", "filled your website form"], [3, "Rina", "called Nadia Karim"], [5, "Maya Lee", "opened your email"]],
  accounts: [[2, "James Roy", "renewed the annual plan"], [6, "Lina Moss", "paid invoice #208"], [4, "Tanvir", "added a note"]],
  sales: [[4, "Urban Tiles", "moved to Proposal"], [2, "Nova Gym", "deal won: $2,750"], [1, "Rina", "booked a meeting for 2:30 PM"]],
  service: [[1, "Sara Ahmed", "opened case #41"], [3, "Asif", "replied in 4 minutes"], [4, "Case #39", "solved and closed"]],
  marketing: [[5, "Winter offer", "sent to 1,240 contacts"], [3, "Nadia Karim", "clicked the offer"], [1, "37 people", "became new leads"]],
  automation: [[1, "New lead", "welcome email sent"], [2, "Rina", "got a new lead"], [4, "Reminder", "set for Monday"]],
};

// [key, tab label, colour pair, headline, three points]
const MODS: [string, string, string, string, string[]][] = [
  ["contacts", "Contacts", "c1", "Every customer, one clear record", ["Calls, emails and notes in one timeline", "Tags and filters to find anyone fast", "Import your list in a few clicks"]],
  ["accounts", "Accounts", "c2", "See each company at a glance", ["People, deals and cases under one company", "Know who decides and who pays", "Spot accounts that need attention"]],
  ["sales", "Sales", "c3", "Move every deal forward", ["See your whole pipeline on one board", "Know what will close this month", "Never lose a lead in a busy inbox"]],
  ["service", "Service", "c4", "Answer customers faster", ["Every request becomes a tracked case", "See what is open, waiting or solved", "Reply with the full history in view"]],
  ["marketing", "Marketing", "c5", "Reach the right people", ["Build lists from your own customers", "Send campaigns and see who opens", "Turn replies into new leads"]],
  ["automation", "Automation", "c6", "Let the follow-up run itself", ["Simple when-this-then-that rules", "Welcome, assign and remind on time", "No code and no extra tools"]],
];

const NAV = ["home", "contacts", "accounts", "sales", "service", "marketing", "automation"];

function app(k: string, n: string) {
  return `<div class="fx-app" aria-hidden="true">
  <div class="fx-top"><span class="fx-dots"><i></i><i></i><i></i></span><span class="fx-search">${svg(P.search)}Search FizurPro CRM</span><span class="fx-tools">${svg(P.plus)}${svg(P.bell)}${av("FP", 0)}</span></div>
  <div class="fx-shell">
    <nav class="fx-side"><b class="fx-brand">FP</b>${NAV.map((x) => `<span${x === k ? ' class="on"' : ""}>${svg(P[x])}<small>${x === "home" ? "Home" : x[0].toUpperCase() + x.slice(1)}</small></span>`).join("")}</nav>
    <div class="fx-main">${SCREEN[k]}</div>
    <aside class="fx-feed"><h6><i></i>Live activity</h6>${FEED[k].map(([a, who, what], i) => `<p style="--d:${0.3 + i * 0.35}s">${av(who.split(" ").map((w) => w[0]).join("").slice(0, 2), a)}<span><b>${who}</b> ${what}<small>${["just now", "2 min ago", "10 min ago"][i]}</small></span></p>`).join("")}<div class="fx-ask">Write a note for ${n}&hellip;</div></aside>
  </div>
</div>`;
}

export function crmVideoHtml() {
  const tabs: [string, string, string][] = [["video", "Watch the tour", "c0"], ...MODS.map(([k, n, c]) => [k, n, c] as [string, string, string])];
  return `<section class="fcrm" id="crm" aria-labelledby="fcrm-h">
<div class="fcrm-in">
  <div class="fcrm-head" data-fade>
    <span class="fcrm-tag"><i></i>New &middot; Free CRM</span>
    <h2 id="fcrm-h">Your whole business, <em>connected in one CRM</em></h2>
    <p>Sales, service and marketing share the same customer record, so every team sees the full picture. Pick a part below to see it in action.</p>
  </div>
  <div class="fcrm-stage" data-fade>
    <span class="fcrm-orb o1" aria-hidden="true"></span><span class="fcrm-orb o2" aria-hidden="true"></span>
    <div class="fcrm-nav">
      <div class="fcrm-tabs" role="tablist" aria-label="FizurPro CRM tour">${tabs.map(([k, n, c], i) => `<button type="button" role="tab" id="fcrm-t-${k}" aria-controls="fcrm-p-${k}" aria-selected="${i === 0}" tabindex="${i === 0 ? 0 : -1}" class="${c}${i === 0 ? " is-on" : ""}"><i>${ico(k)}</i>${n}<s></s></button>`).join("")}</div>
      <div class="fcrm-ctl">
        <button type="button" class="fcrm-r" data-go="-1" aria-label="Previous part">${svg('<path d="M15 6l-6 6 6 6"/>')}</button>
        <button type="button" class="fcrm-r" data-go="1" aria-label="Next part">${svg('<path d="M9 6l6 6-6 6"/>')}</button>
        <button type="button" class="fcrm-r fcrm-pause" aria-label="Pause the tour" aria-pressed="false">${svg('<path d="M9 5v14M15 5v14"/>')}${svg('<path d="M8 5v14l11-7z"/>')}</button>
        <a class="fcrm-btn sm" href="${BP}/get-started/">Get started free</a>
      </div>
    </div>
    <div class="fcrm-panes">
      <div class="fcrm-pane c0 is-on" role="tabpanel" id="fcrm-p-video" aria-labelledby="fcrm-t-video">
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
${MODS.map(([k, n, c, h, pts]) => `      <div class="fcrm-pane ${c}" role="tabpanel" id="fcrm-p-${k}" aria-labelledby="fcrm-t-${k}" hidden>
        ${app(k, n)}
        <span class="fcrm-float f1" aria-hidden="true">${svg(P[k])}</span><span class="fcrm-float f2" aria-hidden="true">${svg(P.check)}</span>
        <button type="button" class="fcrm-det" aria-expanded="false" aria-controls="fcrm-d-${k}">Details</button>
        <div class="fcrm-copy" id="fcrm-d-${k}" hidden><i>${svg(P[k])}</i><span>${n}</span><h3>${h}</h3><ul>${pts.map((p) => `<li>${p}</li>`).join("")}</ul><a class="fcrm-btn sm" href="${BP}/get-started/">Try ${n} free</a></div>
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
