// Newsletter sign-up: inline bands (.nl-form) and, on article pages, a pop-up.
// Saves to WordPress (FizurPro CRM lead, source "Newsletter") via fizurpro-headless/v1/subscribe.
(function(){
  var API=(window.FP_WP||'https://fizurpro.com')+'/wp-json/fizurpro-headless/v1/subscribe',KEY='fp_nl';
  function get(){try{return JSON.parse(localStorage.getItem(KEY)||'{}')}catch(e){return {}}}
  function set(v){try{localStorage.setItem(KEY,JSON.stringify(v))}catch(e){}}
  function bind(form){
    if(form._nl)return;form._nl=1;
    var card=form.closest('.nl-card'),msg=card.querySelector('.nl-msg'),btn=form.querySelector('button');
    form.addEventListener('submit',function(e){
      e.preventDefault();
      var em=form.email.value.trim();
      if(!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(em)){msg.className='nl-msg err';msg.textContent='Please enter a valid email address.';form.email.focus();return}
      btn.disabled=true;msg.className='nl-msg';msg.textContent='Subscribing you...';
      fetch(API,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:em,website:form.website.value,page:location.pathname})})
        .then(function(r){return r.json().catch(function(){return {}})})
        .then(function(j){
          if(j&&j.ok){set({done:1});card.classList.add('done');msg.textContent="You're subscribed. Watch your inbox for the next FizurPro insight.";
            if(window.gtag)gtag('event','sign_up',{method:'newsletter'});if(window.fbq)fbq('track','Lead');}
          else{msg.className='nl-msg err';msg.textContent=(j&&j.error)||'Something went wrong. Please try again.'}
        })
        .catch(function(){msg.className='nl-msg err';msg.textContent='Could not reach the server. Please try again.'})
        .then(function(){btn.disabled=false});
    });
  }
  document.querySelectorAll('.nl-form').forEach(bind);
  if(get().done)document.querySelectorAll('.nl-band .nl-card').forEach(function(c){c.classList.add('done');c.querySelector('.nl-msg').textContent="You're subscribed to FizurPro News & Insights."});

  if(!window.FP_NL_POPUP)return;
  var st=get();
  if(st.done||(st.dismissed&&Date.now()-st.dismissed<14*864e5))return;
  var band=document.querySelector('.nl-band .nl-card');if(!band)return;
  var pop=document.createElement('div');pop.className='nl-pop';pop.setAttribute('role','dialog');pop.setAttribute('aria-modal','true');pop.setAttribute('aria-label','Subscribe to the newsletter');
  pop.innerHTML='<button class="nl-x" type="button" aria-label="Close">Close</button>';
  var c=band.cloneNode(true);c.classList.remove('nl-inline','done');c.querySelector('.nl-msg').textContent='';
  pop.appendChild(c);document.body.appendChild(pop);bind(c.querySelector('.nl-form'));
  var shown=0;
  function close(){pop.classList.remove('on');document.body.classList.remove('nl-lock');if(!get().done)set({dismissed:Date.now()});document.removeEventListener('keydown',esc)}
  function esc(e){if(e.key==='Escape')close()}
  function open(){if(shown||get().done)return;shown=1;pop.classList.add('on');document.body.classList.add('nl-lock');document.addEventListener('keydown',esc);setTimeout(function(){c.querySelector('input[type=email]').focus({preventScroll:true})},400)}
  pop.querySelector('.nl-x').addEventListener('click',close);
  pop.addEventListener('click',function(e){if(e.target===pop)close()});
  // Open after reading half the article, or after 25 seconds, whichever comes first.
  var t=setTimeout(open,25000);
  window.addEventListener('scroll',function on(){var h=document.documentElement;if(h.scrollTop/(h.scrollHeight-h.clientHeight)>.5){clearTimeout(t);window.removeEventListener('scroll',on);open()}},{passive:true});
})();
