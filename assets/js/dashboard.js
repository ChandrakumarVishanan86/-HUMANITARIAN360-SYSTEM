(function(){
'use strict';
var H=window.H360,esc=H.esc;
var C={blue:'#0f6fde',teal:'#0fb5a6',amber:'#f59e0b',violet:'#7c5cdb',red:'#ef4444',green:'#22c55e',slate:'#94a3b8',sky:'#38bdf8'};
var PAL=[C.blue,C.teal,C.amber,C.violet,C.sky,C.green,C.red,C.slate];
var charts={};
if(window.Chart){Chart.defaults.font.family='Inter,system-ui,sans-serif';Chart.defaults.font.size=12;Chart.defaults.color='#64748b';Chart.defaults.animation={duration:800,easing:'easeOutQuart'};Chart.defaults.plugins.legend.labels.usePointStyle=true;Chart.defaults.plugins.legend.labels.boxWidth=8;Chart.defaults.scale.ticks.maxRotation=0;Chart.defaults.scale.ticks.autoSkipPadding=12}
var grid={color:'#eef2f7',drawBorder:false};
function mk(id,cfg){var el=document.getElementById(id);if(!el)return;if(charts[id])charts[id].destroy();charts[id]=new Chart(el,cfg)}
function empty(id,show){var el=document.getElementById(id);if(!el)return;var box=el.parentElement;var n=box.querySelector('.chart-empty');
  if(show&&!n){n=document.createElement('div');n.className='chart-empty empty-state';n.style.cssText='position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:0';n.textContent='No data for this period';box.appendChild(n)}
  if(!show&&n)n.remove();el.style.visibility=show?'hidden':'visible'}
function sum(a){return a.reduce(function(x,y){return x+y},0)}
function line(id,d,color,fmt){
  empty(id,!d||!sum(d.data));if(!d||!sum(d.data))return;
  var ctx=document.getElementById(id).getContext('2d'),g=ctx.createLinearGradient(0,0,0,260);g.addColorStop(0,color+'55');g.addColorStop(1,color+'00');
  mk(id,{type:'line',data:{labels:d.labels,datasets:[{data:d.data,borderColor:color,backgroundColor:g,fill:true,tension:.38,borderWidth:2.5,pointRadius:0,pointHoverRadius:5,pointBackgroundColor:'#fff',pointBorderColor:color,pointBorderWidth:2}]},
    options:{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},plugins:{legend:{display:false},tooltip:{callbacks:{label:function(c){return ' '+(fmt?fmt(c.parsed.y):H.num(c.parsed.y))}}}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,grid:grid,border:{display:false},ticks:{callback:function(v){return fmt?short(v):v}}}}}});
}
function short(v){if(v>=1e6)return (v/1e6).toFixed(v%1e6?1:0)+'M';if(v>=1e3)return (v/1e3).toFixed(0)+'k';return v}
function bar(id,d,color,horizontal){
  empty(id,!d||!sum(d.data));if(!d||!sum(d.data))return;
  mk(id,{type:'bar',data:{labels:d.labels,datasets:[{data:d.data,backgroundColor:color,borderRadius:6,maxBarThickness:28}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,grid:grid,border:{display:false},ticks:{precision:0}}}}});
}
function doughnut(id,rows,fmt){
  empty(id,!rows||!rows.length);if(!rows||!rows.length)return;
  mk(id,{type:'doughnut',data:{labels:rows.map(function(r){return r.label}),datasets:[{data:rows.map(function(r){return r.value}),backgroundColor:PAL,borderWidth:2,borderColor:'#fff',hoverOffset:6}]},
    options:{responsive:true,maintainAspectRatio:false,cutout:'66%',plugins:{legend:{position:'bottom',labels:{padding:12}},tooltip:{callbacks:{label:function(c){return ' '+c.label+': '+(fmt?fmt(c.parsed):H.num(c.parsed))}}}}}});
}
function hbar(id,rows){
  empty(id,!rows||!rows.length);if(!rows||!rows.length)return;
  mk(id,{type:'bar',data:{labels:rows.map(function(r){return r.label}),datasets:[{data:rows.map(function(r){return r.value}),backgroundColor:C.teal,borderRadius:6,maxBarThickness:18}]},options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:grid,border:{display:false},ticks:{precision:0}},y:{grid:{display:false}}}}});
}

var STATS=[
 ['beneficiaries','Total beneficiaries','people','tone-blue',function(s){return s.beneficiaries_new!=null?'+'+H.num(s.beneficiaries_new)+' in period':'Active records'},'modules/beneficiaries/index.php'],
 ['projects','Active projects','kanban','tone-teal',function(s){return 'of '+H.num(s.projects_total)+' total'},'modules/projects/index.php'],
 ['donations','Donations (period)','cash-coin','tone-green',function(s){return H.num(s.donations_count)+' gifts · '+H.money(s.donations_all)+' all-time'},'modules/donations/index.php',{money:true}],
 ['volunteers','Active volunteers','person-raised-hand','tone-violet',function(s){return H.num(s.volunteer_hours)+' hours in period'},'modules/volunteers/index.php'],
 ['campaigns','Ongoing campaigns','megaphone','tone-amber',function(){return 'Fundraising'},'modules/campaigns/index.php'],
 ['inventory_units','Available inventory','box-seam','tone-blue',function(s){return H.num(s.inventory_items)+' items · '+(s.low_stock?s.low_stock+' low stock':'stock healthy')},'modules/inventory/index.php'],
 ['emergencies','Open emergencies','exclamation-triangle','tone-red',function(s){return H.num(s.critical)+' high / critical'},'modules/emergencies/index.php']
];
var SPARK={beneficiaries:'beneficiary_trend',donations:'donations_trend',volunteers:'volunteer_hours'};
function spark(d){if(!d||d.length<2)return '';var mx=Math.max.apply(null,d),mn=Math.min.apply(null,d),r=(mx-mn)||1;
  var pts=d.map(function(v,i){return (i*(76/(d.length-1))).toFixed(1)+','+(26-((v-mn)/r)*22).toFixed(1)}).join(' ');
  return '<svg class="stat-spark" viewBox="0 0 76 28" aria-hidden="true"><polyline points="'+pts+'" stroke="currentColor"/></svg>'}
function renderPills(s,l){
  var el=document.getElementById('hb-pills');if(!el)return;var out=[];
  if(s.critical)out.push(['bad','exclamation-triangle-fill',H.num(s.critical)+' high/critical emergenc'+(s.critical==1?'y':'ies'),'modules/emergencies/index.php']);
  if(s.low_stock)out.push(['warn','box-seam',H.num(s.low_stock)+' low-stock item'+(s.low_stock==1?'':'s'),'modules/inventory/index.php?low=1']);
  if(l&&l.events&&l.events.length)out.push(['ok','calendar-check',l.events.length+' upcoming event'+(l.events.length==1?'':'s'),'modules/events/index.php']);
  if(!out.length)out.push(['ok','check-circle','All clear — nothing needs attention','#']);
  el.innerHTML=out.map(function(x,i){return '<a class="hb-pill '+x[0]+'" style="animation-delay:'+(.35+i*.1)+'s" href="'+esc(x[3]==='#'?'#':H.url(x[3]))+'"><i class="bi bi-'+x[1]+'"></i>'+esc(x[2])+'</a>'}).join('')}
function renderStats(s,charts){
  var row=document.getElementById('stat-row');
  var list=STATS.filter(function(x){return s[x[0]]!==undefined});
  var cards=list.map(function(x,idx){var cls=list.length>4&&idx<4?'col-xl-3':'col-xl';
    var money=x[6]&&x[6].money,v=s[x[0]];
    return '<div class="col-6 col-lg-4 '+cls+'"><a class="stat-card" href="'+esc(H.url(x[5]))+'"><div class="stat-ico '+x[3]+'"><i class="bi bi-'+x[2]+'"></i></div><div class="min-w-0"><div class="stat-label">'+esc(x[1])+'</div><div class="stat-value" '+(money?'data-count="'+v+'" data-dec="0" data-prefix="'+esc(H.currency)+' "':'data-count="'+v+'"')+'>0</div><div class="stat-note">'+esc(x[4](s))+'</div></div>'+spark(charts&&SPARK[x[0]]&&charts[SPARK[x[0]]]&&charts[SPARK[x[0]]].data)+'</a></div>'}).join('');
  row.innerHTML=cards;row.className='row g-3 mb-3 stagger';H.initCounters(row);
}
function iconFor(a){return {create:['plus-circle','tone-green'],update:['pencil','tone-blue'],delete:['trash3','tone-red'],export:['download','tone-violet'],settings:['gear','tone-amber'],password:['key','tone-amber'],register:['person-plus','tone-teal']}[a]||['activity','tone-blue']}
function setList(name,html,boxId){var el=document.querySelector('[data-list="'+name+'"]');if(el)el.innerHTML=html}
function renderLists(l){
  var none=function(t){return '<div class="text-muted small py-3 text-center">'+t+'</div>'};
  var badge=function(p){var t={critical:'red',high:'red',medium:'amber',low:'gray'}[p]||'gray';return '<span class="badge-s bs-'+t+'">'+esc(H.label(p))+'</span>'};
  if(l.emergencies)setList('emergencies',l.emergencies.length?l.emergencies.map(function(e){return '<a class="list-row text-reset" href="'+esc(H.url('modules/emergencies/view.php?id='+e.id))+'"><div class="ico '+(e.priority==='critical'||e.priority==='high'?'tone-red':'tone-amber')+'"><i class="bi bi-exclamation-triangle"></i></div><div class="flex-grow-1"><div class="t">'+esc(e.title)+'</div><div class="s">'+H.num(e.affected_people)+' affected · '+esc(H.label(e.status))+'</div><div class="prog mt-1"><div class="bar"><i data-w="'+e.progress+'"></i></div><span>'+e.progress+'%</span></div></div>'+badge(e.priority)+'</a>'}).join(''):none('No active emergencies 🎉'));
  else hide('box-emerg');
  if(l.campaigns)setList('campaigns',l.campaigns.length?l.campaigns.map(function(c){var p=c.target_amount>0?Math.min(100,Math.round(c.raised/c.target_amount*100)):0;return '<a class="list-row text-reset" href="'+esc(H.url('modules/campaigns/view.php?id='+c.id))+'"><div class="flex-grow-1"><div class="t">'+esc(c.name)+'</div><div class="s">'+H.money(c.raised)+' of '+H.money(c.target_amount)+'</div><div class="prog mt-1"><div class="bar"><i data-w="'+p+'"></i></div><span>'+p+'%</span></div></div></a>'}).join(''):none('No active campaigns'));
  else hide('box-camp');
  if(l.events)setList('events',l.events.length?l.events.map(function(e){var d=new Date(e.event_date.replace(' ','T'));return '<div class="list-row"><div class="date-chip"><span>'+d.toLocaleString('en-GB',{month:'short'})+'</span><b>'+d.getDate()+'</b></div><div><div class="t">'+esc(e.title)+'</div><div class="s">'+d.toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'})+(e.location?' · '+esc(e.location):'')+'</div></div></div>'}).join(''):none('No upcoming events'));
  else hide('box-events');
  if(l.low_stock)setList('low_stock',l.low_stock.length?l.low_stock.map(function(i){return '<a class="list-row text-reset" href="'+esc(H.url('modules/inventory/stock.php?id='+i.id))+'"><div class="ico tone-amber"><i class="bi bi-box-seam"></i></div><div class="flex-grow-1"><div class="t">'+esc(i.name)+'</div><div class="s">Reorder level '+H.num(i.reorder_level)+'</div></div><span class="stock-low">'+H.num(i.qty)+' '+esc(i.unit)+'</span></a>'}).join(''):none('All items are above their reorder level ✔'));
  else hide('box-low');
  setList('activity',l.activity&&l.activity.length?l.activity.map(function(a){var i=iconFor(a.action);return '<div class="list-row"><div class="ico '+i[1]+'"><i class="bi bi-'+i[0]+'"></i></div><div class="flex-grow-1"><div class="t" style="font-weight:520">'+esc(a.summary||H.label(a.action))+'</div><div class="s">'+esc(a.user_name||'System')+' · '+H.ago(a.created_at)+'</div></div></div>'}).join(''):none('No recent activity'));
  H.initBars(document);
}
function hide(id){var e=document.getElementById(id);if(e)e.remove()}
function renderCharts(c,s){
  var money=function(v){return H.money(v)};
  if(c.donations_trend){line('ch-donations',c.donations_trend,C.blue,money);document.getElementById('don-sub').textContent=H.money(sum(c.donations_trend.data))+' received'}
  doughnut('ch-donation-cat',c.donations_category,money);
  if(c.beneficiary_trend)bar('ch-ben',c.beneficiary_trend,C.blue);
  if(c.beneficiary_region)hbar('ch-region',c.beneficiary_region);
  if(c.projects_status)doughnut('ch-proj',c.projects_status);
  if(c.project_budget){var d=c.project_budget;empty('ch-budget',!d.length);if(d.length)mk('ch-budget',{type:'bar',data:{labels:d.map(function(x){return x.label}),datasets:[{label:'Budget',data:d.map(function(x){return x.budget}),backgroundColor:'#c9defa',borderRadius:5},{label:'Spent',data:d.map(function(x){return x.spent}),backgroundColor:C.blue,borderRadius:5}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'},tooltip:{callbacks:{label:function(x){return ' '+x.dataset.label+': '+H.money(x.parsed.y)}}}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,grid:grid,border:{display:false},ticks:{callback:short}}}}})}
  if(c.volunteer_hours)line('ch-vol',c.volunteer_hours,C.teal);
  doughnut('ch-inv',c.inventory_category);
  document.querySelectorAll('[data-need]').forEach(function(el){var n=el.dataset.need;var has={donations:!!c.donations_trend,beneficiaries:!!c.beneficiary_trend,projects:!!c.projects_status,volunteers:!!c.volunteer_hours,inventory:!!c.inventory_category};if(!has[n])el.remove()});
  document.querySelectorAll('#chart-row-1,#chart-row-2').forEach(function(r){if(!r.children.length)r.remove()});
}

var from=document.getElementById('dash-from'),to=document.getElementById('dash-to');
function iso(d){return d.toISOString().slice(0,10)}
function load(fresh){
  var p={};if(from.value)p.from=from.value;if(to.value)p.to=to.value;if(fresh)p.fresh=1;
  H.api('api/dashboard.php',{params:p}).then(function(j){
    if(!j.ok){H.toast(j.message||'Could not load dashboard','error');return}
    from.value=j.from;to.value=j.to;renderStats(j.stats,j.charts);renderCharts(j.charts,j.stats);renderLists(j.lists);renderPills(j.stats,j.lists);
  }).catch(function(){H.toast('Network error loading dashboard.','error')});
}
document.getElementById('dash-apply').addEventListener('click',function(){document.querySelectorAll('[data-range]').forEach(function(b){b.classList.remove('active')});load(true)});
document.querySelectorAll('[data-range]').forEach(function(b){b.addEventListener('click',function(){
  document.querySelectorAll('[data-range]').forEach(function(x){x.classList.remove('active')});b.classList.add('active');
  var now=new Date();to.value=iso(now);
  if(b.dataset.range==='all')from.value='2015-01-01';else{var d=new Date();d.setDate(d.getDate()-parseInt(b.dataset.range,10));from.value=iso(d)}
  load(true);
})});
load(false);
})();
