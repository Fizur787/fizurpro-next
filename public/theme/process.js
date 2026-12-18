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
      strips.forEach(function(s,i){s.querySelector('.dp-prog').style.width='';s.classList.toggle('past',i<cur);if(i===cur)restart(s,'on');else s.classList.remove('on')});
      panes.forEach(function(p,i){
        if(i===cur){p.hidden=false;restart(p,'on')}
        else{p.hidden=true;p.classList.remove('on')}
      });
      if(card)restart(card,'flip');
      if(now){now.textContent='0'+(cur+1)+' '+tabs[cur].title;restart(now,'swap')}
      var bar=tabs[cur].parentNode;if(bar.scrollWidth>bar.clientWidth&&bar.scrollTo)bar.scrollTo({left:tabs[cur].offsetLeft-bar.offsetLeft-8,behavior:'smooth'});
      if(focus)tabs[cur].focus();
    }
    // Scroll mode: the player pins on screen and the page scroll moves through the steps.
    var W=document.getElementById('dps'),st=R.querySelector('.dp-stage'),sc=false,stepPx=0,top=0,NAV=84;
    function fit(){
      R.style.zoom='';R.style.top='';W.style.height='';st.style.minHeight='';
      R.classList.add('sc');
      var mx=0;panes.forEach(function(p){panes.forEach(function(q){q.hidden=q!==p});mx=Math.max(mx,st.offsetHeight)});
      panes.forEach(function(q,i){q.hidden=i!==cur});
      st.style.minHeight=mx+'px';
      var avail=innerHeight-NAV-16,h=R.offsetHeight,z=Math.min(1,avail/h);
      sc=z>=.62&&innerHeight>=520;
      if(!sc){R.classList.remove('sc');return}
      if(z<1)R.style.zoom=z;
      var hz=R.getBoundingClientRect().height;
      top=NAV+Math.max(0,(innerHeight-NAV-hz)/2);R.style.top=(top/(z<1?z:1))+'px';
      stepPx=Math.max(240,innerHeight*.55);
      W.style.height=(hz+stepPx*4)+'px';
      onScroll();
    }
    function onScroll(){
      if(!sc)return;
      var p=(top-W.getBoundingClientRect().top)/(stepPx*4);p=Math.max(0,Math.min(.9999,p));
      var k=Math.floor(p*4);if(k!==cur)show(k);
      strips[cur].querySelector('.dp-prog').style.width=((p*4-k)*100)+'%';
    }
    function go(i){
      if(!sc){show(i);return}
      i=Math.max(0,Math.min(3,i));
      window.scrollTo({top:W.getBoundingClientRect().top+scrollY-top+i*stepPx+stepPx*.15,behavior:'smooth'});
    }
    var tick=false;addEventListener('scroll',function(){if(!tick){tick=true;requestAnimationFrame(function(){tick=false;onScroll()})}},{passive:true});
    var rt;addEventListener('resize',function(){clearTimeout(rt);rt=setTimeout(fit,200)});
    addEventListener('load',fit);
    tabs.forEach(function(t,i){
      t.addEventListener('click',function(){go(i)});
      t.addEventListener('keydown',function(e){
        if(e.key==='ArrowRight'||e.key==='ArrowDown'){e.preventDefault();sc?go(cur+1):show(cur+1,true)}
        if(e.key==='ArrowLeft'||e.key==='ArrowUp'){e.preventDefault();sc?go(cur-1):show(cur-1,true)}
      });
    });
    strips.forEach(function(s,i){
      s.addEventListener('click',function(){go(i)});
      s.querySelector('.dp-prog').addEventListener('animationend',function(){if(!sc&&i===cur&&!paused&&!still)show(cur+1)});
    });
    R.querySelector('.dp-prev').addEventListener('click',function(){go(cur-1)});
    R.querySelector('.dp-next').addEventListener('click',function(){go(cur+1)});
    // the demo card tilts a little toward the mouse
    if(matchMedia('(pointer:fine)').matches&&!still){
      card.addEventListener('pointermove',function(e){var r=card.getBoundingClientRect();card.style.setProperty('--ry',((e.clientX-r.left)/r.width-.5)*5+'deg');card.style.setProperty('--rx',(.5-(e.clientY-r.top)/r.height)*4+'deg')});
      card.addEventListener('pointerleave',function(){card.style.setProperty('--rx','0deg');card.style.setProperty('--ry','0deg')});
    }
    var pb=R.querySelector('.dp-play');
    function setPause(v){paused=v;R.classList.toggle('paused',v);pb.setAttribute('aria-label',v?'Play demo':'Pause demo')}
    pb.addEventListener('click',function(){setPause(!paused)});
    if(still)setPause(true);
    // only play while the player is on screen, and start step 1 fresh when first seen
    R.classList.add('idle');var seen=false;
    if('IntersectionObserver' in window){
      new IntersectionObserver(function(es){es.forEach(function(e){
        R.classList.toggle('idle',!e.isIntersecting);
        if(e.isIntersecting&&!seen){seen=true;if(!sc)show(0)}
      })},{threshold:.25}).observe(R);
    }else{R.classList.remove('idle')}
    fit();
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
