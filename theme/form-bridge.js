// Sends the theme's contact form to the WordPress handler (FizurPro CRM + emails).
// Static pages can't hold a fresh WordPress form token, so one is fetched just before sending.
(function () {
  var f = document.getElementById('fzForm'); if (!f) return;
  var wp = f.getAttribute('data-wp'), field = f.querySelector('[name="fizurpro_contact_nonce"]'), ready = false;
  function token() {
    return fetch(wp + '/wp-json/fizurpro-headless/v1/contact-token', { cache: 'no-store', credentials: 'include' })
      .then(function (r) { return r.json(); }).then(function (d) { if (d && d.nonce) field.value = d.nonce; });
  }
  f.addEventListener('submit', function (e) {
    if (ready) return;
    e.preventDefault();
    token().catch(function () {}).then(function () { ready = true; f.submit(); });
  });
})();
