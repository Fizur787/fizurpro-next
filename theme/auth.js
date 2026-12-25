(function () {
  var f = document.getElementById("auSignup");
  if (!f) return;
  var err = f.querySelector(".au-err");
  var send = f.querySelector('button[type="submit"]'), label = send.textContent;
  if (f.plan) { // POS form: preselect the plan chosen on the price cards
    var want = new URLSearchParams(location.search).get("plan");
    Array.prototype.forEach.call(f.plan.options, function (o) { if (o.value === want) f.plan.value = want; });
  }
  function step(n) {
    f.querySelectorAll(".au-step").forEach(function (s) { s.hidden = s.getAttribute("data-s") !== String(n); });
    if (n === 3) f.querySelector(".au-note").hidden = true;
    var first = f.querySelector('.au-step[data-s="' + n + '"] input:not(.au-hp)');
    if (first) first.focus();
  }
  function show(m) { err.textContent = m; err.hidden = !m; }
  function email() { return f.email.value.trim(); }
  function next() {
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email())) return show("Please enter a valid email address.");
    show("");
    f.querySelectorAll("[data-email]").forEach(function (e) { e.textContent = email(); });
    step(2);
  }
  function code() { if (!f.country) return ""; var o = f.country.options[f.country.selectedIndex]; return (o && o.getAttribute("data-code")) || ""; }
  function local() {
    var d = f.phone.value.replace(/[^0-9]/g, ""), c = code().replace("+", "");
    if (c && d.indexOf(c) === 0 && d.length > c.length + 6) d = d.slice(c.length); // typed with the country code
    if (c !== "39" && d.charAt(0) === "0") d = d.slice(1); // drop the trunk 0
    return d;
  }
  var cc = f.querySelector("[data-cc]");
  if (f.country && cc) f.country.addEventListener("change", function () {
    cc.textContent = code() || "+ code";
    cc.classList.toggle("on", !!code());
    f.phone.placeholder = code() ? "Phone number" : "Choose a country first";
    if (code()) f.phone.focus();
  });
  f.querySelector("[data-next]").addEventListener("click", next);
  f.email.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); next(); } });
  f.querySelector("[data-back]").addEventListener("click", function () { show(""); step(1); });
  f.addEventListener("submit", function (e) {
    e.preventDefault();
    if (!f.name.value.trim()) return show("Please enter your name.");
    if (!f.company.value.trim()) return show("Please enter your company name.");
    if (f.country && !f.country.value) return show("Please choose your country.");
    if (f.country && local().length < 5) return show("Please enter your phone number.");
    if (!f.consent.checked) return show("Please tick the box to agree.");
    show("");
    var b = send;
    b.disabled = true; b.textContent = f.getAttribute("data-busy") || "Creating your CRM...";
    var d = { email: email(), name: f.name.value.trim(), company: f.company.value.trim(), phone: f.country ? code() + " " + local() : f.phone.value.trim(), country: f.country ? f.country.value : "", team: f.team ? f.team.value : "", consent: 1, website: f.website.value };
    if (f.plan) { d.plan = f.plan.value; d.kind = f.kind.value; }
    fetch(f.getAttribute("data-api"), { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(d) })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .then(function (j) {
        if (!j.ok) throw new Error(j.error || "Something went wrong. Please try again.");
        f.querySelectorAll("[data-name]").forEach(function (e) { e.textContent = d.name.split(" ")[0]; });
        step(3);
        if (window.fpEv) window.fpEv(f.getAttribute("data-event") || "crm_signup", { method: f.plan ? "pos_" + d.plan : "crm_free" });
      })
      .catch(function (x) { show(x.message || "Something went wrong. Please try again."); b.disabled = false; b.textContent = label; });
  });
})();
