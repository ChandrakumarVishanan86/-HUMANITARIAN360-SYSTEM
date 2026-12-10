(function(){
var H=window.H360;
document.querySelectorAll('[data-icon]').forEach(function(el){el.outerHTML=H.notifIcon(el.dataset.icon)});
var post=function(action,id){return H.api('api/notifications.php',{params:{action:action,id:id},body:{x:1}})};
document.getElementById('n-readall').addEventListener('click',function(){post('read_all').then(function(){H.toast('All notifications marked as read','success');setTimeout(function(){location.reload()},500)})});
document.getElementById('n-clear').addEventListener('click',function(){H.confirm({title:'Clear read notifications?',text:'Read notifications will be permanently removed.',ok:'Clear'}).then(function(y){if(y)post('clear').then(function(j){H.toast(j.message,'success');setTimeout(function(){location.reload()},500)})})});
document.getElementById('n-list').addEventListener('click',function(e){
  var d=e.target.closest('[data-del]');if(d){post('delete',d.dataset.del).then(function(){var r=d.closest('.notif-item');r.style.transition='opacity .25s';r.style.opacity=0;setTimeout(function(){r.remove()},250)});return}
  var a=e.target.closest('[data-nid]');if(a)post('read',a.dataset.nid);
});
})();
