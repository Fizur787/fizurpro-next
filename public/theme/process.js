// Structured Delivery: animated heading + demo player.
// The player auto-plays each step; the left rail tabs, stacked strips, prev/next and pause all control it.
(function(){
  var tries=0;
  function head(){
    var H=document.getElementById('sdh');if(!H||H.dataset.ready)return;H.dataset.ready=1;
    if('IntersectionObserver' in window){
      var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){H.classList.add('in');io.disconnect()}})},{threshold:.3});io.observe(H);
    }else H.classList.add('in');
    // soft glow follows the pointer across the heading
    H.addEventListener('pointermove',function(e){var r=H.getBoundingClientRect();H.style.setProperty('--mx',(e.clientX-r.left)+'px');H.style.setProperty('--my',(e.clientY-r.top)+'px')});
    H.addEventListener('pointerleave',function(){H.style.setProperty('--mx','50%');H.style.setProperty('--my','45%')});
  }
  function init(){
    var R=document.getElementById('dp');
    if(!R){if(++tries<20)setTimeout(init,500);return}
    head();
    if(R.dataset.ready)return;R.dataset.ready=1;
    var tabs=[].slice.call(R.querySelectorAll('.dp-tab')),strips=[].slice.call(R.querySelectorAll('.dp-strip')),
        panes=[].slice.call(R.querySelectorAll('.dp-pane')),card=R.querySelector('.dp-card'),now=document.getElementById('sd-now');
    var cur=0,paused=false,still=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
    function restart(el,cls){el.classList.remove(cls);void el.offsetWidth;el.classList.add(cls)}
    function show(k,focus){
      cur=(k+tabs.length)%tabs.length;
      tabs.forEach(function(t,i){t.setAttribute('aria-selected',i===cur?'true':'false');t.tabIndex=i===cur?0:-1});
      strips.forEach(function(s,i){if(i===cur)restart(s,'on');else s.classList.remove('on')});
      panes.forEach(function(p,i){
        if(i===cur){p.hidden=false;restart(p,'on')}
        else{p.hidden=true;p.classList.remove('on')}
      });
      if(card)restart(card,'flip');
      if(now){now.textContent='0'+(cur+1)+' '+tabs[cur].title;restart(now,'swap')}
      var bar=tabs[cur].parentNode;if(bar.scrollWidth>bar.clientWidth&&bar.scrollTo)bar.scrollTo({left:tabs[cur].offsetLeft-bar.offsetLeft-8,behavior:'smooth'});
      if(focus)tabs[cur].focus();
    }
    tabs.forEach(function(t,i){
      t.addEventListener('click',function(){show(i)});
      t.addEventListener('keydown',function(e){
        if(e.key==='ArrowRight'||e.key==='ArrowDown'){e.preventDefault();show(cur+1,true)}
        if(e.key==='ArrowLeft'||e.key==='ArrowUp'){e.preventDefault();show(cur-1,true)}
      });
    });
    strips.forEach(function(s,i){
      s.addEventListener('click',function(){show(i)});
      s.querySelector('.dp-prog').addEventListener('animationend',function(){if(i===cur&&!paused&&!still)show(cur+1)});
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
      })},{threshold:.25}).observe(R);
    }else{R.classList.remove('idle')}
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
