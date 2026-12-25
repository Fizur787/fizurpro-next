// Fixed nav state
(function(){var n=document.getElementById('nav');if(!n)return;function f(){n.classList.toggle('scrolled',scrollY>20)}f();addEventListener('scroll',f,{passive:true})})();

// Fade-up
(function(){
  var els=document.querySelectorAll('[data-fade]');
  if(!('IntersectionObserver' in window)){els.forEach(function(e){e.classList.add('in')});return}
  var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:.12});
  els.forEach(function(e,i){e.style.transitionDelay=(i%4)*90+'ms';io.observe(e)});
})();

// Pause hero video for reduced motion
(function(){var q=matchMedia('(prefers-reduced-motion:reduce)'),v=document.querySelector('video.art');if(v&&q.matches)v.pause()})();

// Status message after the WordPress handler redirects back (?contact=sent|invalid|failed).
// The analytics script in tail.html removes ?contact=sent before this runs and leaves window.FZ_SENT.
(function(){
  var s=new URLSearchParams(location.search).get('contact')||(window.FZ_SENT?'sent':''),b=document.getElementById('fzStatus');if(!s||!b)return;
  var m={sent:['notice','Thank you — your answers have been sent. We’ll review them and reply by email. You should also receive a confirmation email shortly.'],
         invalid:['notice error','Please add your name, a valid email address, and either choose what you need help with or write a short message.'],
         failed:['notice error','The site could not send your message. Please try again later or email us directly at aipro@fizur.tech.']}[s];
  if(!m)return;b.className=m[0];b.textContent=m[1];b.hidden=false;b.setAttribute('role',s==='sent'?'status':'alert');
})();

// Contact form: disable the button while sending
(function(){
  var f=document.getElementById('fzForm');if(!f)return;var btn=f.querySelector('.fz-submit');
  f.addEventListener('submit',function(){if(btn){btn.disabled=true;btn.firstChild.textContent='Sending… '}});
})();
