/* HUMANITARIAN360 core UI: sidebar, toasts, confirm, notifications, global search, helpers */
(function(){
'use strict';
var H=window.H360=window.H360||{};
var meta=function(n){var m=document.querySelector('meta[name="'+n+'"]');return m?m.content:''};
H.base=meta('base-url').replace(/\/$/,'');H.csrf=meta('csrf-token');H.currency=meta('currency')||'Rs.';
H.url=function(p){return H.base+'/'+String(p||'').replace(/^\//,'')};
H.esc=function(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})};
H.money=function(n){return H.currency+' '+Number(n||0).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})};
H.num=function(n){return Number(n||0).toLocaleString('en-US')};
H.label=function(v){return v==null||v===''?'—':String(v).replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase()})};
H.fmtDate=function(d,withTime){if(!d||String(d).indexOf('0000')===0)return '—';var t=new Date(String(d).replace(' ','T'));if(isNaN(t))return '—';
  var o={day:'2-digit',month:'short',year:'numeric'};if(withTime){o.hour='2-digit';o.minute='2-digit'}return t.toLocaleString('en-GB',o)};
H.ago=function(d){var t=new Date(String(d).replace(' ','T'));var s=(Date.now()-t)/1000;if(isNaN(s))return '';
  if(s<60)return 'just now';if(s<3600)return Math.floor(s/60)+'m ago';if(s<86400)return Math.floor(s/3600)+'h ago';if(s<604800)return Math.floor(s/86400)+'d ago';return H.fmtDate(d)};

/* ---- progress bar ---- */
H.progress=(function(){var el,t,n=0;function bar(){if(!el){el=document.createElement('div');el.id='nprog';el.setAttribute('aria-hidden','true');document.body.appendChild(el)}return el}
  return{start:function(){n++;var b=bar();clearTimeout(t);b.style.width='0';b.classList.add('on');requestAnimationFrame(function(){b.style.width='70%'})},
  done:function(){n=Math.max(0,n-1);if(n)return;var b=bar();b.style.width='100%';t=setTimeout(function(){b.classList.remove('on');setTimeout(function(){b.style.width='0'},300)},250)}}})();

/* ---- fetch wrapper ---- */
H.api=function(path,opts){
  opts=opts||{};var o={method:opts.method||'GET',headers:{'Accept':'application/json','X-CSRF-Token':H.csrf},credentials:'same-origin'};
  var u=H.url(path);
  if(opts.params){var q=new URLSearchParams();Object.keys(opts.params).forEach(function(k){var v=opts.params[k];if(v!==undefined&&v!==null&&v!=='')q.append(k,v)});
    u+=(u.indexOf('?')>-1?'&':'?')+q.toString()}
  if(opts.body){o.method='POST';o.body=opts.body instanceof FormData?opts.body:new URLSearchParams(opts.body)}
  if(opts.signal)o.signal=opts.signal;
  H.progress.start();
  return fetch(u,o).then(function(r){H.progress.done();return r.json().catch(function(){return{ok:false,message:'Unexpected server response.'}}).then(function(j){j._status=r.status;
    if(r.status===401&&j.login){window.location=H.url('login.php')}return j})});
};

/* ---- toasts ---- */
H.toast=function(msg,type){
  type=type||'info';var icons={success:'check-circle-fill',error:'x-octagon-fill',danger:'x-octagon-fill',warning:'exclamation-triangle-fill',info:'info-circle-fill'};
  var stack=document.getElementById('toast-stack');if(!stack)return;
  var el=document.createElement('div');el.className='h-toast '+type;el.setAttribute('role','status');
  el.innerHTML='<i class="bi bi-'+(icons[type]||icons.info)+' ti"></i><div class="tm"></div><button class="tx" type="button" aria-label="Close">&times;</button>';
  el.querySelector('.tm').textContent=msg;stack.appendChild(el);
  var close=function(){el.classList.add('out');setTimeout(function(){el.remove()},260)};
  el.querySelector('.tx').onclick=close;setTimeout(close,type==='error'?7000:4200);
};

/* ---- confirm dialog ---- */
H.confirm=function(o){
  return new Promise(function(res){
    var m=document.getElementById('confirm-modal');if(!m){res(window.confirm(o.text||'Are you sure?'));return}
    document.getElementById('confirm-title').textContent=o.title||'Are you sure?';
    document.getElementById('confirm-text').textContent=o.text||'';
    var ok=document.getElementById('confirm-ok');ok.textContent=o.ok||'Confirm';ok.className='btn '+(o.danger===false?'btn-primary':'btn-danger');
    var ic=document.getElementById('confirm-icon');ic.className='confirm-icon'+(o.danger===false?'':' danger');ic.innerHTML='<i class="bi bi-'+(o.icon||'exclamation-triangle')+'"></i>';
    var inst=bootstrap.Modal.getOrCreateInstance(m);var done=false;
    var onOk=function(){done=true;inst.hide();res(true)};
    ok.addEventListener('click',onOk,{once:true});
    m.addEventListener('hidden.bs.modal',function(){ok.removeEventListener('click',onOk);if(!done)res(false)},{once:true});
    inst.show();
  });
};

/* ---- animated counters ---- */
H.countUp=function(el){
  var target=parseFloat(el.dataset.count||'0');var dec=parseInt(el.dataset.dec||'0',10);var pre=el.dataset.prefix||'';var suf=el.dataset.suffix||'';
  if(window.matchMedia('(prefers-reduced-motion: reduce)').matches||target===0){el.textContent=pre+target.toLocaleString('en-US',{minimumFractionDigits:dec,maximumFractionDigits:dec})+suf;return}
  var t0=null,dur=900;
  function step(t){if(!t0)t0=t;var p=Math.min((t-t0)/dur,1);var e=1-Math.pow(1-p,3);
    el.textContent=pre+(target*e).toLocaleString('en-US',{minimumFractionDigits:dec,maximumFractionDigits:dec})+suf;if(p<1)requestAnimationFrame(step)}
  requestAnimationFrame(step);
};
H.initCounters=function(root){(root||document).querySelectorAll('[data-count]').forEach(H.countUp)};
H.initBars=function(root){requestAnimationFrame(function(){(root||document).querySelectorAll('.prog .bar i[data-w]').forEach(function(i){i.style.width=i.dataset.w+'%'})})};

/* ---- sidebar ---- */
var html=document.documentElement,body=document.body;
var tg=document.getElementById('sidebar-toggle');
if(tg)tg.addEventListener('click',function(){
  if(window.innerWidth>=992){var c=html.classList.toggle('sb-collapsed');try{localStorage.setItem('h360.sidebar',c?'collapsed':'open')}catch(e){}}
  else body.classList.toggle('drawer-open');
});
var bd=document.getElementById('sidebar-backdrop');if(bd)bd.addEventListener('click',function(){body.classList.remove('drawer-open')});
document.addEventListener('keydown',function(e){if(e.key==='Escape')body.classList.remove('drawer-open')});
window.addEventListener('resize',function(){if(window.innerWidth>=992)body.classList.remove('drawer-open')});
var activeLink=document.querySelector('.nav-link-item.active');if(activeLink&&activeLink.scrollIntoView)activeLink.scrollIntoView({block:'nearest'});

/* ---- logout confirm (carries a CSRF token) ---- */
document.addEventListener('click',function(e){
  var a=e.target.closest('[data-confirm-logout]');if(!a)return;e.preventDefault();
  H.confirm({title:'Sign out?',text:'You will need to sign in again to continue.',ok:'Sign out',danger:false,icon:'box-arrow-right'}).then(function(y){
    if(y)window.location=H.url('logout.php')+'?t='+encodeURIComponent(H.csrf)});
});

/* ---- flash ---- */
var fd=document.getElementById('flash-data');if(fd)H.toast(fd.dataset.msg,fd.dataset.type);
if(/[?&]logout=confirm/.test(location.search)){history.replaceState(null,'',location.pathname);document.querySelector('[data-confirm-logout]')&&document.querySelector('[data-confirm-logout]').click()}

/* ---- notifications ---- */
var nIcons={emergency:['exclamation-triangle-fill','tone-red'],low_stock:['box-seam','tone-amber'],donation:['cash-coin','tone-green'],project:['kanban','tone-blue'],assignment:['person-raised-hand','tone-violet'],campaign:['megaphone','tone-teal'],user:['person-plus','tone-blue']};
H.notifIcon=function(t){var i=nIcons[t]||['bell','tone-blue'];return '<div class="notif-ico '+i[1]+'"><i class="bi bi-'+i[0]+'"></i></div>'};
function setBadge(n){
  var b=document.getElementById('notif-count'),nb=document.getElementById('nav-notif-badge');
  [b,nb].forEach(function(x){if(!x)return;x.textContent=n>99?'99+':n;x.classList.toggle('d-none',!n)});
  var nb2=document.getElementById('notif-btn');if(nb2)nb2.classList.toggle('has-new',n>0);
}
function loadNotifs(){
  H.api('api/notifications.php',{params:{action:'recent'}}).then(function(j){
    if(!j.ok)return;setBadge(j.unread);var l=document.getElementById('notif-list');if(!l)return;
    if(!j.items.length){l.innerHTML='<div class="empty-state py-4"><div class="empty-icon" style="width:48px;height:48px;font-size:1.3rem"><i class="bi bi-bell-slash"></i></div><div>You\'re all caught up</div></div>';return}
    l.innerHTML=j.items.map(function(n){return '<a class="notif-item'+(n.is_read==0?' unread':'')+'" href="'+H.esc(n.link?H.url(n.link):'#')+'" data-nid="'+n.id+'">'+H.notifIcon(n.type)+'<div class="flex-grow-1"><div class="t">'+H.esc(n.title)+'</div><div class="m">'+H.esc(n.message||'')+'</div><div class="w">'+H.ago(n.created_at)+'</div></div></a>'}).join('');
  });
}
if(document.getElementById('notif-btn')){
  loadNotifs();setInterval(function(){if(!document.hidden)loadNotifs()},60000);
  document.getElementById('notif-btn').addEventListener('show.bs.dropdown',loadNotifs);
  document.getElementById('notif-readall').addEventListener('click',function(){H.api('api/notifications.php',{params:{action:'read_all'},body:{x:1}}).then(function(){loadNotifs();H.toast('All notifications marked as read','success')})});
  document.getElementById('notif-list').addEventListener('click',function(e){var a=e.target.closest('[data-nid]');if(a)H.api('api/notifications.php',{params:{action:'read',id:a.dataset.nid},body:{x:1}})});
}

/* ---- global search ---- */
var gi=document.getElementById('global-search-input'),gr=document.getElementById('global-search-results');
if(gi){
  var timer,ctl,gIcons={beneficiaries:'people',projects:'kanban',donors:'person-heart',volunteers:'person-raised-hand',emergencies:'exclamation-triangle',campaigns:'megaphone',inventory:'box-seam'};
  gi.addEventListener('input',function(){
    clearTimeout(timer);var v=gi.value.trim();
    if(v.length<2){gr.classList.add('d-none');return}
    timer=setTimeout(function(){
      if(ctl)ctl.abort();ctl=new AbortController();
      H.api('api/search.php',{params:{q:v},signal:ctl.signal}).then(function(j){
        if(!j.ok)return;gr.classList.remove('d-none');
        var keys=Object.keys(j.groups);
        if(!keys.length){gr.innerHTML='<div class="sr-empty">No results for “'+H.esc(v)+'”</div>';return}
        gr.innerHTML=keys.map(function(k){return '<div class="sr-group">'+H.esc(H.label(k))+'</div>'+j.groups[k].map(function(r){
          return '<a class="sr-item" href="'+H.esc(H.url(r.url))+'"><i class="bi bi-'+(gIcons[k]||'search')+'"></i><div><div>'+H.esc(r.title)+'</div><small>'+H.esc(r.sub||'')+'</small></div></a>'}).join('')}).join('');
      }).catch(function(){});
    },250);
  });
  document.addEventListener('click',function(e){if(!e.target.closest('#global-search'))gr.classList.add('d-none')});
  gi.addEventListener('keydown',function(e){if(e.key==='Escape'){gr.classList.add('d-none');gi.blur()}});
  document.addEventListener('keydown',function(e){if((e.key==='/'||(e.key==='k'&&(e.ctrlKey||e.metaKey)))&&!/INPUT|TEXTAREA|SELECT/.test((document.activeElement||{}).tagName)){e.preventDefault();gi.focus()}});
}

/* ---- generic init ---- */
document.addEventListener('DOMContentLoaded',function(){H.initCounters();H.initBars()});
if(document.readyState!=='loading'){H.initCounters();H.initBars()}
})();
/* ---- tabs ---- */
(function(){document.addEventListener('click',function(e){var b=e.target.closest('.tabs-h [data-tab]');if(!b)return;var w=b.closest('[data-tabs]')||document;
  w.querySelectorAll('.tabs-h [data-tab]').forEach(function(x){x.classList.toggle('on',x===b)});
  w.querySelectorAll('.tab-pane-h').forEach(function(p){p.classList.toggle('on',p.id===b.dataset.tab)});
  try{history.replaceState(null,'',location.pathname+location.search+'#'+b.dataset.tab)}catch(x){}});
  var h=location.hash.slice(1);if(h){var b=document.querySelector('.tabs-h [data-tab="'+h+'"]');if(b)b.click()}})();
document.addEventListener('click',function(e){if(e.target.closest('[data-print]'))window.print()});
