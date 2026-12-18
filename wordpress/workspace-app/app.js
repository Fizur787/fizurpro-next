(function(){
var C=window.FPW,S=C.stages,app=document.getElementById('app'),md=document.getElementById('md'),ws=null,cache={},curRec=null,curKind='home';
var LEADST=['new','contacted'],OPPST=['qualified','proposal','won','lost'];
var P={opp:'M3 18h18v2H3zM3 7l4.5 4L12 4l4.5 7L21 7l-2 9H5z',lead:'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z',acc:'M4 21V3h10v4h6v14h-6v-4h-4v4zM7 6v2h2V6zm4 0v2h2V6zM7 10v2h2v-2zm4 0v2h2v-2zm5 1v2h2v-2zM7 14v2h2v-2zm9 0v2h2v-2z',task:'M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z',note:'M5 3h10l4 4v14H5zm3 8v2h8v-2zm0 4v2h8v-2z',call:'M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25c1.1.37 2.3.57 3.6.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z',perf:'M4 19h16v2H4zM6 10h3v7H6zm5-5h3v12h-3zm5 7h3v5h-3z',ast:'M9 21h6v-1H9zm3-19a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z',rec:'M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm1 4v4.6l3.2 1.9-.8 1.3L11 13.4V8z'};
var CHK='<svg viewBox="0 0 24 24"><path d="'+P.task+'"/></svg>',PEN='<svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.8 9.94l-3.75-3.75zM20.7 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75z"/></svg>';
function ico(k,sz){return '<span class="ico '+k+(sz?' '+sz:'')+'"><svg viewBox="0 0 24 24"><path d="'+P[k]+'"/></svg></span>'}
function e(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function isOpp(r){return OPPST.indexOf(r.stage)>=0}
function kind(r){return isOpp(r)?'opp':'lead'}
function lbl(r){return isOpp(r)?'Opportunity':'Lead'}
function api(p,o){o=o||{};o.headers={'X-WP-Nonce':C.nonce,'Content-Type':'application/json'};o.credentials='same-origin';if(o.body&&typeof o.body!=='string')o.body=JSON.stringify(o.body);
 return fetch(C.api+p,o).then(function(r){return r.json().catch(function(){return null}).then(function(j){if(!r.ok)throw new Error(j&&j.message||'Something went wrong. Please try again.');return j})})}
function cur(){return (ws&&ws.currency)||'USD'}
function money(n,c){try{return new Intl.NumberFormat(undefined,{style:'currency',currency:cur(),maximumFractionDigits:c?1:0,notation:c?'compact':'standard'}).format(+n||0)}catch(x){return '$'+Math.round(+n||0)}}
function day(d){if(!d)return '';var t=new Date(String(d).replace(' ','T'));return isNaN(t)?d:t.toLocaleDateString(undefined,{day:'numeric',month:'short',year:'numeric'})}
function td(){var d=new Date();return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2)}
function late(t){return t.due_date&&!+t.done&&t.due_date<td()}
function toast(m,bad){var t=document.getElementById('toast');t.innerHTML='<div class="toast'+(bad?' err':'')+'">'+(bad?'':CHK.replace('<svg','<svg width="16" height="16" fill="#fff"'))+e(m)+'</div>';clearTimeout(toast.t);toast.t=setTimeout(function(){t.innerHTML=''},3000)}
function fail(x){app.innerHTML='<div class="card"><div class="empty"><b>We couldn\'t load this page.</b>'+e(x.message)+'</div></div>'}
function setTab(t){curKind=t;[].forEach.call(document.querySelectorAll('.t'),function(a){a.classList.toggle('on',a.getAttribute('data-t')===t)});[].forEach.call(document.querySelectorAll('.rail a'),function(a){a.classList.toggle('on',a.getAttribute('data-t')===t)})}
function ill(k,h,p,b){return '<div class="empty big"><div class="ill">'+ico(k,'lg')+'</div><h3>'+h+'</h3><p>'+p+'</p>'+(b?'<button class="btn brand" data-act="'+b[0]+'">'+b[1]+'</button>':'')+'</div>'}
function mini(k,rs){var q=k==='leads'?'Leads':'Opportunities';return '<section class="card"><div class="ch">'+ico(k==='leads'?'lead':'opp')+'<h2>My '+q+'</h2><input class="cs" data-cs="'+k+'" type="search" placeholder="Search '+q.toLowerCase()+'..."><button class="btn" data-act="'+(k==='leads'?'new':'newopp')+'">New</button></div><div class="cb"><ul class="lst" data-csl="'+k+'">'+(rs.length?rs.slice(0,5).map(function(r){return '<li data-n="'+e((r.name+' '+r.company).toLowerCase())+'">'+ico(kind(r),'sm')+'<div class="grow"><a href="#r/'+r.id+'">'+e(r.name)+'</a><div class="muted">'+e(r.company||'')+' · '+e(S[r.stage])+'</div></div></li>'}).join(''):'')+'</ul>'+(rs.length?'':k==='leads'?ill('lead','Focus on the right leads','Add leads here and see who needs you next.',['new','Add a Lead']):ill('opp','Opportunities are knocking','Turn a lead into a deal to track it here.',['newopp','Add an Opportunity']))+'</div><div class="cf"><a href="#'+(k==='leads'?'leads':'opps')+'">View Report</a><span class="muted">As of Today at '+new Date().toLocaleTimeString(undefined,{hour:'numeric',minute:'2-digit'})+' ↻</span></div></section>'}
function sh(id){return document.getElementById(id)}
sh('mb').textContent=(C.name||'?').charAt(0).toUpperCase();sh('mnm').textContent=C.name;sh('me').textContent=C.email;
sh('mo').href=C.logout;sh('mp').href=C.pass;sh('mh').href=C.home;sh('wh').href='#home';
function menuBtn(b,m){sh(b).onclick=function(ev){ev.stopPropagation();var on=!sh(m).classList.contains('on');closeMenus();sh(m).classList.toggle('on',on)}}
function closeMenus(){['mn','wm'].forEach(function(m){sh(m).classList.remove('on')});var p=document.querySelector('.pop');if(p)p.remove()}
menuBtn('mb','mn');menuBtn('wb','wm');sh('ms').onclick=settings;if(sh('ms2'))sh('ms2').onclick=settings;
sh('sf').onsubmit=function(ev){ev.preventDefault();var q=sh('sq').value.trim();if(q)location.hash='#search?q='+encodeURIComponent(q)};

/* ----- Home ----- */
function pHome(){setTab('home');return Promise.all([api('/home'),api('/leads')]).then(function(x){var h=x[0],all=x[1];all.forEach(function(r){cache[r.id]=r});ws=h.workspace;document.title='Home | '+(ws.name||'FizurPro CRM');
 var goal=+ws.goal||0;
 var al=h.alerts.map(function(a){var link='<a href="#r/'+a.lead_id+'">'+e(a.name)+'</a>',t;
  if(a.k==='task'){t='The task '+(+a.lead_id?link:'<a href="#tasks">'+e(a.name)+'</a>')+' is overdue. It was due '+day(a.d)+'.';return '<div class="ast-i">'+ico('task','sm')+'<div>'+t+'</div></div>'}
  if(a.k==='closing')return '<div class="ast-i">'+ico('opp','sm')+'<div>'+link+' is due to close on '+day(a.d)+'.</div></div>';
  return '<div class="ast-i">'+ico('rec','sm')+'<div>'+link+' hasn\'t had any activity for 7 days.</div></div>'}).join('');
 var sg=JSON.parse(localStorage.fpwSg||'[]'),cards=[['sg1','Add your first lead','Keep every new enquiry in one place.','new'],['sg2','Create your first deal','Track what a customer could buy and when.','newopp'],['sg3','Set your quarterly goal','See how close you are on the Home page.','goal']].filter(function(c){return sg.indexOf(c[0])<0});
 app.innerHTML=(cards.length?'<section class="wel"><div class="welh"><div><h2>Welcome, '+e((C.name||'').split(' ')[0])+'</h2><p>Check out these suggestions to kick off your day.</p></div></div><div class="sgs">'+cards.map(function(c){return '<div class="sg"><span class="hat">'+ico('ast','sm')+'</span><div class="grow"><b data-act="'+c[3]+'">'+c[1]+'</b><p>'+c[2]+'</p></div><button class="x" data-sg="'+c[0]+'" aria-label="Dismiss">×</button></div>'}).join('')+'</div></section>':'')+'<div class="grid2">'+mini('leads',all.filter(function(r){return !isOpp(r)}))+mini('opps',all.filter(isOpp))+'</div><div class="home"><div>'+
 '<section class="card"><div class="ch">'+ico('perf')+'<h2>Quarterly Performance</h2><span class="muted">As of Today '+new Date().toLocaleTimeString(undefined,{hour:'numeric',minute:'2-digit'})+'</span></div><div class="cb">'+
 '<div class="qp"><div><span>Closed</span><b>'+money(h.closed)+'</b></div><div><span>Open (&gt;70%)</span><b>'+money(h.hot)+'</b></div><div><span>Goal</span><b>'+(goal?money(goal):'--')+'</b><button class="ib" data-act="goal" title="Edit goal">'+PEN+'</button></div></div>'+chart(h,goal)+'</div></section>'+
 '<section class="card"><div class="ch">'+ico('opp')+'<h2>Key Deals - Recent Opportunities</h2></div>'+
 (h.deals.length?'<table class="dt"><thead><tr><th>Opportunity Name</th><th>Account Name</th><th>Stage</th><th>Close Date</th><th style="text-align:right">Amount</th></tr></thead><tbody>'+h.deals.map(function(d){return '<tr><td><a href="#r/'+d.id+'">'+e(d.name)+'</a></td><td>'+e(d.company)+'</td><td>'+e(S[d.stage])+'</td><td>'+day(d.close_date)+'</td><td style="text-align:right">'+money(d.amount)+'</td></tr>'}).join('')+'</tbody></table>':'<div class="empty">No open opportunities yet.</div>')+
 '<div class="cf"><a href="#opps">View All Key Deals</a></div></section></div><div>'+
 '<section class="card"><div class="ch">'+ico('ast')+'<h2>Assistant</h2></div><div class="cb">'+(al||'<div class="empty"><b>Nothing needs your attention right now.</b>Check back later.</div>')+'</div></section>'+
 '<section class="card"><div class="ch">'+ico('task')+'<h2>Today\'s Tasks</h2><button class="btn" data-act="newtask">New</button></div><div class="cb">'+(h.tasks.length?'<ul class="lst">'+h.tasks.map(taskLi).join('')+'</ul>':'<div class="empty"><b>Nothing due today.</b>Be a go-getter and add a task.</div>')+'</div><div class="cf"><a href="#tasks">View All</a></div></section>'+
 '<section class="card"><div class="ch">'+ico('rec')+'<h2>Recent Records</h2></div><div class="cb">'+(h.recent.length?'<ul class="lst">'+h.recent.map(function(r){return '<li>'+ico(kind(r),'sm')+'<div class="grow"><a href="#r/'+r.id+'">'+e(r.name)+'</a><div class="muted">'+lbl(r)+'</div></div></li>'}).join('')+'</ul>':'<div class="empty">No records yet.</div>')+'</div></section>'+
 '</div></div>'})}
function chart(h,goal){var W=680,H=230,L=60,R=16,T=12,B=26,qs=new Date(h.qs+'T00:00:00'),qe=new Date(h.qe+'T23:59:59'),now=new Date(),span=qe-qs;
 function x(d){return L+(W-L-R)*Math.min(1,Math.max(0,(d-qs)/span))}
 var cum=0,pts=[[x(qs),0]];h.wonlist.forEach(function(w){var d=new Date(w.close_date+'T12:00:00');pts.push([x(d),cum]);cum+=+w.amount;pts.push([x(d),cum])});pts.push([x(now),cum]);
 var top=Math.max(goal,cum+(+h.hot),1)*1.1,p=Math.pow(10,Math.floor(Math.log10(top))),max=Math.ceil(top/(p/4))*(p/4);
 function y(v){return T+(H-T-B)*(1-v/max)}
 var g='';for(var i=0;i<=4;i++){var v=max*i/4;g+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+y(v)+'" y2="'+y(v)+'" stroke="#e5e5e5"/><text x="'+(L-8)+'" y="'+(y(v)+4)+'" text-anchor="end">'+money(v,1)+'</text>'}
 for(var m=0;m<3;m++){var d=new Date(qs.getFullYear(),qs.getMonth()+m,1);g+='<text x="'+x(d)+'" y="'+(H-6)+'" text-anchor="'+(m?'middle':'start')+'">'+d.toLocaleDateString(undefined,{month:'short'})+'</text>'}
 var line=function(a,c,dash){return '<polyline fill="none" stroke="'+c+'" stroke-width="2.5" '+(dash?'stroke-dasharray="6 4" ':'')+'points="'+a.map(function(q){return q[0].toFixed(1)+','+y(q[1]).toFixed(1)}).join(' ')+'"/>'};
 g+=(goal?line([[L,goal],[W-R,goal]],'#fe9339'):'')+line([[x(now),cum],[W-R,cum+(+h.hot)]],'#4bc076',1)+line(pts,'#0b5cab');
 return '<svg class="chart" viewBox="0 0 '+W+' '+H+'" role="img" aria-label="Quarterly performance chart">'+g+'</svg><div class="lgd"><span><i style="background:#fe9339"></i>Goal</span><span><i style="background:#0b5cab"></i>Closed</span><span><i style="background:#4bc076"></i>Closed + Open (&gt;70%)</span></div>'}
function taskLi(t){return '<li><input class="chk" type="checkbox" data-task="'+t.id+'" '+(+t.done?'checked':'')+' aria-label="Mark complete"><div class="grow"><span class="'+(+t.done?'dn':'')+'">'+e(t.title)+'</span><div class="muted">'+(t.lead_name?'<a href="#r/'+t.lead_id+'">'+e(t.lead_name)+'</a> · ':'')+(t.due_date?'<span class="'+(late(t)?'late':'')+'">'+day(t.due_date)+'</span>':'No due date')+'</div></div></li>'}

/* ----- List views ----- */
function pList(k,q){setTab(k==='search'?'':k);return api('/leads'+(q?'?q='+encodeURIComponent(q):'')).then(function(all){all.forEach(function(r){cache[r.id]=r});
 var rows=k==='leads'?all.filter(function(r){return !isOpp(r)}):k==='opps'?all.filter(isOpp):all,kb=k==='opps'&&localStorage.fpwView==='kanban';
 var obj=k==='leads'?'Leads':k==='opps'?'Opportunities':'Search Results',ttl=k==='leads'?'All Open Leads':k==='opps'?'All Opportunities':'"'+e(q)+'"',ic=k==='leads'?'lead':k==='opps'?'opp':'rec';
 document.title=obj+' | FizurPro CRM';
 app.innerHTML='<div class="ph"><div class="phr">'+ico(ic,'lg')+'<div class="pht"><span class="muted">'+obj+'</span><h1>'+ttl+(k==='search'?'':'<i></i>')+'</h1></div>'+(k==='search'?'':'<button class="cbn" title="Pin list">📌</button>')+'<div class="sp"></div>'+(k==='search'?'':'<div class="bgp"><button class="btn" data-act="new">New</button></div>')+'</div>'+
 '<div class="phr meta"><span class="muted" id="cnt"></span><div class="sp"></div><input class="lf" id="lf" type="search" placeholder="Search this list...">'+
 (k==='opps'?'<div class="bgp"><button class="btn'+(kb?'':' on')+'" data-view="table" title="Table">☰</button><button class="btn'+(kb?' on':'')+'" data-view="kanban" title="Kanban">▥</button></div>':'')+
 '<button class="cbn" data-act="refresh" title="Refresh">↻</button></div></div><div class="lv" id="lv"></div>';
 var draw=function(){var f=sh('lf').value.toLowerCase(),rs=rows.filter(function(r){return !f||(r.name+' '+r.company+' '+r.email).toLowerCase().indexOf(f)>=0});
  sh('cnt').textContent=rs.length+' item'+(rs.length===1?'':'s')+' • Sorted by Last Modified Date • Updated a few seconds ago';
  sh('lv').innerHTML=kb?board(rs):table(k,rs);if(kb)dnd()};
 sh('lf').oninput=draw;draw()})}
function table(k,rs){if(!rs.length)return k==='leads'?ill('lead','Focus on the right leads','Add your leads here and work the ones that matter most.',['new','Add a Lead']):k==='opps'?ill('opp','Opportunities are knocking','Track deals from first call to closed won.',['newopp','Add an Opportunity']):'<div class="nod">No items to display.</div>';
 var cols=k==='leads'?[['Name',function(r){return '<a href="#r/'+r.id+'">'+e(r.name)+'</a>'}],['Company',function(r){return e(r.company)}],['Email',function(r){return r.email?'<a href="mailto:'+e(r.email)+'">'+e(r.email)+'</a>':''}],['Phone',function(r){return e(r.phone)}],['Lead Status',function(r){return e(S[r.stage])}],['Lead Source',function(r){return e(r.source)}]]:
 k==='opps'?[['Opportunity Name',function(r){return '<a href="#r/'+r.id+'">'+e(r.name)+'</a>'}],['Account Name',function(r){return e(r.company)}],['Amount',function(r){return money(r.amount)}],['Close Date',function(r){return day(r.close_date)}],['Stage',function(r){return e(S[r.stage])}]]:
 [['Name',function(r){return '<a href="#r/'+r.id+'">'+e(r.name)+'</a>'}],['Type',lbl],['Account Name',function(r){return e(r.company)}],['Stage / Status',function(r){return e(S[r.stage])}]];
 return '<table class="dt"><thead><tr><th class="rn"></th><th class="cx"><input type="checkbox" class="chk" aria-label="Select all" data-all></th>'+cols.map(function(c){return '<th>'+c[0]+'</th>'}).join('')+'<th class="ra"></th></tr></thead><tbody>'+
 rs.map(function(r,i){return '<tr><td class="rn">'+(i+1)+'</td><td class="cx"><input type="checkbox" class="chk" aria-label="Select row"></td>'+cols.map(function(c){return '<td>'+c[1](r)+'</td>'}).join('')+'<td class="ra"><button class="rm" data-rowmenu="'+r.id+'" aria-label="Show actions"><i></i></button></td></tr>'}).join('')+'</tbody></table>'}
function board(rs){return '<div class="board">'+OPPST.map(function(s){var c=rs.filter(function(r){return r.stage===s}),tot=c.reduce(function(a,r){return a+(+r.amount||0)},0);
 return '<div class="kc" data-col="'+s+'"><div class="kh"><b>'+e(S[s])+' ('+c.length+')</b><span>'+money(tot)+'</span></div>'+c.map(function(r){return '<div class="kcard" draggable="true" data-id="'+r.id+'"><a href="#r/'+r.id+'">'+e(r.name)+'</a><dl><dt>Account</dt><dd>'+e(r.company)+'</dd><dt>Amount</dt><dd>'+money(r.amount)+'</dd><dt>Close</dt><dd>'+day(r.close_date)+'</dd></dl></div>'}).join('')+'</div>'}).join('')+'</div>'}
function dnd(){var drag=null;[].forEach.call(document.querySelectorAll('.kcard'),function(c){c.ondragstart=function(ev){drag=c.getAttribute('data-id');ev.dataTransfer.setData('text/plain',drag)}});
 [].forEach.call(document.querySelectorAll('.kc'),function(col){col.ondragover=function(ev){ev.preventDefault();col.classList.add('over')};col.ondragleave=function(){col.classList.remove('over')};
  col.ondrop=function(ev){ev.preventDefault();col.classList.remove('over');var s=col.getAttribute('data-col');if(drag&&cache[drag]&&cache[drag].stage!==s)setStage(cache[drag],s).then(route).catch(err)}})}
function setStage(r,s,extra){var b=extra||{};b.stage=s;return api('/leads/'+r.id,{method:'POST',body:b}).then(function(){toast('Stage changed to '+S[s]+'.')})}

function pAccounts(){setTab('accounts');return api('/leads').then(function(all){var m={};all.forEach(function(r){var c=(r.company||'').trim();if(!c)return;var a=m[c]||(m[c]={n:0,open:0,won:0});a.n++;if(r.stage==='won')a.won+=+r.amount||0;else if(r.stage==='qualified'||r.stage==='proposal')a.open+=+r.amount||0});
 var ks=Object.keys(m).sort();document.title='Accounts | FizurPro CRM';
 app.innerHTML='<div class="ph"><div class="phr">'+ico('acc','lg')+'<div class="pht"><span class="muted">Accounts</span><h1>All Accounts<i></i></h1></div></div><div class="phr meta"><span class="muted">'+ks.length+' items · Accounts are made from the company on your leads and opportunities</span></div></div><div class="lv">'+
 (ks.length?'<table class="dt"><thead><tr><th class="rn"></th><th>Account Name</th><th>Records</th><th>Open Pipeline</th><th>Closed Won</th></tr></thead><tbody>'+ks.map(function(c,i){var a=m[c];return '<tr><td class="rn">'+(i+1)+'</td><td><a href="#search?q='+encodeURIComponent(c)+'">'+e(c)+'</a></td><td>'+a.n+'</td><td>'+money(a.open)+'</td><td>'+money(a.won)+'</td></tr>'}).join('')+'</tbody></table>':'<div class="nod">No items to display.</div>')+'</div>'})}

function pTasks(){setTab('tasks');return api('/tasks').then(function(rs){document.title='Tasks | FizurPro CRM';
 app.innerHTML='<div class="ph"><div class="phr">'+ico('task','lg')+'<div class="pht"><span class="muted">Tasks</span><h1>My Tasks<i></i></h1></div><div class="sp"></div><div class="bgp"><button class="btn" data-act="newtask">New Task</button></div></div><div class="phr meta"><span class="muted">'+rs.length+' items · Sorted by Due Date</span><div class="sp"></div><button class="btn" data-act="refresh" title="Refresh">↻</button></div></div><div class="lv">'+
 (rs.length?'<table class="dt"><thead><tr><th class="rn"></th><th class="cx"></th><th>Subject</th><th>Related To</th><th>Due Date</th><th>Status</th><th class="ra"></th></tr></thead><tbody>'+rs.map(function(t,i){return '<tr><td class="rn">'+(i+1)+'</td><td class="cx"><input type="checkbox" class="chk" data-task="'+t.id+'" '+(+t.done?'checked':'')+' aria-label="Mark complete"></td><td class="'+(+t.done?'dn':'')+'">'+e(t.title)+'</td><td>'+(t.lead_name?'<a href="#r/'+t.lead_id+'">'+e(t.lead_name)+'</a>':'')+'</td><td class="'+(late(t)?'late':'')+'">'+day(t.due_date)+'</td><td>'+(+t.done?'Completed':'Open')+'</td><td class="ra"><button class="rm" data-taskmenu="'+t.id+'" aria-label="Show actions"><i></i></button></td></tr>'}).join('')+'</tbody></table>':'<div class="nod">No items to display.</div>')+'</div>'})}

/* ----- Record page ----- */
function pRecord(id){return api('/leads/'+id).then(function(l){cache[l.id]=l;curRec=l;var opp=isOpp(l),L=lbl(l);setTab(opp?'opps':'leads');document.title=l.name+' | '+L;
 var steps=opp?[['qualified','Qualification'],['proposal','Proposal'],['closed',l.stage==='won'?'Closed Won':l.stage==='lost'?'Closed Lost':'Closed']]:[['new','New'],['contacted','Working'],['conv','Converted']];
 var ci=opp?(l.stage==='qualified'?0:l.stage==='proposal'?1:2):(l.stage==='new'?0:1),fin=opp&&ci===2;
 var hf=opp?[['Account Name',e(l.company)],['Close Date',day(l.close_date)],['Amount',money(l.amount)],['Stage',e(S[l.stage])]]:[['Company',e(l.company)],['Email',l.email?'<a href="mailto:'+e(l.email)+'">'+e(l.email)+'</a>':''],['Phone',e(l.phone)],['Lead Status',e(S[l.stage])]];
 var fld=function(a,b,ro){return '<div class="fd"><span>'+a+'</span><div><span>'+(b||'&nbsp;')+'</span>'+(ro?'':'<button class="ib" data-act="edit" title="Edit '+a+'">'+PEN+'</button>')+'</div></div>'};
 var open=l.tasks.filter(function(t){return !+t.done}),past=l.tasks.filter(function(t){return +t.done}).map(function(t){return {k:'task',t:t,d:t.due_date||t.created_at}}).concat(l.notes.map(function(n){return {k:/^Call: /.test(n.body)?'call':'note',n:n,d:n.created_at}})).sort(function(a,b){return String(b.d).localeCompare(String(a.d))});
 app.innerHTML='<div class="card hl"><div class="phr">'+ico(kind(l),'lg')+'<div class="pht"><span class="muted">'+L+'</span><h1>'+e(l.name)+'</h1></div><div class="sp"></div><div class="bgp">'+(opp?'':'<button class="btn" data-act="convert">Convert</button>')+'<button class="btn" data-act="edit">Edit</button><button class="btn" data-act="del">Delete</button></div></div>'+
 '<div class="hf">'+hf.map(function(f){return '<div><span>'+f[0]+'</span><div>'+(f[1]||'&nbsp;')+'</div></div>'}).join('')+'</div></div>'+
 '<div class="card pathc"><ul class="path">'+steps.map(function(s,i){return '<li data-i="'+i+'" title="'+e(s[1])+'" class="'+(i<ci?'done':i===ci?(l.stage==='lost'?'lost':'cur'):'')+'">'+(i<ci?CHK:'<span>'+e(s[1])+'</span>')+'</li>'}).join('')+'</ul>'+
 '<button class="btn brand" id="mark"'+(fin?' disabled':'')+'>'+CHK+(fin?'Closed':'Mark '+(opp?'Stage':'Status')+' as Complete')+'</button></div>'+
 '<div class="rp"><div><section class="card"><div class="tb"><button class="on" data-tab="det">Details</button><button data-tab="rel">Related</button></div>'+
 '<div class="tp" id="t-det"><h3 class="sh">'+L+' Information</h3><div class="fg">'+fld(opp?'Opportunity Name':'Name',e(l.name))+fld(opp?'Account Name':'Company',e(l.company))+fld('Email',l.email?'<a href="mailto:'+e(l.email)+'">'+e(l.email)+'</a>':'')+fld('Phone',e(l.phone))+fld('Amount',money(l.amount))+fld('Close Date',day(l.close_date))+fld(opp?'Stage':'Lead Status',e(S[l.stage]))+fld('Lead Source',e(l.source))+'</div>'+
 '<h3 class="sh" style="margin-top:16px">System Information</h3><div class="fg">'+fld('Created',day(l.created_at),1)+fld('Last Modified',day(l.updated_at),1)+'</div></div>'+
 '<div class="tp" id="t-rel" hidden><div class="rl"><div class="ch">'+ico('task','sm')+'<h2>Open Activities ('+open.length+')</h2></div><div class="cb">'+(open.length?'<ul class="lst">'+open.map(taskLi).join('')+'</ul>':'<div class="empty">No open activities.</div>')+'</div></div>'+
 '<div class="rl"><div class="ch">'+ico('note','sm')+'<h2>Notes ('+l.notes.length+')</h2></div><div class="cb">'+(l.notes.length?'<ul class="lst">'+l.notes.map(function(n){return '<li><div class="grow"><div style="white-space:pre-wrap">'+e(n.body)+'</div><div class="muted">'+day(n.created_at)+'</div></div></li>'}).join('')+'</ul>':'<div class="empty">No notes.</div>')+'</div></div></div></section></div>'+
 '<div><section class="card"><div class="ch"><h2>Activity</h2></div><div class="tb" style="margin-bottom:12px"><button class="on" data-comp="task">New Task</button><button data-comp="call">Log a Call</button><button data-comp="note">New Note</button></div><div class="cb"><form class="comp" id="comp"></form>'+
 '<div class="tlh"><span>Upcoming &amp; Overdue</span></div>'+(open.length?'<ul class="tl">'+open.map(function(t){return '<li>'+ico('task')+'<div class="grow"><div class="tlr"><span><input class="chk" type="checkbox" data-task="'+t.id+'" aria-label="Mark complete" style="display:inline-block;vertical-align:-3px;margin-right:6px">'+e(t.title)+'</span><span class="muted '+(late(t)?'late':'')+'">'+(t.due_date?day(t.due_date):'No due date')+'</span></div><div class="muted">You have an upcoming task</div></div></li>'}).join('')+'</ul>':'<div class="empty">No next steps. To get things moving, add a task or set up a meeting.</div>')+
 '<div class="tlh"><span>Past Activity</span></div>'+(past.length?'<ul class="tl">'+past.map(function(a){if(a.k==='task')return '<li>'+ico('task')+'<div class="grow"><div class="tlr"><span class="dn">'+e(a.t.title)+'</span><span class="muted">'+day(a.d)+'</span></div><div class="muted">You completed a task</div></div></li>';
  var b=a.k==='call'?a.n.body.slice(6):a.n.body;return '<li>'+ico(a.k)+'<div class="grow"><div class="tlr"><b>'+(a.k==='call'?'Call':'Note')+'</b><span class="muted">'+day(a.d)+'</span></div><div class="body">'+e(b)+'</div></div></li>'}).join('')+'</ul>':'<div class="empty">No past activity. Past meetings and tasks marked as done show up here.</div>')+
 '</div></section></div></div>';
 compose('task');
 var sel=null,mark=sh('mark'),apply=function(i){if(opp){if(i===2)return closeModal(l);return setStage(l,i?'proposal':'qualified').then(route).catch(err)}if(i===2)return convertModal(l);setStage(l,i?'contacted':'new').then(route).catch(err)};
 [].forEach.call(app.querySelectorAll('.path li'),function(li){li.onclick=function(){var i=+li.getAttribute('data-i');[].forEach.call(app.querySelectorAll('.path li'),function(x){x.classList.remove('sel')});
  if(i===ci&&!(opp&&i===2)){sel=null;mark.disabled=fin;mark.innerHTML=CHK+(fin?'Closed':'Mark '+(opp?'Stage':'Status')+' as Complete');return}
  sel=i;li.classList.add('sel');mark.disabled=false;mark.innerHTML=(opp&&i===2)?'Select Closed Stage':(!opp&&i===2)?'Convert':'Mark as Current '+(opp?'Stage':'Status')}});
 mark.onclick=function(){apply(sel!=null?sel:ci+1)};
 [].forEach.call(app.querySelectorAll('[data-tab]'),function(b){b.onclick=function(){[].forEach.call(app.querySelectorAll('[data-tab]'),function(x){x.classList.toggle('on',x===b)});sh('t-det').hidden=b.getAttribute('data-tab')!=='det';sh('t-rel').hidden=b.getAttribute('data-tab')!=='rel'}});
 [].forEach.call(app.querySelectorAll('[data-comp]'),function(b){b.onclick=function(){[].forEach.call(app.querySelectorAll('[data-comp]'),function(x){x.classList.toggle('on',x===b)});compose(b.getAttribute('data-comp'))}});
 function compose(k){var f=sh('comp');f.innerHTML=k==='task'?'<label class="fl"><b>*</b> Subject<input name="a" required maxlength="190" placeholder="e.g. Send the proposal"></label><label class="fl">Due Date<input name="b" type="date"></label>':
  '<label class="fl">'+(k==='call'?'<b>*</b> Comments<textarea name="a" rows="3" required placeholder="What did you talk about?"></textarea>':'<b>*</b> Note<textarea name="a" rows="3" required placeholder="Write a note"></textarea>')+'</label>';
  f.innerHTML+='<div style="text-align:right"><button class="btn brand">Save</button></div>';
  f.onsubmit=function(ev){ev.preventDefault();var p=k==='task'?api('/tasks',{method:'POST',body:{lead_id:l.id,title:f.a.value,due_date:f.b.value}}):api('/notes',{method:'POST',body:{lead_id:l.id,body:(k==='call'?'Call: ':'')+f.a.value}});
   p.then(function(){toast(k==='task'?'Task was created.':k==='call'?'Call was logged.':'Note was saved.');route()}).catch(err)}}
 })}

/* ----- Modals ----- */
function modal(title,html,save,saveLbl){md.innerHTML='<div class="mdl"><form class="mbox" id="mf"><header><h2>'+e(title)+'</h2></header><div class="mbody"><div class="merr" id="merr" hidden></div>'+html+'</div><footer><button type="button" class="btn" id="mc">Cancel</button><button class="btn brand">'+(saveLbl||'Save')+'</button></footer></form></div>';
 sh('mc').onclick=function(){md.innerHTML=''};var f=sh('mf'),fi=f.querySelector('input,select,textarea');if(fi)fi.focus();
 f.onsubmit=function(ev){ev.preventDefault();save(f).then(function(){md.innerHTML=''}).catch(function(x){var m=sh('merr');m.hidden=false;m.textContent=x.message})}}
function opts(list,v){return list.map(function(k){return '<option value="'+k+'"'+(k===v?' selected':'')+'>'+e(S[k])+'</option>'}).join('')}
function leadForm(l){var opp=isOpp(l),L=opp?'Opportunity':'Lead',isNew=!l.id;
 modal((isNew?'New ':'Edit ')+(isNew?L:l.name),'<h3 class="sh">'+L+' Information</h3><div class="fg">'+
 '<label class="fl"><b>*</b> '+(opp?'Opportunity Name':'Name')+'<input name="name" required maxlength="190" value="'+e(l.name)+'"></label><label class="fl">'+(opp?'Account Name':'Company')+'<input name="company" maxlength="190" value="'+e(l.company)+'"></label>'+
 '<label class="fl">Email<input name="email" type="email" value="'+e(l.email)+'"></label><label class="fl">Phone<input name="phone" maxlength="60" value="'+e(l.phone)+'"></label>'+
 '<label class="fl">'+(opp?'Stage':'Lead Status')+'<select name="stage">'+opts(opp?OPPST:LEADST,l.stage)+'</select></label><label class="fl">Amount<input name="amount" type="number" min="0" step="0.01" value="'+e(+l.amount||'')+'"></label>'+
 '<label class="fl">Close Date<input name="close_date" type="date" value="'+e(l.close_date||'')+'"></label><label class="fl">Lead Source<input name="source" maxlength="80" placeholder="e.g. Website, Referral" value="'+e(l.source)+'"></label></div>',
 function(f){var b={};['name','company','email','phone','stage','amount','close_date','source'].forEach(function(k){b[k]=f[k].value});
  return (isNew?api('/leads',{method:'POST',body:b}):api('/leads/'+l.id,{method:'POST',body:b})).then(function(r){toast(L+' "'+b.name+'" was '+(isNew?'created':'saved')+'.');var id=isNew?r.id:l.id;if(location.hash==='#r/'+id)route();else location.hash='#r/'+id})})}
function delModal(l){var L=lbl(l);modal('Delete '+L,'<p style="text-align:center;margin:8px 0">Are you sure you want to delete this '+L.toLowerCase()+'? Its tasks and notes are deleted too.</p>',function(){return api('/leads/'+l.id,{method:'DELETE'}).then(function(){toast(L+' "'+l.name+'" was deleted.');location.hash=isOpp(l)?'#opps':'#leads'})},'Delete')}
function convertModal(l){modal('Convert Lead','<p style="margin-top:0">This turns <b>'+e(l.name)+'</b> into an opportunity at the Qualification stage.</p><div class="fg"><label class="fl">Amount<input name="amount" type="number" min="0" step="0.01" value="'+e(+l.amount||'')+'"></label><label class="fl">Close Date<input name="close_date" type="date" value="'+e(l.close_date||'')+'"></label></div>',
 function(f){return api('/leads/'+l.id,{method:'POST',body:{stage:'qualified',amount:f.amount.value,close_date:f.close_date.value}}).then(function(){toast('Your lead has been converted.');route()})},'Convert')}
function closeModal(l){modal('Close This Opportunity','<label class="fl"><b>*</b> Stage<select name="stage">'+opts(['won','lost'],l.stage==='lost'?'lost':'won')+'</select></label>',function(f){return setStage(l,f.stage.value).then(route)})}
function taskModal(){var o=Object.keys(cache).map(function(k){return cache[k]});
 var load=o.length?Promise.resolve(o):api('/leads').then(function(a){a.forEach(function(r){cache[r.id]=r});return a});
 load.then(function(rs){modal('New Task','<label class="fl"><b>*</b> Subject<input name="title" required maxlength="190"></label><div class="fg"><label class="fl">Due Date<input name="due_date" type="date" value="'+td()+'"></label><label class="fl">Related To<select name="lead_id"><option value="0">None</option>'+rs.map(function(r){return '<option value="'+r.id+'">'+e(r.name)+'</option>'}).join('')+'</select></label></div>',
  function(f){return api('/tasks',{method:'POST',body:{title:f.title.value,due_date:f.due_date.value,lead_id:f.lead_id.value}}).then(function(){toast('Task "'+f.title.value+'" was created.');route()})})})}
function settings(){closeMenus();var w=ws||{},cs=['USD','EUR','GBP','BDT','INR','AED','CAD','AUD'];if(w.currency&&cs.indexOf(w.currency)<0)cs.push(w.currency);
 modal('Workspace Settings','<label class="fl">Workspace Name<input name="name" maxlength="190" value="'+e(w.name)+'"></label><div class="fg"><label class="fl">Currency<select name="currency">'+cs.map(function(c){return '<option'+(c===w.currency?' selected':'')+'>'+c+'</option>'}).join('')+'</select></label><label class="fl">Quarterly Goal<input name="goal" type="number" min="0" step="1" value="'+e(+w.goal||'')+'"></label></div>',
 function(f){return api('/workspace',{method:'POST',body:{name:f.name.value,currency:f.currency.value,goal:f.goal.value||0}}).then(function(){ws.name=f.name.value;ws.currency=f.currency.value;ws.goal=f.goal.value||0;toast('Settings were saved.');route()})})}
function err(x){toast(x.message,1)}

/* ----- Events ----- */
document.addEventListener('click',function(ev){var t=ev.target.closest('[data-act],[data-rowmenu],[data-taskmenu],[data-view],[data-pop],[data-sg]');if(!t||!t.closest('#app,.pop')){closeMenus();return}
 if(t.hasAttribute('data-pop')){var a=t.getAttribute('data-pop'),id=t.getAttribute('data-id');closeMenus();
  if(a==='edit')leadForm(cache[id]);else if(a==='del')delModal(cache[id]);else if(a==='deltask')api('/tasks/'+id,{method:'DELETE'}).then(function(){toast('Task was deleted.');route()}).catch(err);return}
 if(t.hasAttribute('data-rowmenu')||t.hasAttribute('data-taskmenu')){ev.stopPropagation();closeMenus();var tk=t.hasAttribute('data-taskmenu'),rid=t.getAttribute(tk?'data-taskmenu':'data-rowmenu'),r=t.getBoundingClientRect(),p=document.createElement('div');p.className='pop';
  p.innerHTML=tk?'<button data-pop="deltask" data-id="'+rid+'">Delete</button>':'<button data-pop="edit" data-id="'+rid+'">Edit</button><button data-pop="del" data-id="'+rid+'">Delete</button>';
  p.style.top=(r.bottom+window.scrollY+2)+'px';p.style.left=(r.right+window.scrollX-120)+'px';document.body.appendChild(p);return}
 if(t.hasAttribute('data-view')){localStorage.fpwView=t.getAttribute('data-view');route();return}
 if(t.hasAttribute('data-sg')){var g=JSON.parse(localStorage.fpwSg||'[]');g.push(t.getAttribute('data-sg'));localStorage.fpwSg=JSON.stringify(g);t.closest('.sg').remove();return}
 var act=t.getAttribute('data-act');
 if(act==='new')leadForm({stage:curKind==='opps'?'qualified':'new'});else if(act==='newopp')leadForm({stage:'qualified'});else if(act==='goal')settings();else if(act==='newtask')taskModal();else if(act==='refresh')route();
 else if(act==='edit')leadForm(curRec);else if(act==='del')delModal(curRec);else if(act==='convert')convertModal(curRec)});
document.addEventListener('change',function(ev){var c=ev.target;if(!c.hasAttribute||!c.hasAttribute('data-task'))return;api('/tasks/'+c.getAttribute('data-task'),{method:'POST',body:{done:c.checked}}).then(function(){toast(c.checked?'Task marked complete.':'Task reopened.');route()}).catch(err)});
document.addEventListener('keydown',function(ev){if(ev.key==='Escape'){md.innerHTML='';closeMenus()}});

function route(){closeMenus();var h=location.hash.replace(/^#/,'')||'home',m,p;
 if((m=h.match(/^r\/(\d+)/)))p=pRecord(+m[1]);else if(h.indexOf('search')===0)p=pList('search',decodeURIComponent(h.split('?q=')[1]||''));
 else if(h==='leads'||h==='opps')p=pList(h);else if(h==='accounts')p=pAccounts();else if(h==='tasks')p=pTasks();else p=pHome();
 p.catch(fail);window.scrollTo(0,0)}
window.addEventListener('hashchange',route);
api('/home').then(function(h){ws=h.workspace;route()}).catch(function(){app.innerHTML='<div class="card"><div class="empty"><b>No workspace on this account</b>This log-in doesn\'t have a CRM workspace. <a href="'+e(C.home)+'get-started/">Get started free</a> to create one.</div></div>'});
})();

document.addEventListener('input',function(ev){var k=ev.target.getAttribute&&ev.target.getAttribute('data-cs');if(!k)return;var f=ev.target.value.toLowerCase();[].forEach.call(document.querySelectorAll('[data-csl="'+k+'"] li'),function(li){li.hidden=f&&li.getAttribute('data-n').indexOf(f)<0})});
