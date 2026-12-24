(function(){
  var sec=document.getElementById('lib'),form=document.getElementById('lib-join');
  if(!sec||!form)return;
  var KEY='fzLibrary';
  function unlock(){
    sec.classList.add('unlocked');
    sec.querySelectorAll('.lib-dl').forEach(function(a){a.href=a.getAttribute('data-href');a.textContent='Download';});
  }
  try{if(localStorage.getItem(KEY)==='1')unlock();}catch(e){}
  sec.querySelectorAll('.lib-dl').forEach(function(a){a.addEventListener('click',function(ev){
    if(!sec.classList.contains('unlocked')){ev.preventDefault();form.scrollIntoView({behavior:'smooth',block:'center'});var n=form.querySelector('input[name=name]');if(n)setTimeout(function(){n.focus();},400);}
  });});
  var msg=form.querySelector('.lib-msg'),btn=form.querySelector('button');
  form.addEventListener('submit',function(ev){
    ev.preventDefault();
    var f=form.elements,data={name:f.name.value.trim(),email:f.email.value.trim(),business:f.business.value.trim(),website:f.website.value,consent:f.consent.checked};
    if(!data.name){msg.textContent='Please enter your name.';return;}
    if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)){msg.textContent='Please enter a valid email address.';return;}
    if(!data.consent){msg.textContent='Please tick the box to agree.';return;}
    btn.disabled=true;msg.textContent='Unlocking...';
    fetch(form.getAttribute('data-api'),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)})
      .then(function(r){return r.json().catch(function(){return {ok:false};});})
      .then(function(j){
        if(j&&j.ok){try{localStorage.setItem(KEY,'1');}catch(e){}if(window.fpEv)fpEv('sign_up',{method:'resource_library'});msg.textContent='';unlock();sec.scrollIntoView({behavior:'smooth'});}
        else{msg.textContent=(j&&j.error)||'Something went wrong. Please try again.';btn.disabled=false;}
      })
      .catch(function(){msg.textContent='Could not connect. Please try again.';btn.disabled=false;});
  });
})();
