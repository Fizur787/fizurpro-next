// Salesforce-style "stacked product cards" section for the homepage.
// Pure HTML/CSS (radio tabs), so it needs no extra script. Styles: public/theme/stack.css
import { BP } from "@/lib/theme";

type Item = {
  key: string; name: string; bar: string; title: string; text: string; cta: string; href: string;
  icon: string; mock: { head: string; who: string; sub: string; rows: [string, string][]; meter: string; next: string; acts: [string, string][]; btn: string };
};

const I: Record<string, string> = {
  web: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18"/>',
  data: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/>',
  infra: '<rect x="4" y="3" width="16" height="7" rx="1.5"/><rect x="4" y="14" width="16" height="7" rx="1.5"/><path d="M8 6.5h.01M8 17.5h.01"/>',
  pm: '<path d="M4 5h9M7 10h10M10 15h10M4 20h6"/><path d="M4 3v18"/>',
  ai: '<path d="M12 2l2.2 6.3L20.5 10l-6.3 2.2L12 18.5l-2.2-6.3L3.5 10l6.3-1.7z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/>',
};
const svg = (k: string) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${I[k]}</svg>`;

const ITEMS: Item[] = [
  { key: "web", name: "Websites &amp; SEO", bar: "Websites that turn visitors into booked calls",
    title: "Websites built to <em>win clients</em>, not just look good",
    text: "Fast, search-ready websites with booking, forms and tracking wired in from day one, so every visit has a clear next step.",
    cta: "Explore Websites &amp; SEO", href: "/services/website-development-seo/", icon: "web",
    mock: { head: "Site health", who: "fizurpro.com", sub: "Weekly check", rows: [["Page speed", "Fast"], ["Indexed pages", "All key pages"]], meter: "SEO checks passed",
      next: "Next step", acts: [["Add booking form", "Contact page"], ["Fix meta descriptions", "Blog posts"]], btn: "Publish" } },
  { key: "data", name: "Python &amp; Excel", bar: "Turn messy spreadsheets into clean reports",
    title: "From scattered sheets to <em>one clear report</em>",
    text: "Python scripts and Advanced Excel that clean, merge and summarise your data, then deliver the report on schedule.",
    cta: "Explore Data Solutions", href: "/services/python-excel-data-solutions/", icon: "data",
    mock: { head: "Data pipeline", who: "Sales export", sub: "3 sources merged", rows: [["Duplicates removed", "Yes"], ["Report format", "Excel + PDF"]], meter: "Rows validated",
      next: "Scheduled", acts: [["Monthly summary", "1st of every month"], ["Email to manager", "After each run"]], btn: "Run now" } },
  { key: "infra", name: "IT Infrastructure", bar: "Servers and systems that stay up",
    title: "Infrastructure your team <em>can rely on</em>",
    text: "Windows Server, data center and systems integration work, planned and deployed by an engineer with 9+ years on utility-scale projects.",
    cta: "Explore IT Infrastructure", href: "/services/it-infrastructure-systems-integration/", icon: "infra",
    mock: { head: "Systems", who: "Head office", sub: "Windows Server 2022", rows: [["Backups", "Daily"], ["Access", "Role based"]], meter: "Uptime checks",
      next: "Planned work", acts: [["Patch window", "Sunday night"], ["DR test", "This quarter"]], btn: "Approve" } },
  { key: "pm", name: "Project Controls", bar: "Plan, track and deliver on schedule",
    title: "Projects that <em>finish on time</em>, with no surprises",
    text: "Primavera P6, MS Project and Monday.com schedules with clear baselines, progress tracking and reports your stakeholders understand.",
    cta: "Explore Project Management", href: "/services/project-management-project-controls/", icon: "pm",
    mock: { head: "Schedule", who: "Rollout plan", sub: "P6 baseline set", rows: [["Critical path", "Tracked"], ["Next milestone", "Site handover"]], meter: "Progress vs plan",
      next: "This week", acts: [["Update progress", "Field teams"], ["Send status report", "Client"]], btn: "Send report" } },
  { key: "ai", name: "AI Automation", bar: "AI workflows that work while you sleep",
    title: "Give every lead an <em>instant, smart reply</em>",
    text: "n8n, Python and OpenAI workflows that capture leads, update your CRM, reply on WhatsApp and email, and hand you only what needs a human.",
    cta: "Explore AI Automation", href: "/services/ai-workflow-automation/", icon: "ai",
    mock: { head: "FizurPro CRM", who: "New lead", sub: "From website form", rows: [["Lead score", "High intent"], ["Source", "Google search"]], meter: "Workflow steps done",
      next: "Next best action", acts: [["Send AI reply", "Within 1 minute"], ["Book discovery call", "Calendar link"]], btn: "Send reply" } },
];

export function stackHtml() {
  const n = ITEMS.length;
  const css = ITEMS.map((_, i) => {
    const k = i + 1;
    return `#fs${k}:checked~.fs-wrap .fs-p${k}{display:grid}#fs${k}:checked~.fs-wrap [for=fs${k}]{--on:1}#fs${k}:checked~.fs-wrap .fs-rail [for=fs${k}]{background:#fff;color:#4338ca;box-shadow:0 6px 18px rgba(30,27,75,.35)}#fs${k}:checked~.fs-wrap .fs-tab[for=fs${k}]{background:linear-gradient(90deg,#312e81,#4f46e5);border-color:rgba(34,211,238,.7)}#fs${k}:focus-visible~.fs-wrap [for=fs${k}]{outline:2px solid #22d3ee;outline-offset:2px}`;
  }).join("");
  const radios = ITEMS.map((_, i) => `<input type="radio" name="fs" id="fs${i + 1}" class="fs-r"${i === n - 1 ? " checked" : ""} aria-label="${ITEMS[i].name}">`).join("");
  const rail = ITEMS.map((it, i) => `<label for="fs${i + 1}" title="${it.name}">${svg(it.icon)}</label>`).join("");
  const tabs = ITEMS.map((it, i) => `<label class="fs-tab" for="fs${i + 1}" style="--i:${i}"><span class="fs-bar">${it.bar}</span><span class="fs-name">${it.name}<i>${svg(it.icon)}</i></span></label>`).join("");
  const panels = ITEMS.map((it, i) => {
    const m = it.mock;
    return `<article class="fs-panel fs-p${i + 1}">
  <div class="fs-copy">
    <h3>${it.title}</h3>
    <p>${it.text}</p>
    <a class="fs-cta" href="${BP}${it.href}">${it.cta}<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg></a>
  </div>
  <div class="fs-side">
    <div class="fs-brand"><div><b>${it.name}</b><span>Built and run by FizurPro</span></div><i>${svg(it.icon)}</i></div>
    <div class="fs-mock" aria-hidden="true">
      <div class="fs-card">
        <div class="fs-ch">${svg(it.icon)}<span>${m.head}</span></div>
        <div class="fs-who"><span class="fs-av">${svg(it.icon)}</span><div><small>Demo</small><b>${m.who}</b><em>${m.sub}</em></div></div>
        ${m.rows.map(([a, b]) => `<div class="fs-row"><span>${a}</span><b>${b}</b></div>`).join("")}
        <div class="fs-meter"><span>${m.meter}</span><i></i></div>
      </div>
      <div class="fs-card fs-next">
        <div class="fs-ch">${svg("ai")}<span>${m.next}</span></div>
        ${m.acts.map(([a, b]) => `<div class="fs-act"><b>${a}</b><small>${b}</small></div>`).join("")}
        <span class="fs-btn">${m.btn} &rsaquo;</span>
      </div>
    </div>
  </div>
</article>`;
  }).join("");
  return `<section class="fstack" id="platform" aria-labelledby="fs-h">
<style>${css}</style>
<h2 id="fs-h" class="fs-h">One partner for <em>every layer</em> of your business</h2>
${radios}
<div class="fs-wrap">
  <div class="fs-rail" aria-hidden="true">${rail}</div>
  <div class="fs-deck">
    <div class="fs-tabs">${tabs}</div>
    <div class="fs-panels">${panels}</div>
  </div>
</div>
</section>`;
}
