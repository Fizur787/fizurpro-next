// FizurPro AI chat — talks to /wp-json/fzv2/v1/chat (Groq key stays on the server)
(function(){
  var C=window.FZCHAT||{};if(!C.rest||document.getElementById('fzai'))return;
  var KEY='fzai_hist',hist=[],busy=false,sid;
  try{hist=JSON.parse(sessionStorage.getItem(KEY)||'[]')}catch(e){hist=[]}
  try{sid=sessionStorage.getItem('fzai_sid')}catch(e){}
  if(!sid){sid=Math.random().toString(36).slice(2)+Date.now().toString(36);try{sessionStorage.setItem('fzai_sid',sid)}catch(e){}}
  var greet="Hi! I'm FizurPro's AI assistant. Tell me what eats your team's time — leads, follow-ups, reports, data entry — and I'll suggest how to automate it.";

  var btn=document.createElement('button');btn.id='fzai-btn';btn.type='button';
  btn.setAttribute('aria-expanded','false');btn.setAttribute('aria-controls','fzai');
  btn.innerHTML='<span class="fzai-spark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2l2.2 6.3L20.5 10l-6.3 2.2L12 18.5l-2.2-6.3L3.5 10l6.3-1.7z"/></svg></span><span>Ask</span>';
  var p=document.createElement('div');p.id='fzai';p.setAttribute('role','dialog');p.setAttribute('aria-label','FizurPro AI chat');
  p.innerHTML='<div class="fzai-h"><img src="'+(C.logo||'')+'" alt=""><div><b>FizurPro AI</b><small><i></i>Online · replies in seconds</small></div><button type="button" class="fzai-x" aria-label="Close chat">&times;</button></div>'
    +'<div class="fzai-body" aria-live="polite"></div><div class="fzai-chips"></div>'
    +'<form class="fzai-f"><input type="text" maxlength="1000" placeholder="Type your question…" autocomplete="off" aria-label="Your message"><button type="submit" aria-label="Send"><svg viewBox="0 0 24 24"><path d="M3 11.5 21 3l-8.5 18-2-7.5z"/></svg></button></form>'
    +'<p class="fzai-note">AI can make mistakes. Don\'t share passwords. <a href="'+C.calendly+'" target="_blank" rel="noopener">Book a call</a></p>';
  document.body.appendChild(btn);document.body.appendChild(p);
  var body=p.querySelector('.fzai-body'),form=p.querySelector('.fzai-f'),inp=form.querySelector('input'),chips=p.querySelector('.fzai-chips');

  function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
  function fmt(t){
    t=esc(t).replace(/\*\*(.+?)\*\*/g,'<b>$1</b>');
    t=t.replace(/(https?:\/\/[^\s<]+[^\s<.,;:!?)])/g,'<a href="$1" target="_blank" rel="noopener">$1</a>');
    t=t.replace(/(^|[\s(])([\w.+-]+@[\w-]+\.[\w.-]+\w)/g,'$1<a href="mailto:$2">$2</a>');
    return t.replace(/\n/g,'<br>');
  }
  function add(role,text,save){
    var d=document.createElement('div');d.className='fzai-m '+(role==='user'?'u':'a');d.innerHTML=fmt(text);
    body.appendChild(d);body.scrollTop=body.scrollHeight;
    if(save){hist.push({role:role,content:text});try{sessionStorage.setItem(KEY,JSON.stringify(hist.slice(-30)))}catch(e){}}
  }
  function render(){body.innerHTML='';add('assistant',greet,false);hist.forEach(function(m){add(m.role,m.content,false)});chips.hidden=hist.length>0}
  var CH=['Automate my lead follow-up','What can you build with n8n?','How does pricing work?','Book a call'];
  chips.innerHTML=CH.map(function(c){return '<button type="button">'+c+'</button>'}).join('');
  chips.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;if(b.textContent==='Book a call'){if(window.fpEv)fpEv('book_consultation',{link_location:'chat',page_path:location.pathname});window.open(C.calendly,'_blank','noopener');return}send(b.textContent)});
  function typing(on){
    var t=body.querySelector('.fzai-typing');
    if(on&&!t){t=document.createElement('div');t.className='fzai-m a fzai-typing';t.innerHTML='<span></span><span></span><span></span>';body.appendChild(t);body.scrollTop=body.scrollHeight}
    else if(!on&&t){t.parentNode.removeChild(t)}
  }
  function send(text){
    text=(text||'').trim();if(!text||busy)return;busy=true;chips.hidden=true;
    if(!hist.length&&window.fpEv)fpEv('chat_start',{page_path:location.pathname});
    add('user',text,true);inp.value='';typing(true);
    fetch(C.rest,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({messages:hist.slice(-12),sid:sid})})
      .then(function(r){return r.json()})
      .then(function(d){typing(false);add('assistant',(d&&d.reply)||'Sorry, something went wrong. You can email aipro@fizur.tech.',true)})
      .catch(function(){typing(false);add('assistant','Connection problem. Please try again, or email aipro@fizur.tech.',false)})
      .then(function(){busy=false;inp.focus()});
  }
  form.addEventListener('submit',function(e){e.preventDefault();send(inp.value)});
  function open(o){
    p.classList.toggle('open',o);btn.classList.toggle('on',o);btn.setAttribute('aria-expanded',o?'true':'false');
    if(o){if(!body.childElementCount)render();setTimeout(function(){inp.focus()},60)}
  }
  btn.addEventListener('click',function(){open(!p.classList.contains('open'))});
  p.querySelector('.fzai-x').addEventListener('click',function(){open(false);btn.focus()});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&p.classList.contains('open'))open(false)});
})();
