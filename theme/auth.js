(function () {
  var f = document.getElementById("auSignup");
  if (!f) return;
  var err = f.querySelector(".au-err");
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
  f.querySelector("[data-next]").addEventListener("click", next);
  f.email.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); next(); } });
  f.querySelector("[data-back]").addEventListener("click", function () { show(""); step(1); });
  f.addEventListener("submit", function (e) {
    e.preventDefault();
    if (!f.name.value.trim()) return show("Please enter your name.");
    if (!f.company.value.trim()) return show("Please enter your company name.");
    if (f.phone.value.replace(/[^0-9]/g, "").length < 6) return show("Please enter your phone number.");
    if (!f.country.value) return show("Please choose your country.");
    if (!f.consent.checked) return show("Please tick the box to agree.");
    show("");
    var b = f.querySelector('button[type="submit"]');
    b.disabled = true; b.textContent = "Creating your CRM...";
    var d = { email: email(), name: f.name.value.trim(), company: f.company.value.trim(), phone: f.phone.value.trim(), country: f.country.value, team: f.team.value, consent: 1, website: f.website.value };
    fetch(f.getAttribute("data-api"), { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(d) })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .then(function (j) {
        if (!j.ok) throw new Error(j.error || "Something went wrong. Please try again.");
        f.querySelectorAll("[data-name]").forEach(function (e) { e.textContent = d.name.split(" ")[0]; });
        step(3);
        try { window.dataLayer && window.dataLayer.push({ event: "sign_up", method: "crm_free" }); } catch (x) {}
      })
      .catch(function (x) { show(x.message || "Something went wrong. Please try again."); b.disabled = false; b.textContent = "Create my free CRM"; });
  });
})();
