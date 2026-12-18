// Day / night toggle
(function(){
  var b=document.getElementById('themeBtn');if(!b)return;
  b.addEventListener('click',function(){
    var r=document.documentElement,n=r.getAttribute('data-theme')==='light'?'dark':'light';
    r.setAttribute('data-theme',n);b.setAttribute('aria-label',n==='light'?'Switch to night mode':'Switch to day mode');
    try{localStorage.setItem('fp-theme',n)}catch(e){}
  });
})();

// Scroll progress bar
(function(){
  var p=document.querySelector('.progress');if(!p)return;
  function f(){var h=document.documentElement.scrollHeight-innerHeight;p.style.transform='scaleX('+(h>0?scrollY/h:0)+')'}
  f();addEventListener('scroll',f,{passive:true});addEventListener('resize',f);
})();

// Stagger delays for in-view animations
(function(){
  document.querySelectorAll('.bar').forEach(function(b,i){b.style.transitionDelay=(i*35)+'ms'});
  document.querySelectorAll('.tag').forEach(function(t,i){t.style.transitionDelay=(500+i*220)+'ms'});
  document.querySelectorAll('.pl,.pm').forEach(function(t,i){t.style.transitionDelay=((i%4)*180)+'ms'});
  document.querySelectorAll('.p-line').forEach(function(t,i){t.style.transitionDelay=(250+(i%4)*180)+'ms'});
  document.querySelectorAll('.pfeat').forEach(function(u){u.querySelectorAll('.ck').forEach(function(c,i){c.style.transitionDelay=(300+i*90)+'ms'})});
})();

// Mark sections / cards as in view
(function(){
  var els=document.querySelectorAll('.f-card,.process,.pricing,#posts-x');
  if(!('IntersectionObserver' in window)){els.forEach(function(e){e.classList.add('inview')});return}
  var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){e.target.classList.add('inview');io.unobserve(e.target)}})},{threshold:.2});
  els.forEach(function(e){io.observe(e)});
})();

// 3D tilt + glare on cards
function fpTilt(root){
  if(window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches)return;
  if(window.matchMedia&&!matchMedia('(hover:hover)').matches)return;
  (root||document).querySelectorAll('.b-card,.f-card,.pcard,.pv').forEach(function(c){
    if(c.dataset.tilt)return;c.dataset.tilt=1;c.classList.add('tilt');
    c.addEventListener('pointermove',function(e){
      var r=c.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height;
      c.style.setProperty('--mx',x*100+'%');c.style.setProperty('--my',y*100+'%');
      c.style.transition='transform .15s ease-out';
      c.style.transform='perspective(900px) rotateX('+((.5-y)*6).toFixed(2)+'deg) rotateY('+((x-.5)*7).toFixed(2)+'deg) translateY(-4px)';
    });
    c.addEventListener('pointerleave',function(){c.style.transition='transform .5s cubic-bezier(.16,1,.3,1)';c.style.transform=''});
  });
}
fpTilt();

// Visual Insights (home page): latest 3 posts with image, category and read time
(function(){
  var g=document.getElementById('posts-x');if(!g||g.getAttribute('data-ssr'))return;
  function txt(h){var d=document.createElement('div');d.innerHTML=h||'';return (d.textContent||'').trim()}
  fetch((window.FP_WP||'https://fizurpro.com')+'/wp-json/wp/v2/posts?per_page=3&_embed').then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(ps){
    if(!ps.length)throw 0;
    g.innerHTML=ps.map(function(p,i){
      var em=p._embedded||{},m=em['wp:featuredmedia']&&em['wp:featuredmedia'][0],
          img=m&&(m.media_details&&m.media_details.sizes&&(m.media_details.sizes.large||m.media_details.sizes.medium_large)||m).source_url||'',
          cat=em['wp:term']&&em['wp:term'][0]&&em['wp:term'][0][0]?em['wp:term'][0][0].name:'Insights',
          title=txt(p.title.rendered),ex=txt(p.excerpt.rendered),
          mins=Math.max(1,Math.round(txt(p.content&&p.content.rendered).split(/\s+/).length/200)),
          dt=new Date(p.date).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
      if(ex.length>(i?110:180))ex=ex.slice(0,i?107:177)+'...';
      var media=img?'<img src="'+img+'" alt="" loading="lazy">':'<div class="pv-art">'+title.charAt(0)+'</div>';
      return '<a class="pv '+(i?'sm':'feat')+'" href="'+(window.fpLink?fpLink(p.link):p.link)+'" style="transition-delay:'+(i*140)+'ms"><div class="pv-media">'+media+'<span class="pv-cat">'+cat+'</span><span class="pv-time">'+mins+' min read</span></div><div class="pv-b"><span class="pv-d">'+dt+'</span><h3>'+title+'</h3><p>'+ex+'</p><span class="more">Read article <i>&rarr;</i></span></div></a>';
    }).join('');
    fpTilt(g);
  }).catch(function(){g.innerHTML='<p class="in-empty">See our latest articles on the <a href="/insights/" style="text-decoration:underline">Insights page</a>.</p>'});
})();

// Footer animations (all pages)
(function(){
  var f=document.querySelector('.site-foot');if(!f)return;
  var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches;
  var css='.site-foot{position:relative;overflow:hidden}'
  +'.site-foot::before{content:"";position:absolute;top:0;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,#4f46e5,#06b6d4,#818cf8,transparent);background-size:200% 100%;animation:sfLine 6s linear infinite}'
  +'.site-foot::after{content:"";position:absolute;width:560px;height:560px;left:-180px;bottom:-340px;border-radius:50%;background:radial-gradient(circle,rgba(79,70,229,.28),rgba(6,182,212,.08) 45%,transparent 68%);filter:blur(18px);pointer-events:none;animation:sfAur 14s ease-in-out infinite alternate}'
  +'html[data-theme=light] .site-foot::after{opacity:.55}'
  +'.sf-in{position:relative;z-index:1}'
  +'.sf-logo img{animation:sfFloat 4.5s ease-in-out infinite}'
  +'.sf-col a{background:linear-gradient(currentColor,currentColor) 0 100%/0 1px no-repeat;transition:color .2s,translate .2s,background-size .35s cubic-bezier(.16,1,.3,1)}'
  +'.sf-col a:hover{background-size:100% 1px}'
  +'.sf-soc a:hover svg{animation:sfWig .55s ease}'
  +'.sf-rv{opacity:0;transform:translateY(22px);transition:opacity .7s ease,transform .8s cubic-bezier(.16,1,.3,1),color .2s,translate .2s,background-size .35s cubic-bezier(.16,1,.3,1),border-color .25s,background-color .25s!important}'
  +'.sf-soc a.sf-rv{transform:scale(.5) rotate(-20deg)}'
  +'.site-foot.inview .sf-rv{opacity:1;transform:none}'
  +'@keyframes sfLine{to{background-position:-200% 0}}'
  +'@keyframes sfAur{0%{transform:translate(0,0) scale(1)}50%{transform:translate(45vw,-40px) scale(1.15)}100%{transform:translate(80vw,10px) scale(.95)}}'
  +'@keyframes sfFloat{50%{transform:translateY(-4px) rotate(-6deg)}}'
  +'@keyframes sfWig{25%{transform:rotate(-14deg) scale(1.15)}60%{transform:rotate(10deg) scale(1.1)}}'
  +'@media (prefers-reduced-motion:reduce){.site-foot::before,.site-foot::after,.sf-logo img{animation:none}}';
  var s=document.createElement('style');s.textContent=css;document.head.appendChild(s);
  if(reduce||!('IntersectionObserver' in window))return;
  var d=0;function rv(el,step){el.classList.add('sf-rv');el.style.transitionDelay=d+'ms';d+=step}
  f.querySelectorAll('.sf-grid > div').forEach(function(col){
    d=Array.prototype.indexOf.call(col.parentNode.children,col)*140;
    var h=col.querySelector('.sf-logo,h4');if(h)rv(h,80);
    var p=col.querySelector('.sf-desc');if(p)rv(p,80);
    col.querySelectorAll('a').forEach(function(a){if(!a.classList.contains('sf-rv')&&!a.classList.contains('sf-logo'))rv(a,70)});
  });
  var b=f.querySelector('.sf-bot');if(b){d=600;rv(b,0)}
  var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){f.classList.add('inview');io.disconnect()}})},{threshold:.15});
  io.observe(f);
})();
