/* Opens the "new" form when a page is loaded with ?new=1 (dashboard quick actions), and pre-fills search from ?q= / low filter from ?low=1 */
(function(){
var p=new URLSearchParams(location.search),r=document.querySelector('[data-crud]');if(!r)return;
setTimeout(function(){
  if(p.get('q')){var i=r.querySelector('.search input');if(i){i.value=p.get('q');i.dispatchEvent(new Event('input',{bubbles:true}))}}
  if(p.get('low')==='1'){var s=r.querySelector('select[data-f="low"]');if(s){s.value='1';s.dispatchEvent(new Event('change',{bubbles:true}))}}
  if(p.get('new')==='1'&&r._crud){r._crud.openForm(null);history.replaceState(null,'',location.pathname)}
},60);
})();
