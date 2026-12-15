// Insights page: first page is rendered by WordPress (SEO); filters + load more via REST
(function(){
  var g=document.getElementById('insGrid'),bar=document.getElementById('insCats'),more=document.getElementById('insMore'),page=1,cat=0;
  if(!g)return;
  function txt(h){var d=document.createElement('div');d.innerHTML=h||'';return (d.textContent||'').trim()}
  function card(p){
    var em=p._embedded||{},m=em['wp:featuredmedia']&&em['wp:featuredmedia'][0],
        img=m&&(m.media_details&&m.media_details.sizes&&(m.media_details.sizes.large||m.media_details.sizes.medium_large)||m).source_url||'',
        c=em['wp:term']&&em['wp:term'][0]&&em['wp:term'][0][0]?em['wp:term'][0][0].name:'Insights',
        t=txt(p.title.rendered),ex=txt(p.excerpt.rendered),
        mins=Math.max(1,Math.round(txt(p.content&&p.content.rendered).split(/\s+/).length/200)),
        dt=new Date(p.date).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
    if(ex.length>130)ex=ex.slice(0,127)+'...';
    var media=img?'<img src="'+img+'" alt="" loading="lazy">':'<div class="pv-art">'+t.charAt(0)+'</div>';
    return '<a class="pv" href="'+(window.fpLink?fpLink(p.link):p.link)+'"><div class="pv-media">'+media+'<span class="pv-cat">'+c+'</span><span class="pv-time">'+mins+' min read</span></div><div class="pv-b"><span class="pv-d">'+dt+'</span><h3>'+t+'</h3><p>'+ex+'</p><span class="more">Read article <i>&rarr;</i></span></div></a>';
  }
  function load(reset){
    if(reset){page=1;g.innerHTML='<div class="pv-skel"></div><div class="pv-skel"></div><div class="pv-skel"></div>'}
    more.hidden=true;var total=1;
    fetch((window.FP_WP||'https://fizurpro.com')+'/wp-json/wp/v2/posts?per_page=9&_embed&page='+page+(cat?'&categories='+cat:'')).then(function(r){
      total=+r.headers.get('X-WP-TotalPages')||1;if(!r.ok)throw 0;return r.json();
    }).then(function(ps){
      var h=ps.map(card).join('');
      if(reset)g.innerHTML=h||'<p class="in-empty">No articles in this category yet.</p>';else g.insertAdjacentHTML('beforeend',h);
      g.classList.add('inview');more.hidden=page>=total;
      if(window.fpTilt)fpTilt(g);
    }).catch(function(){if(reset)g.innerHTML='<p class="in-empty">Could not load articles right now.</p>'});
  }
  more.addEventListener('click',function(){page++;load(false)});
  if(bar){
    fetch((window.FP_WP||'https://fizurpro.com')+'/wp-json/wp/v2/categories?hide_empty=true&per_page=20').then(function(r){return r.json()}).then(function(cs){
      bar.innerHTML='<button class="ins-chip on" data-c="0">All</button>'+cs.filter(function(c){return c.count}).map(function(c){return '<button class="ins-chip" data-c="'+c.id+'">'+txt(c.name)+'<small>'+c.count+'</small></button>'}).join('');
    }).catch(function(){});
    bar.addEventListener('click',function(e){
      var b=e.target.closest('.ins-chip');if(!b)return;
      bar.querySelectorAll('.ins-chip').forEach(function(x){x.classList.toggle('on',x===b)});
      cat=+b.getAttribute('data-c');load(true);
    });
  }
  if(g.getAttribute('data-ssr')){g.classList.add('inview');more.hidden=(+g.getAttribute('data-total')||1)<=1}else{load(true)}
})();
