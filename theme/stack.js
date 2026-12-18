/* Homepage stacked service cards: shrink and fade covered cards as the next one
   slides over (cards stick via CSS), move the rail highlight, and reveal cards on phones. */
(function () {
  function init() {
    var s = document.querySelector(".fstack");
    if (!s || s.getAttribute("data-on")) return;
    s.setAttribute("data-on", "1");
    s.classList.add("fs-js");
    var cards = [].slice.call(s.querySelectorAll(".fs-panel"));
    var rail = s.querySelector(".fs-rail");
    var links = rail ? [].slice.call(rail.querySelectorAll("a")) : [];
    var deck = s.querySelector(".fs-deck");
    var small = window.matchMedia("(max-width:760px),(max-height:640px)");
    var n = cards.length, busy = false;
    function num(c, v) { return parseFloat(getComputedStyle(c).getPropertyValue(v)) || 0; }
    function clamp(x) { return x < 0 ? 0 : x > 1 ? 1 : x; }
    function update() {
      busy = false;
      if (small.matches) {
        cards.forEach(function (c) { c.style.removeProperty("--s"); c.style.removeProperty("--m"); });
        return;
      }
      var step = num(cards[0], "--step") || 48, p = [], tops = cards.map(function (c) { return c.getBoundingClientRect().top; });
      for (var k = 0; k < n; k++) {
        if (k === n - 1) { p[k] = 0; break; }
        var h = cards[k].offsetHeight;
        p[k] = clamp((tops[k] + h - tops[k + 1]) / (h - step));
      }
      var depth = 0, active = 0, mid = window.innerHeight * 0.55;
      for (var j = n - 1; j >= 0; j--) {
        depth += p[j];
        cards[j].style.setProperty("--s", (1 - 0.035 * depth).toFixed(4));
        cards[j].style.setProperty("--m", p[j].toFixed(3));
        if (!active && tops[j] < mid) active = j;
      }
      if (rail) {
        rail.style.setProperty("--a", active);
        links.forEach(function (a, i) { a.classList.toggle("on", i === active); });
      }
    }
    function ask() { if (!busy) { busy = true; requestAnimationFrame(update); } }
    window.addEventListener("scroll", ask, { passive: true });
    window.addEventListener("resize", ask);
    links.forEach(function (a, i) {
      a.addEventListener("click", function (e) {
        e.preventDefault();
        var y = deck.getBoundingClientRect().top + window.scrollY;
        for (var j = 0; j < i; j++) y += cards[j].offsetHeight + num(cards[j], "margin-bottom");
        var stick = parseFloat(getComputedStyle(cards[i]).top) || 0;
        window.scrollTo({ top: y - stick + 2, behavior: "smooth" });
      });
    });
    if ("IntersectionObserver" in window) {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); } });
      }, { rootMargin: "0px 0px -10% 0px" });
      cards.forEach(function (c) { io.observe(c); });
    } else cards.forEach(function (c) { c.classList.add("in"); });
    update();
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init); else init();
  var t = 0, iv = setInterval(function () { init(); if (++t > 20) clearInterval(iv); }, 500);
})();
