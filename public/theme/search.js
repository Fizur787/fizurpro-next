/* Site search: opens from the header or the phone menu, reads search-index.json once,
   and matches words in page titles, headings and text. Nothing typed here leaves the browser. */
(function () {
  if (window.FP_SEARCH) return;
  window.FP_SEARCH = 1;
  var me = document.querySelector('script[src*="/theme/search.js"]');
  var src = me ? me.src : '', base = src.split('/theme/')[0], ver = src.split('?')[1] || '';
  var dlg, input, list, note, data, loading, items = [], sel = -1;
  var STOP = { a: 1, an: 1, the: 1, of: 1, 'for': 1, to: 1, and: 1, or: 1, 'in': 1, on: 1, my: 1, your: 1, do: 1, you: 1, i: 1, is: 1, are: 1, how: 1, what: 1, can: 1, 'with': 1 };
  var TOP = [['AI agents and chatbots', '/services/ai-agents-chatbots/'], ['n8n and AI workflow automation', '/services/ai-workflow-automation/'], ['Websites and SEO', '/services/website-development-seo/'], ['All services', '/services/'], ['Contact', '/contact/']];

  function el(t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; }
  function norm(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[\u2019']/g, ''); }
  function words(q) {
    var w = norm(q).split(/[^a-z0-9\u0980-\u09ff]+/).filter(Boolean), k = w.filter(function (x) { return !STOP[x]; });
    return (k.length ? k : w).slice(0, 8).map(function (x) { return x.length > 3 && !/ss$/.test(x) ? x.replace(/s$/, '') : x; });
  }
  function at(s, w) { // position of a word that starts with w, or -1
    for (var i = s.indexOf(w); i > -1; i = s.indexOf(w, i + 1)) if (!i || !/[a-z0-9\u0980-\u09ff]/.test(s[i - 1])) return i;
    return -1;
  }
  function near(a, b) { // one typing mistake apart
    if (Math.abs(a.length - b.length) > 1) return false;
    var i = 0; while (i < a.length && a[i] === b[i]) i++;
    var x = a.slice(i), y = b.slice(i);
    return x.slice(1) === y.slice(1) || x === y.slice(1) || x.slice(1) === y || (x[0] === y[1] && x[1] === y[0] && x.slice(2) === y.slice(2));
  }
  function load() {
    if (!loading) loading = fetch(base + '/search-index.json?' + ver).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (d) {
      data = d; d.forEach(function (p) { p.nt = norm(p.t); p.nh = norm(p.h); p.nd = norm(p.d); p.nb = norm(p.b); });
    }).catch(function (e) { loading = null; throw e; });
    return loading;
  }
  function find(w, all) {
    return data.map(function (p) {
      var s = 0, hit = 0;
      w.forEach(function (x) {
        var n = (at(p.nt, x) > -1 ? 12 : 0) + (at(p.nh, x) > -1 ? 4 : 0) + (at(p.nd, x) > -1 ? 3 : 0) + (at(p.nb, x) > -1 ? 1 : 0);
        if (n) { hit++; s += n; }
      });
      if (p.k === 'Service') s *= 1.25;
      return { p: p, s: (all ? hit === w.length : hit) ? s * (hit / w.length) : 0 };
    }).filter(function (r) { return r.s > 0; }).sort(function (a, b) { return b.s - a.s; });
  }
  function fix(w) { // swap an unknown word for a title or heading word that is one letter off
    var v = {}; data.forEach(function (p) { (p.nt + ' ' + p.nh).split(/[^a-z0-9]+/).forEach(function (x) { if (x.length > 3) v[x] = 1; }); });
    return w.map(function (x) { if (x.length < 4 || v[x]) return x; for (var k in v) if (near(x, k)) return k; return x; });
  }
  function mark(node, s, w) {
    var n = norm(s), i = 0;
    if (n.length !== s.length) { node.textContent = s; return; }
    while (i < s.length) {
      var b = -1, l = 0;
      w.forEach(function (x) { var k = at(n.slice(i), x); if (k > -1 && i && !k && /[a-z0-9]/.test(n[i - 1])) k = -1; if (k > -1 && (b < 0 || k < b)) { b = k; l = x.length; } });
      if (b < 0) break;
      node.appendChild(document.createTextNode(s.slice(i, i + b)));
      node.appendChild(el('mark', '', s.slice(i + b, i + b + l)));
      i += b + l;
    }
    node.appendChild(document.createTextNode(s.slice(i)));
  }
  function snip(p, w) {
    if (w.some(function (x) { return at(p.nd, x) > -1; }) || p.nb.length !== p.b.length) return p.d;
    for (var j = 0; j < w.length; j++) {
      var i = at(p.nb, w[j]);
      if (i > -1) { var a = i > 50 ? p.b.indexOf(' ', i - 50) + 1 : 0; return (a ? '… ' : '') + p.b.slice(a, a + 150).replace(/\s\S*$/, '') + ' …'; }
    }
    return p.d;
  }
  function pick(i) {
    items.forEach(function (a, k) { a.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
    sel = i;
    if (i > -1) { input.setAttribute('aria-activedescendant', items[i].id); items[i].scrollIntoView({ block: 'nearest' }); } else input.removeAttribute('aria-activedescendant');
  }
  function row(title, url, kind, text, w) {
    var a = el('a', 'fs2-r'); a.href = url; a.id = 'fs2-' + items.length; a.setAttribute('role', 'option');
    var h = el('span', 'fs2-t'), b = el('b'); mark(b, title, w); h.appendChild(b); if (kind) h.appendChild(el('i', '', kind)); a.appendChild(h);
    if (text) { var d = el('span', 'fs2-d'); mark(d, text, w); a.appendChild(d); }
    list.appendChild(a); items.push(a);
  }
  function reset(msg) { list.textContent = ''; items = []; pick(-1); note.textContent = msg; }
  function show() {
    var q = input.value.trim(), w = words(q);
    if (!w.length) { reset('Popular pages'); TOP.forEach(function (t) { row(t[0], base + t[1], '', '', []); }); return; }
    if (!data) { reset('Searching…'); load().then(show, function () { reset('Search could not load. Please check your connection and try again.'); }); return; }
    var r = find(w, true), some = false;
    if (!r.length) { var f = fix(w); if (f.join() !== w.join()) { r = find(f, true); if (r.length) w = f; } }
    if (!r.length) { r = find(w, false); some = true; }
    var n = r.length; r = r.slice(0, 10);
    reset(!n ? 'Nothing found for “' + q + '”. Try another word, or ask us directly.' : some ? 'No page has all of these words. Closest pages:' : n === 1 ? '1 result' : n > 10 ? 'Top 10 of ' + n + ' results' : n + ' results');
    r.forEach(function (x) { row(x.p.t, x.p.u, x.p.k, snip(x.p, w), w); });
    if (!n) row('Send us a message', base + '/contact/', '', '', []);
  }
  function build() {
    dlg = el('dialog', 'fs2'); dlg.setAttribute('aria-label', 'Search this website');
    var top = el('div', 'fs2-top');
    top.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>';
    input = el('input'); input.type = 'search'; input.placeholder = 'Search services and articles'; input.autocomplete = 'off'; input.maxLength = 80; input.enterKeyHint = 'search';
    input.setAttribute('aria-label', 'Search this website'); input.setAttribute('role', 'combobox'); input.setAttribute('aria-expanded', 'true'); input.setAttribute('aria-controls', 'fs2-list');
    var x = el('button', 'fs2-x', 'Close'); x.type = 'button'; x.onclick = function () { dlg.close(); };
    top.appendChild(input); top.appendChild(x);
    note = el('p', 'fs2-n'); note.setAttribute('aria-live', 'polite');
    list = el('div', 'fs2-l'); list.id = 'fs2-list'; list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', 'Search results');
    dlg.appendChild(top); dlg.appendChild(note); dlg.appendChild(list); document.body.appendChild(dlg);
    var t; input.addEventListener('input', function () { clearTimeout(t); t = setTimeout(show, 90); });
    input.addEventListener('keydown', function (e) {
      if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && items.length) { e.preventDefault(); pick(e.key === 'ArrowDown' ? (sel + 1) % items.length : (sel < 1 ? items.length : sel) - 1); }
      if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); clearTimeout(t); if (sel < 0) show(); var a = items[sel < 0 ? 0 : sel]; if (a && (sel > -1 || (data && words(input.value).length))) { log(); location.href = a.href; } }
    });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    // Tell Google Analytics what was searched for (skips anything that looks like an email address or a phone number).
    var sent = '';
    function log() { var q = input.value.trim().toLowerCase(); if (q.length < 2 || q === sent || /@|\d{6}/.test(q)) return; sent = q; if (window.fpEv) window.fpEv('view_search_results', { search_term: q }); }
    list.addEventListener('click', log, true);
    dlg.addEventListener('close', function () { log(); document.documentElement.style.overflow = ''; });
  }
  function open() {
    if (!dlg) build();
    if (dlg.open) return;
    dlg.showModal(); document.documentElement.style.overflow = 'hidden';
    input.focus(); input.select(); load().catch(function () {}); show();
  }
  document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('[data-search]')) { e.preventDefault(); open(); } });
})();
