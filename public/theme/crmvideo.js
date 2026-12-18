// Homepage FizurPro CRM section: loads the YouTube video set in wp-admin
// (Settings > Homepage CRM video). Shows a poster first; the player loads on click.
(function () {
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
      b.addEventListener('click', function () {
        var f = document.createElement('iframe');
        f.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&modestbranding=1&playsinline=1';
        f.title = title;
        f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        f.allowFullscreen = true;
        f.referrerPolicy = 'strict-origin-when-cross-origin';
        box.replaceChild(f, b);
      });
      box.appendChild(b);
      box.classList.add('has-v');
      var cap = document.getElementById('fcrm-cap');
      if (cap && d.title) cap.textContent = d.title;
    })
    .catch(function () {});
})();
