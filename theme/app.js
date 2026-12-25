// Hero video: honour reduced motion
(function(){
  var q=window.matchMedia&&window.matchMedia('(prefers-reduced-motion:reduce)'),v=document.querySelector('video.art');
  if(!q||!v)return;
  function sync(){if(q.matches){v.pause()}else{var p=v.play();if(p)p.catch(function(){})}}
  sync();q.addEventListener?q.addEventListener('change',sync):q.addListener(sync);
})();

// Retire the CSS entrance once it finishes
(function(){
  var el=document.getElementById('foot2'),t;
  function done(){clearTimeout(t);if(el)el.removeEventListener('animationend',done);document.documentElement.classList.add('is-entered')}
  if(el)el.addEventListener('animationend',done);t=setTimeout(done,4000);
})();

// Fixed nav: solid background after scrolling
(function(){
  var n=document.getElementById('nav');
  function f(){n.classList.toggle('scrolled',window.scrollY>20)}
  f();addEventListener('scroll',f,{passive:true});
})();

// Fade-up on scroll
(function(){
  var els=document.querySelectorAll('[data-fade]');
  if(!('IntersectionObserver' in window)){els.forEach(function(e){e.classList.add('in')});return}
  var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:.15});
  els.forEach(function(e,i){e.style.transitionDelay=(i%4)*90+'ms';io.observe(e)});
})();

// Feature card 1 bars
(function(){
  var h=[20,33,48,56,51,47,39,31,53,55,60,56,100,92,76,67,62,65,59,70,74,87,83,77],b=document.getElementById('bars');
  h.forEach(function(v,i){var d=document.createElement('i');d.className='bar'+(i===12?' on':'');d.style.height=v+'%';b.appendChild(d)});
})();

// Feature card 3 converging flow canvas
(function(){
  var c=document.getElementById('flow');if(!c)return;
  var bands=[
    {s:[.08,.26],t:[.29,.32],c:'rgba(95,227,161,.4)'},
    {s:[.23,.42],t:[.30,.335],c:'rgba(47,208,134,.55)'},
    {s:[.50,.75],t:[.32,.355],c:'rgba(29,191,115,.7)'},
    {s:[.69,.98],t:[.33,.365],c:'rgba(130,235,180,.35)'},
    {s:[.39,.51],t:[.31,.345],c:'rgba(29,191,115,.95)'}];
  var threads=[[.05,.30,.5],[.20,.315,.45],[.62,.342,.7],[.82,.352,.6],[.97,.36,.5]];
  function draw(){
    var r=c.getBoundingClientRect(),d=window.devicePixelRatio||1,w=r.width,h=r.height;
    c.width=w*d;c.height=h*d;var x=c.getContext('2d');x.setTransform(d,0,0,d,0,0);x.clearRect(0,0,w,h);
    var a=.38,b=.74;
    bands.forEach(function(k){x.beginPath();x.moveTo(0,h*k.s[0]);x.bezierCurveTo(w*a,h*k.s[0],w*b,h*k.t[0],w,h*k.t[0]);
      x.lineTo(w,h*k.t[1]);x.bezierCurveTo(w*b,h*k.t[1],w*a,h*k.s[1],0,h*k.s[1]);x.closePath();x.fillStyle=k.c;x.fill()});
    threads.forEach(function(t){x.beginPath();x.moveTo(0,h*t[0]);x.bezierCurveTo(w*a,h*t[0],w*b,h*t[1],w,h*t[1]);
      x.lineWidth=Math.max(.72,w*.00135);x.strokeStyle='rgba(255,255,255,'+t[2]+')';x.stroke()});
  }
  draw();if('ResizeObserver' in window)new ResizeObserver(draw).observe(c);else addEventListener('resize',draw);
})();

// Fiverr reviews (verbatim from fiverr.com/fizur_bd)
(function(){
  var R=[
    ['melissakaye308','US',5,'A spectacular experience. Mostafizur was so responsive, professional and really knows his stuff! He took all of the stress out of a project that could have been complicated. This project was simple, quick and delivered ahead of schedule.'],
    ['shamitoshami','AE',4.7,'Excellent experience! The delivery was fast, communication was smooth, and the quality exceeded expectations. Highly recommended!'],
    ['josh_rocha1','US',5,'Very pleasant to work with. My project was a bit complex, but Fizur was very cooperative, ensuring that the job was done according to specifications. Results were top notch.'],
    ['stevesimeus','US',5,'Everything went very well. All issues were corrected in the script at a timely manner and understood the assignment. Highly recommend to work with Fizu!!!'],
    ['mdcl1234','US',5,'This is the second time I called him on short notice on a weekend… he was ready when I called and he delivered what I needed with excellent quality within one hour. Highly recommended.'],
    ['twins241','US',5,'Fizur developed a far superior, much more concise formula that was far easier to modify and adjust. He also went above and beyond to complete my project in a short time frame. Very pleased with his work.'],
    ['augustenderlin','US',5,'Will do more business with, very professional, delivered what I wanted.'],
    ['evanborisenko','US',5,'One of the best experiences I\'ve had on Fiver, great work!'],
    ['bexxybooboo','GB',4,'It was nice working with Fizur, he was kind, helpful and very professional. I will consider working with him again for future projects - Thank you !'],
    ['hhcchris','US',5,'Followed order instructions. Great Communication. Prompt Service'],
    ['seahorses93','US',5,'He is very dedicated and determined to help you out with the requests.'],
    ['cheribull88','US',5,'great to work with!']];
  var C={US:'United States',GB:'United Kingdom',AE:'United Arab Emirates'};
  function flag(cc){return cc.replace(/./g,function(ch){return String.fromCodePoint(127397+ch.charCodeAt(0))})}
  function card(r,dup){
    return '<article class="rv-card'+(dup?' dup':'')+'"'+(dup?' aria-hidden="true"':'')+'><div class="rv-top"><div class="rv-av">'+r[0].charAt(0)+'</div><div><div class="rv-name">'+r[0]+'</div><div class="rv-c">'+flag(r[1])+' '+C[r[1]]+'</div></div><div class="rv-st">★ '+r[2].toFixed(1)+'</div></div><p>“'+r[3]+'”</p><div class="rv-src">Verified review on <b>fiverr.</b></div></article>';
  }
  function fill(id,list){document.getElementById(id).innerHTML=list.map(function(r){return card(r)}).join('')+list.map(function(r){return card(r,1)}).join('')}
  fill('rv1',R.slice(0,6));fill('rv2',R.slice(6));
})();

// Process pillars
(function(){
  var P=[
    {l:'Discover',i:['goals','current tools','bottlenecks','ROI'],x:2.8,y:7},
    {l:'Design',i:['workflow map','data flow','integrations','approvals'],x:22.4,y:9.08},
    {l:'Build',i:['n8n workflows','AI agents','testing','QA'],x:41.2,y:11.16},
    {l:'Launch',i:['handover','docs','training','support'],x:61.1,y:13.24}];
  var D=document.getElementById('pdesk'),M=document.getElementById('pmob');if(!D||!M)return;
  P.forEach(function(p,n){
    var items=p.i.map(function(t){return '<div>'+t+'</div>'}).join('');
    D.insertAdjacentHTML('beforeend','<div class="pl" style="left:'+p.x+'vw;bottom:'+p.y+'vw"><div class="p-chip"><span class="p-dot"></span>'+p.l+'</div><div class="p-stem"><div class="p-items">'+items+'</div><div class="p-line"></div></div></div>');
    M.insertAdjacentHTML('beforeend','<div class="pm '+(n%2?'r':'l')+'"><div class="p-chip"><span class="p-dot"></span>'+p.l+'</div><div class="pm-row"><div class="p-line"></div><div class="pm-items">'+items+'</div></div></div>');
  });
})();

// Pricing spotlight border
document.querySelectorAll('.spot').forEach(function(s){
  s.addEventListener('pointermove',function(e){var r=s.getBoundingClientRect();s.style.setProperty('--x',(e.clientX-r.left)+'px');s.style.setProperty('--y',(e.clientY-r.top)+'px')});
  s.addEventListener('pointerleave',function(){s.style.setProperty('--x','-9999px');s.style.setProperty('--y','-9999px')});
});

// CTA HLS video
window.addEventListener('load',function(){
  var v=document.getElementById('ctaVid'),src='https://stream.mux.com/8wrHPCX2dC3msyYU9ObwqNdm00u3ViXvOSHUMRYSEe5Q.m3u8';
  if(!v)return;
  if(window.Hls&&Hls.isSupported()){var h=new Hls();h.loadSource(src);h.attachMedia(v)}
  else if(v.canPlayType('application/vnd.apple.mpegurl')){v.src=src}
});
