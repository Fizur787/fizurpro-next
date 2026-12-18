// Structured Delivery: animated heading + Salesforce-style stacked strips over an
// auto-playing demo card, with a left icon rail. Behaviour: public/theme/process.js,
// styles: public/theme/process.css
const I: Record<string, string> = {
  disc: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
  des: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><path d="M10 6.5h4a3 3 0 0 1 3 3V14"/>',
  build: '<path d="m8 9-4 3 4 3M16 9l4 3-4 3M13.5 6l-3 12"/>',
  launch: '<path d="M5 15c-1.5 1.5-2 5-2 5s3.5-.5 5-2M14 4c3-1 6-1 6-1s0 3-1 6l-7 7-5-5z"/><circle cx="15" cy="9" r="1.5"/>',
  mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
  sheet: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M4 9h16M4 15h16M10 3v18"/>',
  chat: '<path d="M4 5h16v11H9l-5 4z"/>',
  cal: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
  bolt: '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
  user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
  chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
};
const svg = (k: string) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${I[k]}</svg>`;
const ok = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4 10-10"/></svg>';

type Step = { k: string; l: string; t: string; p: string; chips: string[]; win: string; body: string };

const STEPS: Step[] = [
  { k: "disc", l: "Discover", t: "We find where your time and leads are leaking",
    p: "A short audit of your goals, current tools and bottlenecks, so we only automate what pays back.",
    chips: ["goals", "current tools", "bottlenecks", "ROI"], win: "Discovery call",
    body: `<div class="dm-chat">
      <div class="dm-msg you" style="--d:.2s"><b>You</b>Leads that come in after 6 PM wait until morning.</div>
      <div class="dm-typing" style="--d:1s"><i></i><i></i><i></i></div>
      <div class="dm-msg ai" style="--d:2s"><b>FizurPro audit</b>Found 3 bottlenecks:
        <ul><li style="--d:2.5s">${ok}Manual CRM entry</li><li style="--d:2.9s">${ok}Slow first reply</li><li style="--d:3.3s">${ok}Reports built by hand</li></ul></div>
      <div class="dm-meter" style="--d:3.8s"><span>Time back each week</span><em>Demo estimate</em><div><i></i></div></div>
    </div>` },
  { k: "des", l: "Design", t: "We map the workflow before we build it",
    p: "A clear map of how data flows between your tools, with approvals where a human should decide.",
    chips: ["workflow map", "data flow", "integrations", "approvals"], win: "Workflow map",
    body: `<div class="dm-map">
      <svg class="dm-wires" viewBox="0 0 400 220" preserveAspectRatio="none" aria-hidden="true">
        <path style="--d:.6s" d="M78 52 C140 52 140 52 200 52"/><path style="--d:1.3s" d="M268 52 C330 52 330 110 322 150"/>
        <path style="--d:2s" d="M290 172 C265 172 250 172 234 172"/><path style="--d:2.7s" d="M144 172 C120 172 100 172 86 172"/></svg>
      <div class="dm-node" style="--d:.2s;left:3%;top:12%">${svg("mail")}Website form</div>
      <div class="dm-node" style="--d:.9s;left:50%;top:12%">${svg("user")}CRM</div>
      <div class="dm-node ai" style="--d:1.6s;left:70%;top:66%">${svg("bolt")}AI reply</div>
      <div class="dm-node ok" style="--d:2.3s;left:36%;top:66%">${svg("chat")}Team alert</div>
      <div class="dm-node gate" style="--d:3s;left:1%;top:66%">${svg("user")}Approve</div>
    </div>` },
  { k: "build", l: "Build", t: "We build, test and check every step",
    p: "n8n workflows and AI agents built in your tools, tested end to end before anything goes live.",
    chips: ["n8n workflows", "AI agents", "testing", "QA"], win: "Build log",
    body: `<div class="dm-log">
      <div style="--d:.2s">${ok}<span>Trigger: new website form</span><em>0.2s</em></div>
      <div style="--d:.8s">${ok}<span>AI agent: score and qualify lead</span><em>1.1s</em></div>
      <div style="--d:1.4s">${ok}<span>CRM: create contact and deal</span><em>0.4s</em></div>
      <div style="--d:2s">${ok}<span>Email: send personal reply</span><em>0.6s</em></div>
      <div class="dm-bar" style="--d:2.4s"><span>Test runs</span><div><i></i></div><b>All passed</b></div>
      <div class="dm-badge" style="--d:3.6s">${ok}QA passed</div>
    </div>` },
  { k: "launch", l: "Launch", t: "We hand it over and keep it running",
    p: "Go-live with docs and training for your team, plus support while the new workflows settle in.",
    chips: ["handover", "docs", "training", "support"], win: "Go-live",
    body: `<div class="dm-live">
      <div class="dm-kpis"><div style="--d:.2s"><span>Workflows live</span><b>Running</b></div><div style="--d:.5s"><span>Handover docs</span><b>Shared</b></div><div style="--d:.8s"><span>Team training</span><b>Done</b></div></div>
      <div class="dm-chart" style="--d:1s"><span>Leads answered (demo)</span>
        <svg viewBox="0 0 300 90" preserveAspectRatio="none" aria-hidden="true"><path class="ar" d="M0 80 L40 72 L80 74 L120 58 L160 52 L200 36 L240 30 L300 12 L300 90 L0 90Z"/><path class="ln" d="M0 80 L40 72 L80 74 L120 58 L160 52 L200 36 L240 30 L300 12"/></svg></div>
      <div class="dm-toast" style="--d:3s">${svg("launch")}Go-live complete</div>
    </div>` },
];

const btn = (cls: string, label: string, path: string, extra = "") =>
  `<button class="${cls}" aria-label="${label}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${path}</svg>${extra}</button>`;

// Heading for the section: word-by-word rise, shimmering gradient line, drawn underline,
// a pointer-following glow and a "Now playing" line kept in step with the player.
function headHtml(): string {
  const words = "One integrated automation system.".split(" ").map((w, i) => `<span class="w" style="--i:${i}">${w}</span>`).join(" ");
  return `<div class="sd-head" id="sdh">
  <span class="sd-glow" aria-hidden="true"></span>
  <div class="sd-badge"><span class="sd-orb" aria-hidden="true"><i></i></span>Structured Delivery<span class="sd-live"><b aria-hidden="true"></b>4 steps</span></div>
  <h2 class="sd-h"><span class="sd-l1">${words}</span><span class="sd-l2"><span class="sd-g">Compounding operational value.</span><svg class="sd-ul" viewBox="0 0 400 16" preserveAspectRatio="none" aria-hidden="true"><path d="M4 11C110 3 290 3 396 9"/></svg></span></h2>
  <p class="sd-lead">FizurPro audits, designs, builds and hands over the workflows that keep your business running on time.</p>
  <div class="sd-now" aria-live="polite"><span class="sd-pulse" aria-hidden="true"></span>Now playing: <b id="sd-now">01 Discover</b></div>
</div>`;
}

export function processHtml(): string {
  // Left rail: one icon tab per step (like the Salesforce product rail), plus controls
  const tabs = STEPS.map((s, n) => `<button class="dp-tab" role="tab" id="dp-t${n}" aria-controls="dp-p${n}" aria-selected="${n ? "false" : "true"}" aria-label="0${n + 1} ${s.l}" title="${s.l}" data-k="${n}"><span class="dp-ic">${svg(s.k)}</span><span class="dp-tn">${s.l}</span></button>`).join("");
  // Stacked strips: one per step, narrowest at the top, the active one lights up and fills
  const strips = STEPS.map((s, n) => `<button class="dp-strip${n ? "" : " on"}" data-k="${n}" style="--n:${n}" tabindex="-1" aria-hidden="true"><span class="dp-st">${s.t}</span><span class="dp-sl"><small>0${n + 1}</small>${s.l}<span class="dp-sic">${svg(s.k)}</span></span><i class="dp-prog"></i></button>`).join("");
  const panes = STEPS.map((s, n) => `<div class="dp-pane${n ? "" : " on"}" role="tabpanel" id="dp-p${n}" aria-labelledby="dp-t${n}"${n ? " hidden" : ""}>
    <div class="dp-copy"><span class="dp-step">Step ${n + 1} of 4</span><h3>${s.t}</h3><p>${s.p}</p><ul>${s.chips.map((c, i) => `<li style="--d:${0.3 + i * 0.15}s">${c}</li>`).join("")}</ul></div>
    <div class="dp-win"><div class="dp-chrome"><i></i><i></i><i></i><span>FizurPro &middot; ${s.win}</span></div><div class="dp-body">${s.body}</div></div>
  </div>`).join("");
  const apps = ["mail", "sheet", "chat", "cal", "bolt", "user", "chart"].map((k, n) => `<span style="--n:${n}">${svg(k)}</span>`).join("");
  return `${headHtml()}
<div class="dp-scroll" id="dps"><div class="dp" id="dp">
  <div class="dp-rail"><div class="dp-tabs" role="tablist" aria-orientation="vertical" aria-label="How FizurPro delivers">${tabs}</div>
    <div class="dp-ctl">${btn("dp-prev", "Previous step", '<path d="m15 6-6 6 6 6"/>')}${btn("dp-next", "Next step", '<path d="m9 6 6 6-6 6"/>')}${btn("dp-play", "Pause demo", '<path class="pz" d="M9 6v12M15 6v12"/><path class="pl" d="M8 5l11 7-11 7z"/>')}</div></div>
  <div class="dp-main">
    <div class="dp-strips">${strips}</div>
    <div class="dp-card">
      <span class="dp-star a" aria-hidden="true"></span><span class="dp-star b" aria-hidden="true"></span><span class="dp-star c" aria-hidden="true"></span>
      <div class="dp-stage">${panes}<div class="dp-apps" aria-hidden="true">${apps}</div></div>
    </div>
  </div>
</div></div>`;
}
