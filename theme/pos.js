// "Get started free" menu (every page) and the POS currency switch.
(function () {
  document.querySelectorAll(".gs").forEach(function (g) {
    var b = g.querySelector("button");
    function set(o) { g.classList.toggle("open", o); b.setAttribute("aria-expanded", String(o)); }
    b.addEventListener("click", function () { g.classList.remove("shut"); set(!g.classList.contains("open")); });
    g.addEventListener("mouseleave", function () { g.classList.remove("shut"); });
    g.addEventListener("focusout", function (e) { if (e.relatedTarget && !g.contains(e.relatedTarget)) set(false); });
    document.addEventListener("click", function (e) { if (!g.contains(e.target)) set(false); });
    document.addEventListener("keydown", function (e) {
      if (e.key !== "Escape") return;
      if (g.contains(document.activeElement)) b.focus();
      set(false); g.classList.add("shut");
    });
  });
  var boxes = document.querySelectorAll("[data-pos-price]");
  if (!boxes.length) return;
  function cur(c) {
    boxes.forEach(function (x) {
      x.querySelectorAll("[data-cur]").forEach(function (b) { b.setAttribute("aria-pressed", String(b.getAttribute("data-cur") === c)); });
      x.querySelectorAll("[data-usd]").forEach(function (p) { p.textContent = p.getAttribute("data-" + c); });
    });
  }
  boxes.forEach(function (x) { x.addEventListener("click", function (e) { var b = e.target.closest("[data-cur]"); if (b) cur(b.getAttribute("data-cur")); }); });
  try { if (Intl.DateTimeFormat().resolvedOptions().timeZone === "Asia/Dhaka") cur("bdt"); } catch (e) {}
})();
