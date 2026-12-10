/* HUMANITARIAN360 CRUD component: AJAX table (search/filter/sort/paginate/export) + modal form */
(function(){
'use strict';
var H=window.H360,esc=H.esc;
var TONE={active:'green',received:'green',eligible:'green',completed:'green',resolved:'green',fulfilled:'green',present:'green',graduated:'teal',cash:'blue',in_kind:'violet',
  planning:'blue',assigned:'blue',reported:'blue',open:'blue',draft:'gray',pending:'amber',on_hold:'amber',paused:'amber',late:'amber',in_progress:'amber',responding:'amber',medium:'amber',stabilized:'teal',
  inactive:'gray',closed:'gray',low:'gray',cancelled:'red',rejected:'red',absent:'red',ineligible:'red',withdrawn:'red',high:'red',critical:'red',failed:'red',on_leave:'amber',
  admin:'violet',manager:'blue',staff:'teal',volunteer:'amber',donor:'green',login:'blue',logout:'gray',create:'green',update:'blue',delete:'red',export:'violet',settings:'amber',password:'amber',register:'teal',view:'gray',
  in:'green',out:'red',distribution:'blue',allocation:'violet',food:'amber',shelter:'blue',medical:'red',education:'violet',water:'teal',livelihood:'green',
  meeting:'blue',training:'violet',fundraiser:'green',field_visit:'teal'};
var MOVE={in:'Stock in',out:'Stock out',distribution:'Distribution',allocation:'Allocation'};

function Crud(root){
  var cfg=JSON.parse(document.getElementById(root.dataset.crud).textContent);
  var st={page:1,q:'',filter:{},sort:cfg.default_sort&&cfg.default_sort.key||'',dir:cfg.default_sort&&cfg.default_sort.dir||'desc',from:'',to:'',per:cfg.per_page||15};
  var ctl=null,modalEl=null,modal=null,editing=null,rows=[];
  var api='api/crud.php';
  var base=function(extra){var p={entity:cfg.entity};if(cfg.parent){p['parent['+cfg.parent.field+']']=cfg.parent.id}for(var k in extra)p[k]=extra[k];return p};

  function build(){
    var h='<div class="panel panel-flush">';
    h+='<div class="toolbar"><div class="search"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Search '+esc(cfg.plural.toLowerCase())+'…" aria-label="Search"></div>';
    cfg.filters.forEach(function(f){h+='<select class="form-select" data-f="'+esc(f.key)+'" aria-label="'+esc(f.label)+'"><option value="">'+esc(f.label)+': All</option>'+f.options.map(function(o){return '<option value="'+esc(o.value)+'">'+esc(o.label)+'</option>'}).join('')+'</select>'});
    if(cfg.date_filter)h+='<div class="d-flex align-items-center gap-1"><input type="date" class="form-control" data-d="from" aria-label="From" title="'+esc(cfg.date_filter)+' from"><span class="text-muted small">to</span><input type="date" class="form-control" data-d="to" aria-label="To" title="'+esc(cfg.date_filter)+' to"></div>';
    h+='<button class="btn btn-light btn-sm d-none" data-act="clear"><i class="bi bi-x-circle"></i> Clear</button><span class="sp"></span>';
    if(cfg.can.export)h+='<button class="btn btn-outline-secondary btn-sm" data-act="export"><i class="bi bi-download"></i> <span class="d-none d-sm-inline">CSV</span></button>';
    if(cfg.can.create)h+='<button class="btn btn-primary btn-sm" data-act="add"><i class="bi bi-plus-lg"></i> '+esc(cfg.add_label)+'</button>';
    h+='</div><div class="table-wrap"><table class="h-table"><thead><tr>';
    cfg.columns.forEach(function(c){h+='<th class="'+(c.sort?'sortable ':'')+(c.hide_mobile?'hide-m ':'')+(c.type==='number'||c.type==='money'||c.type==='stock'?'num':'')+'" data-sort="'+(c.sort?esc(c.key):'')+'">'+esc(c.label)+(c.sort?'<i class="bi bi-chevron-expand sort-i"></i>':'')+'</th>'});
    h+='<th></th></tr></thead><tbody></tbody></table></div><div class="pager"><span class="pg-info"></span><div class="pg"></div></div></div>';
    root.innerHTML=h;
  }
  var $=function(s){return root.querySelector(s)};

  function skeleton(){
    var n=cfg.compact?3:6,h='';
    for(var i=0;i<n;i++){h+='<tr class="skel-row">';cfg.columns.forEach(function(c){h+='<td class="'+(c.hide_mobile?'hide-m':'')+'"><div class="skel" style="width:'+(40+Math.random()*50)+'%"></div></td>'});h+='<td></td></tr>'}
    $('tbody').innerHTML=h;
  }
  function badge(v){if(v==null||v==='')return '—';var t=TONE[v]||'gray';return '<span class="badge-s bs-'+t+'">'+esc(MOVE[v]||H.label(v))+'</span>'}
  function href(tpl,r){return H.url(tpl.replace(/\{(\w+)\}/g,function(_,k){return encodeURIComponent(r[k])}))}
  function cell(c,r){
    var v=r[c.key];
    switch(c.type){
      case 'primary':{var s=c.sub?(c.sub_label?H.label(r[c.sub]):r[c.sub]):'';var t=esc(v==null?'—':v);
        if(c.href)t='<a class="fw-semibold" href="'+esc(href(c.href,r))+'">'+t+'</a>';else t='<span class="fw-semibold">'+t+'</span>';
        return t+(s?'<div class="cell-sub">'+esc(s)+'</div>':'')}
      case 'link':return c.href?'<a class="fw-semibold" href="'+esc(href(c.href,r))+'"'+'>'+esc(v)+'</a>':esc(v);
      case 'label':return esc(H.label(v));
      case 'badge':return badge(v);
      case 'number':return esc(v==null?'—':H.num(v));
      case 'money':return H.money(v);
      case 'date':return esc(H.fmtDate(v));
      case 'datetime':return esc(H.fmtDate(v,true));
      case 'bool':return v==1?'<span class="badge-s bs-green">Success</span>':'<span class="badge-s bs-red">Failed</span>';
      case 'progress':return '<div class="prog"><div class="bar"><i data-w="'+Math.min(100,Math.max(0,+v||0))+'"></i></div><span>'+(+v||0)+'%</span></div>';
      case 'stock':return r.is_low==1?'<span class="stock-low"><i class="bi bi-exclamation-triangle-fill"></i> '+H.num(v)+'</span> <span class="text-muted small">'+esc(r.unit)+'</span>':H.num(v)+' <span class="text-muted small">'+esc(r.unit||'')+'</span>';
      default:{var s2=v==null||v===''?'—':String(v);if(c.truncate&&s2.length>c.truncate)s2=s2.slice(0,c.truncate)+'…';return esc(s2)}
    }
  }
  function rowActions(r){
    var h='';
    cfg.links.forEach(function(l){h+='<a class="row-btn" title="'+esc(l.label)+'" href="'+esc(href(l.href,r))+'"'+(l.target?' target="'+esc(l.target)+'"':'')+'><i class="bi bi-'+esc(l.icon)+'"></i></a>'});
    if(cfg.can.edit)h+='<button class="row-btn" data-act="edit" data-id="'+r.id+'" title="Edit"><i class="bi bi-pencil-square"></i></button>';
    if(cfg.can.delete)h+='<button class="row-btn danger" data-act="del" data-id="'+r.id+'" title="Delete"><i class="bi bi-trash3"></i></button>';
    return h;
  }
  function render(j){
    rows=j.rows;var tb=$('tbody');
    if(!j.rows.length){
      var filtered=st.q||st.from||st.to||Object.keys(st.filter).some(function(k){return st.filter[k]});
      tb.innerHTML='<tr><td colspan="'+(cfg.columns.length+1)+'"><div class="empty-state"><div class="empty-icon"><i class="bi bi-'+(filtered?'search':'inbox')+'"></i></div><h3>'+(filtered?'No matching '+esc(cfg.plural.toLowerCase()):esc(cfg.empty_title))+'</h3><p class="mb-3">'+(filtered?'Try changing or clearing your search and filters.':esc(cfg.empty_text))+'</p>'+(!filtered&&cfg.can.create?'<button class="btn btn-primary" data-act="add"><i class="bi bi-plus-lg"></i> '+esc(cfg.add_label)+'</button>':'')+'</div></td></tr>';
    }else{
      tb.innerHTML=j.rows.map(function(r){return '<tr class="fade-in">'+cfg.columns.map(function(c){return '<td class="'+(c.hide_mobile?'hide-m ':'')+(c.type==='number'||c.type==='money'||c.type==='stock'?'num':'')+'">'+cell(c,r)+'</td>'}).join('')+'<td class="actions">'+rowActions(r)+'</td></tr>'}).join('');
      H.initBars(tb);
    }
    var from=j.total?(j.page-1)*j.per_page+1:0,to=Math.min(j.total,j.page*j.per_page);
    $('.pg-info').textContent=j.total?('Showing '+from+'–'+to+' of '+H.num(j.total)):'0 results';
    var pg=$('.pg'),h='';
    if(j.pages>1){
      h+='<button data-p="'+(j.page-1)+'" '+(j.page<=1?'disabled':'')+' aria-label="Previous"><i class="bi bi-chevron-left"></i></button>';
      var set={1:1,2:1};set[j.pages]=1;set[j.pages-1]=1;for(var i=j.page-1;i<=j.page+1;i++)if(i>0&&i<=j.pages)set[i]=1;
      var last=0;Object.keys(set).map(Number).sort(function(a,b){return a-b}).forEach(function(p){if(p<1||p>j.pages)return;if(last&&p-last>1)h+='<button disabled>…</button>';h+='<button data-p="'+p+'" class="'+(p===j.page?'on':'')+'">'+p+'</button>';last=p});
      h+='<button data-p="'+(j.page+1)+'" '+(j.page>=j.pages?'disabled':'')+' aria-label="Next"><i class="bi bi-chevron-right"></i></button>';
    }
    pg.innerHTML=h;
    var any=st.q||st.from||st.to||Object.keys(st.filter).some(function(k){return st.filter[k]});
    $('[data-act=clear]').classList.toggle('d-none',!any);
    root.querySelectorAll('th.sortable').forEach(function(th){var i=th.querySelector('.sort-i');var on=th.dataset.sort===st.sort;i.className='bi sort-i bi-'+(on?(st.dir==='asc'?'chevron-up':'chevron-down'):'chevron-expand');th.style.color=on?'var(--h-blue)':''});
  }
  function params(){
    var p=base({action:'list',page:st.page,per_page:st.per,q:st.q,sort:st.sort,dir:st.dir,from:st.from,to:st.to});
    Object.keys(st.filter).forEach(function(k){if(st.filter[k])p['filter['+k+']']=st.filter[k]});return p;
  }
  function load(){
    if(ctl)ctl.abort();ctl=new AbortController();skeleton();
    H.api(api,{params:params(),signal:ctl.signal}).then(function(j){
      if(!j.ok){$('tbody').innerHTML='<tr><td colspan="'+(cfg.columns.length+1)+'"><div class="empty-state"><div class="empty-icon tone-red"><i class="bi bi-exclamation-octagon"></i></div><h3>Could not load data</h3><p>'+esc(j.message||'Please try again.')+'</p><button class="btn btn-light" data-act="retry">Retry</button></div></td></tr>';return}
      st.page=j.page;render(j);
    }).catch(function(e){if(e.name!=='AbortError')H.toast('Network error while loading data.','error')});
  }

  /* ---------- form modal ---------- */
  function ensureModal(){
    if(modalEl)return;
    modalEl=document.createElement('div');modalEl.className='modal fade';modalEl.tabIndex=-1;
    modalEl.innerHTML='<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"><form class="modal-content" novalidate><div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="alert alert-danger py-2 d-none form-alert"></div><div class="row g-3 fields"></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><span>Save</span></button></div></form></div>';
    document.body.appendChild(modalEl);modal=new bootstrap.Modal(modalEl);
    modalEl.querySelector('form').addEventListener('submit',submit);
  }
  function fieldHtml(f,val,masked){
    var id='f_'+cfg.entity+'_'+f.name,req=f.required?' required':'',v=val==null?'':val,h='<div class="col-md-'+(f.col||6)+' col-12"><label class="form-label" for="'+id+'">'+esc(f.label)+(f.required?' <span class="text-danger">*</span>':'')+'</label>';
    var ph=masked?' placeholder="Hidden for your role" disabled':'';
    if(f.type==='select'){
      h+='<select class="form-select" id="'+id+'" name="'+esc(f.name)+'"'+req+(masked?' disabled':'')+'>';
      if(!f.required||f.lookup||v===''||v===null)h+='<option value="">'+(f.required?'Select…':(f.lookup?'— None —':'— Select —'))+'</option>';
      h+=f.options.map(function(o){return '<option value="'+esc(o.value)+'"'+(String(o.value)===String(v)?' selected':'')+'>'+esc(o.label)+'</option>'}).join('')+'</select>';
    }else if(f.type==='textarea'){
      h+='<textarea class="form-control" id="'+id+'" name="'+esc(f.name)+'" rows="3"'+req+(f.maxlen?' maxlength="'+f.maxlen+'"':'')+ph+'>'+esc(v)+'</textarea>';
    }else{
      var t={int:'number',number:'number',datetime:'datetime-local',email:'email',tel:'tel',date:'date',password:'password'}[f.type]||'text';
      if(f.type==='datetime'&&v)v=String(v).replace(' ','T').slice(0,16);
      var a=(f.type==='int'||f.type==='number')?' inputmode="decimal" step="'+(f.step||(f.type==='int'?'1':'0.01'))+'"'+(f.min!=null?' min="'+f.min+'"':'')+(f.max!=null?' max="'+f.max+'"':''):'';
      h+='<input class="form-control" type="'+t+'" id="'+id+'" name="'+esc(f.name)+'" value="'+esc(v)+'"'+req+a+(f.maxlen?' maxlength="'+f.maxlen+'"':'')+(f.type==='password'?' autocomplete="new-password"':'')+ph+'>';
    }
    if(masked)h+='<div class="masked-note"><i class="bi bi-eye-slash"></i> Restricted by role permissions</div>';
    h+='<div class="invalid-feedback"></div>'+(f.help?'<div class="form-text">'+esc(f.help)+'</div>':'')+'</div>';return h;
  }
  function openForm(row){
    ensureModal();editing=row||null;
    var today=new Date().toISOString().slice(0,10);
    modalEl.querySelector('.modal-title').textContent=(row?'Edit ':'New ')+cfg.label.toLowerCase();
    modalEl.querySelector('.form-alert').classList.add('d-none');
    modalEl.querySelector('.fields').innerHTML=cfg.fields.map(function(f){
      var val;if(row)val=row[f.name];else if(cfg.prefill&&cfg.prefill[f.name]!==undefined)val=cfg.prefill[f.name];else if(f.default_today)val=today;else val=f.default;
      if(row&&f.type==='password')val='';
      return fieldHtml(f,val,f.masked&&row&&row[f.name]==='••••••'||f.masked);
    }).join('');
    var b=modalEl.querySelector('button[type=submit]');b.classList.remove('loading');b.disabled=false;
    modal.show();setTimeout(function(){var i=modalEl.querySelector('input:not([disabled]),select:not([disabled])');i&&i.focus()},350);
  }
  function submit(e){
    e.preventDefault();var form=e.target,b=form.querySelector('button[type=submit]');
    form.querySelectorAll('.is-invalid').forEach(function(x){x.classList.remove('is-invalid')});form.querySelector('.form-alert').classList.add('d-none');
    if(!form.checkValidity()){form.reportValidity();return}
    var fd=new FormData(form);fd.append('_csrf',H.csrf);if(editing)fd.append('id',editing.id);
    if(cfg.parent)fd.append('parent['+cfg.parent.field+']',cfg.parent.id);
    b.classList.add('loading');b.disabled=true;
    H.api(api,{params:{entity:cfg.entity,action:'save'},body:fd}).then(function(j){
      b.classList.remove('loading');b.disabled=false;
      if(j.ok){modal.hide();H.toast(j.message,'success');load();document.dispatchEvent(new CustomEvent('h360:saved',{detail:{entity:cfg.entity,id:j.id}}));return}
      var errs=j.errors||{};
      Object.keys(errs).forEach(function(k){var el=form.querySelector('[name="'+k+'"]');if(el){el.classList.add('is-invalid');var fb=el.parentElement.querySelector('.invalid-feedback');if(fb)fb.textContent=errs[k]}});
      var al=form.querySelector('.form-alert');al.textContent=j.message||'Could not save.';al.classList.remove('d-none');
      var first=form.querySelector('.is-invalid');if(first)first.focus();
    }).catch(function(){b.classList.remove('loading');b.disabled=false;H.toast('Network error. Please try again.','error')});
  }
  function edit(id){
    H.api(api,{params:{entity:cfg.entity,action:'get',id:id}}).then(function(j){if(j.ok)openForm(j.row);else H.toast(j.message,'error')});
  }
  function del(id){
    var r=rows.filter(function(x){return String(x.id)===String(id)})[0]||{};
    H.confirm({title:'Delete '+cfg.label.toLowerCase()+'?',text:'This will permanently remove '+(r[Object.keys(r).filter(function(k){return /^(name|full_name|title|code|receipt_no|head_name)$/.test(k)})[0]]||'this record')+'. This cannot be undone.',ok:'Delete'}).then(function(y){
      if(!y)return;H.api(api,{params:{entity:cfg.entity,action:'delete'},body:{id:id,_csrf:H.csrf}}).then(function(j){
        H.toast(j.message,j.ok?'success':'error');if(j.ok){if(rows.length===1&&st.page>1)st.page--;load();document.dispatchEvent(new CustomEvent('h360:saved',{detail:{entity:cfg.entity}}))}});
    });
  }

  /* ---------- events ---------- */
  var t;
  root.addEventListener('input',function(e){
    if(e.target.matches('.search input')){clearTimeout(t);var v=e.target.value;t=setTimeout(function(){st.q=v.trim();st.page=1;load()},300)}
  });
  root.addEventListener('change',function(e){
    if(e.target.dataset.f!==undefined){st.filter[e.target.dataset.f]=e.target.value;st.page=1;load()}
    if(e.target.dataset.d){st[e.target.dataset.d]=e.target.value;st.page=1;load()}
  });
  root.addEventListener('click',function(e){
    var th=e.target.closest('th.sortable');
    if(th){var k=th.dataset.sort;if(st.sort===k)st.dir=st.dir==='asc'?'desc':'asc';else{st.sort=k;st.dir='asc'}st.page=1;load();return}
    var p=e.target.closest('[data-p]');if(p&&!p.disabled){st.page=+p.dataset.p;load();root.scrollIntoView({behavior:'smooth',block:'start'});return}
    var a=e.target.closest('[data-act]');if(!a)return;
    switch(a.dataset.act){
      case 'add':openForm(null);break;
      case 'edit':edit(a.dataset.id);break;
      case 'del':del(a.dataset.id);break;
      case 'retry':load();break;
      case 'clear':st.q='';st.filter={};st.from='';st.to='';st.page=1;root.querySelector('.search input').value='';root.querySelectorAll('select[data-f]').forEach(function(s){s.value=''});root.querySelectorAll('input[data-d]').forEach(function(s){s.value=''});load();break;
      case 'export':{var p2=params();delete p2.page;delete p2.per_page;p2.action='export';window.location=H.url(api)+'?'+new URLSearchParams(p2).toString();break}
    }
  });
  root._crud={reload:load,openForm:openForm};
  build();load();
}
document.querySelectorAll('[data-crud]').forEach(Crud);
})();
