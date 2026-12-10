/* HUMANITARIAN360 animated auth pages */
(function(){
'use strict';
var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* password toggle + submit state */
document.querySelectorAll('[data-pw-toggle]').forEach(function(b){
  b.addEventListener('click',function(){var i=b.parentElement.querySelector('input');var show=i.type==='password';i.type=show?'text':'password';b.querySelector('i').className='bi bi-'+(show?'eye-slash':'eye')});
});
document.querySelectorAll('[data-auth-form]').forEach(function(f){
  f.addEventListener('submit',function(){
    var b=f.querySelector('button[type=submit]');
    if(b&&!b.classList.contains('loading')){b.classList.add('loading');var s=b.querySelector('span');if(s&&b.dataset.loadingText)s.textContent=b.dataset.loadingText;setTimeout(function(){b.disabled=true},0)}
  });
});
/* ripple on buttons */
document.querySelectorAll('.auth-card .btn').forEach(function(b){
  b.addEventListener('pointerdown',function(e){var r=b.getBoundingClientRect(),d=Math.max(r.width,r.height),s=document.createElement('span');
    s.className='ripple';s.style.cssText='width:'+d+'px;height:'+d+'px;left:'+(e.clientX-r.left-d/2)+'px;top:'+(e.clientY-r.top-d/2)+'px';b.appendChild(s);setTimeout(function(){s.remove()},650)});
});
/* shake card when the server returned an error */
var card=document.getElementById('auth-card');
if(card&&card.querySelector('.alert-danger')){card.classList.add('shake');setTimeout(function(){card.classList.remove('shake')},700)}
/* click a demo row to fill the form */
var demo=document.querySelector('.demo-box');
if(demo){demo.querySelectorAll('tr').forEach(function(tr){tr.addEventListener('click',function(){
  var c=tr.querySelectorAll('code');if(c.length<2)return;var e=document.getElementById('email'),p=document.getElementById('password');if(e&&p){e.value=c[0].textContent;p.value=c[1].textContent;p.focus()}})});
  var note=document.createElement('div');note.className='small text-muted mt-2';note.textContent='Tip: click a row to fill the form.';demo.appendChild(note)}
/* success morph on valid login submit */
var lf=document.querySelector('form[data-auth-form]');
if(lf&&document.getElementById('password')&&document.getElementById('email')&&!reduce){
  lf.addEventListener('submit',function(){var b=lf.querySelector('button[type=submit]');setTimeout(function(){b.classList.add('done')},650)});
}
if(reduce)return;

/* rotating headline word */
var rot=document.getElementById('rotator');
if(rot){
  var words=['response','beneficiary','donation','volunteer','delivery'],i=0;
  setInterval(function(){
    var cur=rot.querySelector('.rot-word');if(!cur)return;cur.classList.add('out');
    setTimeout(function(){i=(i+1)%words.length;var n=document.createElement('span');n.className='rot-word';n.textContent=words[i];rot.replaceChild(n,cur)},330);
  },2600);
}
/* count-up on glass cards */
document.querySelectorAll('[data-count-to]').forEach(function(el,k){
  var to=+el.dataset.countTo,t0=null,delay=900+k*200,dur=1800;
  setTimeout(function(){requestAnimationFrame(function step(t){if(!t0)t0=t;var p=Math.min((t-t0)/dur,1),e=1-Math.pow(1-p,4);el.textContent=Math.round(to*e).toLocaleString('en-US');if(p<1)requestAnimationFrame(step)})},delay);
});
/* parallax tilt for glass cards */
var hero=document.getElementById('auth-hero'),stack=document.getElementById('glass-stack');
if(hero&&stack){
  hero.addEventListener('pointermove',function(e){var r=hero.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;
    stack.querySelectorAll('.glass').forEach(function(g,n){var k=(n+1)*6;g.style.transform='translate('+(-x*k)+'px,'+(-y*k)+'px) rotateY('+(x*8)+'deg) rotateX('+(-y*8)+'deg)'})});
  hero.addEventListener('pointerleave',function(){stack.querySelectorAll('.glass').forEach(function(g){g.style.transform=''})});
}
/* particle network */
var cv=document.getElementById('auth-canvas');
if(cv&&cv.getContext&&cv.offsetParent!==null){
  var ctx=cv.getContext('2d'),W=0,H=0,dpr=Math.min(window.devicePixelRatio||1,2),pts=[],mouse={x:-999,y:-999},raf=0,running=true;
  function size(){var r=cv.getBoundingClientRect();W=r.width;H=r.height;cv.width=W*dpr;cv.height=H*dpr;ctx.setTransform(dpr,0,0,dpr,0,0);
    var n=Math.max(28,Math.min(80,Math.round(W*H/16000)));pts=[];for(var i=0;i<n;i++)pts.push({x:Math.random()*W,y:Math.random()*H,vx:(Math.random()-.5)*.35,vy:(Math.random()-.5)*.35,r:Math.random()*1.6+.8,p:Math.random()*6.28})}
  function frame(){
    ctx.clearRect(0,0,W,H);var L=125;
    for(var i=0;i<pts.length;i++){var a=pts[i];a.x+=a.vx;a.y+=a.vy;a.p+=.03;if(a.x<0||a.x>W)a.vx*=-1;if(a.y<0||a.y>H)a.vy*=-1;
      var dx=a.x-mouse.x,dy=a.y-mouse.y,d=Math.sqrt(dx*dx+dy*dy);if(d<140){a.x+=dx/d*1.1;a.y+=dy/d*1.1}
      for(var j=i+1;j<pts.length;j++){var b=pts[j],ex=a.x-b.x,ey=a.y-b.y,dd=ex*ex+ey*ey;if(dd<L*L){var al=(1-Math.sqrt(dd)/L)*.35;ctx.strokeStyle='rgba(180,235,255,'+al+')';ctx.lineWidth=1;ctx.beginPath();ctx.moveTo(a.x,a.y);ctx.lineTo(b.x,b.y);ctx.stroke()}}
      ctx.fillStyle='rgba(255,255,255,'+(.55+Math.sin(a.p)*.3)+')';ctx.beginPath();ctx.arc(a.x,a.y,a.r,0,6.283);ctx.fill();
    }
    if(mouse.x>-900){var g=ctx.createRadialGradient(mouse.x,mouse.y,0,mouse.x,mouse.y,150);g.addColorStop(0,'rgba(127,240,228,.22)');g.addColorStop(1,'rgba(127,240,228,0)');ctx.fillStyle=g;ctx.fillRect(mouse.x-150,mouse.y-150,300,300)}
    raf=running?requestAnimationFrame(frame):0;
  }
  size();frame();
  window.addEventListener('resize',function(){size()});
  var hr=document.getElementById('auth-hero');
  hr.addEventListener('pointermove',function(e){var r=cv.getBoundingClientRect();mouse.x=e.clientX-r.left;mouse.y=e.clientY-r.top});
  hr.addEventListener('pointerleave',function(){mouse.x=mouse.y=-999});
  document.addEventListener('visibilitychange',function(){running=!document.hidden;if(running&&!raf)frame()});
}
})();
