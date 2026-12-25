// Homepage FizurPro CRM section: a tabbed tour that moves through the parts of
// the CRM on its own (pause, previous and next buttons; stops when someone picks
// a tab or plays the video). The first tab plays the YouTube video set in
// wp-admin (Settings > Homepage CRM video): it starts muted on its own when the
// section comes on screen, sound comes on at the visitor's first click or tap,
// and when they scroll past it keeps playing in a small player in the corner.
(function () {
  var root = document.getElementById('crm');
  if (!root) return;
  var tabs = [].slice.call(root.querySelectorAll('[role=tab]'));
  var pause = root.querySelector('.fcrm-pause');
  var STEP = 7000, cur = 0, timer = null, stopped = false, seen = false;
  var still = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  var dets = [].slice.call(root.querySelectorAll('.fcrm-det'));
  function closeDet() {
    dets.forEach(function (d) {
      d.setAttribute('aria-expanded', 'false');
      var c = document.getElementById(d.getAttribute('aria-controls'));
      if (c) c.hidden = true;
    });
  }
  function show(i, focus) {
    cur = (i + tabs.length) % tabs.length;
    closeDet();
    tabs.forEach(function (t, j) {
      var on = j === cur, p = document.getElementById(t.getAttribute('aria-controls'));
      t.classList.toggle('is-on', on);
      t.classList.remove('is-run');
      t.setAttribute('aria-selected', on);
      t.tabIndex = on ? 0 : -1;
      if (p) { p.hidden = !on; p.classList.toggle('is-on', on); }
    });
    var t = tabs[cur];
    if (focus) t.focus();
    var bar = t.parentNode;
    bar.scrollTo && bar.scrollTo({ left: t.offsetLeft - bar.offsetWidth / 2 + t.offsetWidth / 2, behavior: still ? 'auto' : 'smooth' });
    run();
  }
  dets.forEach(function (d) {
    d.addEventListener('click', function () {
      var open = d.getAttribute('aria-expanded') !== 'true';
      closeDet();
      if (open) {
        stop();
        d.setAttribute('aria-expanded', 'true');
        var c = document.getElementById(d.getAttribute('aria-controls'));
        if (c) c.hidden = false;
      }
    });
  });
  function run() {
    clearTimeout(timer);
    if (stopped || still || !seen) return;
    var t = tabs[cur];
    t.style.setProperty('--t', STEP + 'ms');
    void t.offsetWidth;
    t.classList.add('is-run');
    timer = setTimeout(function () { show(cur + 1); }, STEP);
  }
  function stop() {
    stopped = true;
    clearTimeout(timer);
    tabs.forEach(function (t) { t.classList.remove('is-run'); });
    if (pause) { pause.setAttribute('aria-pressed', 'true'); pause.setAttribute('aria-label', 'Play the tour'); }
  }

  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { stop(); show(i); });
    t.addEventListener('keydown', function (e) {
      var k = e.key, n = k === 'ArrowRight' ? 1 : k === 'ArrowLeft' ? -1 : 0;
      if (k === 'Home') n = -cur; else if (k === 'End') n = tabs.length - 1 - cur;
      if (!n) return;
      e.preventDefault(); stop(); show(cur + n, true);
    });
  });
  [].forEach.call(root.querySelectorAll('[data-go]'), function (b) {
    b.addEventListener('click', function () { stop(); show(cur + Number(b.getAttribute('data-go'))); });
  });
  if (pause) {
    if (still) pause.hidden = true;
    pause.addEventListener('click', function () {
      if (stopped) {
        stopped = false;
        pause.setAttribute('aria-pressed', 'false');
        pause.setAttribute('aria-label', 'Pause the tour');
        run();
      } else stop();
    });
  }
  // Run the tour only while the section is on screen.
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (es) {
      seen = es[0].isIntersecting;
      if (seen) run(); else clearTimeout(timer);
    }, { threshold: 0.35 }).observe(root.querySelector('.fcrm-stage'));
  } else { seen = true; run(); }

  // Video
  var box = document.getElementById('fcrm-v');
  if (!box) return;
  var api = box.getAttribute('data-api') + '?t=' + Math.floor(Date.now() / 60000);
  fetch(api, { headers: { Accept: 'application/json' } })
    .then(function (r) { return r.ok ? r.json() : null; })
    .then(function (d) {
      var id = d && /^[A-Za-z0-9_-]{11}$/.test(d.id || '') ? d.id : '';
      if (!id) return;
      var title = (d.title || 'FizurPro CRM walkthrough').slice(0, 120);
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'fcrm-play';
      b.setAttribute('aria-label', 'Play video: ' + title);
      b.style.backgroundImage = 'url(https://i.ytimg.com/vi/' + id + '/hqdefault.jpg)';
      b.innerHTML = '<span><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span>';
      // Builds the player. auto: started by the page, so it is muted (browsers
      // only allow muted autoplay) and loops; the viewer can unmute in the player.
      function mount(auto) {
        if (!b.parentNode) return;
        stop();
        if (cur !== 0) show(0);
        var f = document.createElement('iframe');
        f.src = 'https://www.youtube.com/embed/' + id + '?autoplay=1&rel=0&modestbranding=1&playsinline=1&enablejsapi=1&origin=' + encodeURIComponent(location.origin) +
          (auto ? '&mute=1&loop=1&playlist=' + id : '');
        f.title = title;
        f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        f.allowFullscreen = true;
        f.referrerPolicy = 'strict-origin-when-cross-origin';
        box.replaceChild(f, b);
        frame = f;
        f.addEventListener('load', function () { if (auto && !muted) { muted = true; unmute(); } });
        if (auto) soundOnFirstTouch(); else muted = false;
        dockWatch();
      }
      var frame = null, muted = true, closed = false;
      function cmd(func, args) {
        if (frame && frame.contentWindow) frame.contentWindow.postMessage(JSON.stringify({ event: 'command', func: func, args: args || [] }), '*');
      }
      // Browsers only let a video start with sound after the visitor clicks,
      // taps or presses a key, so the sound comes on at their first one.
      function unmute() {
        if (!muted) return;
        muted = false;
        cmd('unMute'); cmd('setVolume', [100]); cmd('playVideo');
        if (snd) snd.hidden = true;
        ['pointerdown', 'keydown', 'touchend'].forEach(function (e) { document.removeEventListener(e, unmute, true); });
      }
      var snd = null;
      function soundOnFirstTouch() {
        snd = document.createElement('button');
        snd.type = 'button';
        snd.className = 'fcrm-snd';
        snd.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 10v4h4l5 4V6L7 10H3zm13.5 2a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z"/></svg>Tap for sound';
        snd.addEventListener('click', unmute);
        box.appendChild(snd);
        ['pointerdown', 'keydown', 'touchend'].forEach(function (e) { document.addEventListener(e, unmute, true); });
      }
      // When the visitor scrolls past, the player moves to a corner of the
      // screen and keeps playing; it moves back when the section returns.
      var pane = document.getElementById('fcrm-p-video');
      function dock(on) {
        box.classList.toggle('is-dock', on);
        pane.classList.toggle('has-dock', on);
        var st = root.querySelector('.fcrm-stage');
        if (st) st.classList.toggle('dock-on', on);
      }
      function dockWatch() {
        if (!pane || !('IntersectionObserver' in window)) return;
        var x = document.createElement('button');
        x.type = 'button';
        x.className = 'fcrm-x';
        x.setAttribute('aria-label', 'Close the small player');
        x.innerHTML = '&times;';
        x.addEventListener('click', function () { closed = true; cmd('pauseVideo'); dock(false); });
        box.appendChild(x);
        new IntersectionObserver(function (es) {
          dock(!closed && !pane.hidden && !es[0].isIntersecting && es[0].boundingClientRect.top < 0);
        }, { threshold: 0 }).observe(pane);
      }
      b.addEventListener('click', function () { mount(false); });
      box.appendChild(b);
      box.classList.add('has-v');
      // Start the video by itself the first time the section comes on screen,
      // and leave it running while the page scrolls.
      if (!still) {
        if (seen) mount(true);
        else if ('IntersectionObserver' in window) {
          var io = new IntersectionObserver(function (es) {
            if (es[0].isIntersecting) { io.disconnect(); mount(true); }
          }, { threshold: 0.35 });
          io.observe(box);
        } else mount(true);
      }
      var cap = document.getElementById('fcrm-cap');
      if (cap && d.title) cap.textContent = d.title;
    })
    .catch(function () {});
})();
