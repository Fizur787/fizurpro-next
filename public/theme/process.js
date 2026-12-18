// Structured Delivery demo player: auto-plays each step, with tabs, prev/next and pause.
(function(){
  var tries=0;
  function init(){
    var R=document.getElementById('dp');
    if(!R){if(++tries<20)setTimeout(init,500);return}
    if(R.dataset.ready)return;R.dataset.ready=1;
    var tabs=[].slice.call(R.querySelectorAll('.dp-tab')),panes=[].slice.call(R.querySelectorAll('.dp-pane'));
    var cur=0,paused=false,still=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
    function show(k,focus){
      cur=(k+tabs.length)%tabs.length;
      tabs.forEach(function(t,i){t.setAttribute('aria-selected',i===cur?'true':'false');t.tabIndex=i===cur?0:-1});
      panes.forEach(function(p,i){
        if(i===cur){p.hidden=false;p.classList.remove('on');void p.offsetWidth;p.classList.add('on')}
        else{p.hidden=true;p.classList.remove('on')}
      });
      // restart the progress fill on the active tab
      var pr=tabs[cur].querySelector('.dp-prog');pr.style.animation='none';void pr.offsetWidth;pr.style.animation='';
      var bar=tabs[cur].parentNode;bar.scrollTo&&bar.scrollTo({left:tabs[cur].offsetLeft-bar.offsetLeft-8,behavior:'smooth'});
      if(focus)tabs[cur].focus();
    }
    tabs.forEach(function(t,i){
      t.addEventListener('click',function(){show(i)});
      t.querySelector('.dp-prog').addEventListener('animationend',function(){if(i===cur&&!paused&&!still)show(cur+1)});
      t.addEventListener('keydown',function(e){
        if(e.key==='ArrowRight'){e.preventDefault();show(cur+1,true)}
        if(e.key==='ArrowLeft'){e.preventDefault();show(cur-1,true)}
      });
    });
    R.querySelector('.dp-prev').addEventListener('click',function(){show(cur-1)});
    R.querySelector('.dp-next').addEventListener('click',function(){show(cur+1)});
    var pb=R.querySelector('.dp-play');
    function setPause(v){paused=v;R.classList.toggle('paused',v);pb.setAttribute('aria-label',v?'Play demo':'Pause demo')}
    pb.addEventListener('click',function(){setPause(!paused)});
    if(still)setPause(true);
    // only play while the player is on screen, and start step 1 fresh when first seen
    R.classList.add('idle');var seen=false;
    if('IntersectionObserver' in window){
      new IntersectionObserver(function(es){es.forEach(function(e){
        R.classList.toggle('idle',!e.isIntersecting);
        if(e.isIntersecting&&!seen){seen=true;show(0)}
      })},{threshold:.35}).observe(R);
    }else{R.classList.remove('idle')}
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
