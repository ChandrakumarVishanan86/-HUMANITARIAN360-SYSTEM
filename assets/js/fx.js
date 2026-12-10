/* HUMANITARIAN360 — motion layer (no inline code; CSP safe) */
(function(){
'use strict';
var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var coarse=window.matchMedia&&window.matchMedia('(pointer: coarse)').matches;
function $all(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s))}

/* nav stagger index */
$all('.sidebar .nav-link-item').forEach(function(a,i){a.style.setProperty('--i',i)});

/* ambient orbs */
if(!reduce){['o1','o2'].forEach(function(c){var d=document.createElement('div');d.className='bg-orb '+c;d.setAttribute('aria-hidden','true');document.body.appendChild(d)})}

/* scroll reveal for panels below the fold */
function setupReveal(root){
  if(reduce||!('IntersectionObserver' in window))return;
  var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('fx-in');io.unobserve(e.target)}})},{rootMargin:'0px 0px -6% 0px',threshold:.06});
  $all('.content .panel',root).forEach(function(p,i){
    if(p.classList.contains('fx-reveal')||p.closest('.modal'))return;
    var r=p.getBoundingClientRect();
    if(r.top>window.innerHeight*.9){p.classList.add('fx-reveal');p.style.transitionDelay=(i%3)*70+'ms';io.observe(p)}
  });
}
setupReveal();

/* stat-card spotlight + tilt (delegated; cards are rendered by AJAX) */
if(!reduce&&!coarse){
  var raf=0;
  document.addEventListener('pointermove',function(ev){
    var c=ev.target.closest&&ev.target.closest('.stat-card');if(!c)return;
    if(raf)return;raf=requestAnimationFrame(function(){raf=0;
      var r=c.getBoundingClientRect(),x=ev.clientX-r.left,y=ev.clientY-r.top;
      c.style.setProperty('--mx',x+'px');c.style.setProperty('--my',y+'px');
      c.style.transform='perspective(700px) rotateX('+((y/r.height-.5)*-5).toFixed(2)+'deg) rotateY('+((x/r.width-.5)*6).toFixed(2)+'deg) translateY(-3px)';
    });
  },{passive:true});
  document.addEventListener('pointerout',function(ev){var c=ev.target.closest&&ev.target.closest('.stat-card');if(c&&!c.contains(ev.relatedTarget))c.style.transform=''},{passive:true});
}

/* ripple on buttons */
document.addEventListener('click',function(ev){
  var b=ev.target.closest&&ev.target.closest('.btn');if(!b||reduce||b.disabled)return;
  var r=b.getBoundingClientRect(),s=Math.max(r.width,r.height),sp=document.createElement('span');
  sp.className='ripple';sp.style.cssText='width:'+s+'px;height:'+s+'px;left:'+(ev.clientX-r.left-s/2)+'px;top:'+(ev.clientY-r.top-s/2)+'px';
  b.appendChild(sp);setTimeout(function(){sp.remove()},650);
});

/* page leave transition */
if(!reduce){
  document.addEventListener('click',function(ev){
    var a=ev.target.closest&&ev.target.closest('a[href]');
    if(!a||ev.defaultPrevented||ev.button!==0||ev.metaKey||ev.ctrlKey||ev.shiftKey||ev.altKey)return;
    if(a.target&&a.target!=='_self')return;
    if(a.hasAttribute('download')||a.hasAttribute('data-bs-toggle')||a.hasAttribute('data-confirm-logout')||a.hasAttribute('data-no-leave'))return;
    var h=a.getAttribute('href');if(!h||h.charAt(0)==='#'||/^(javascript|mailto|tel):/i.test(h))return;
    if(a.origin!==location.origin)return;
    if(a.pathname===location.pathname&&a.search===location.search)return;
    if(/export|logout|download|print/i.test(a.pathname+a.search))return;
    document.body.classList.add('leaving');if(window.H&&H.progress)H.progress.start();
  });
  window.addEventListener('pageshow',function(){document.body.classList.remove('leaving');if(window.H&&H.progress)H.progress.done()});
}

/* live clock */
var clocks=$all('[data-clock]');
function tick(){var t=new Date().toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit',second:'2-digit'});clocks.forEach(function(c){c.textContent=t})}
if(clocks.length){tick();setInterval(tick,1000)}

/* hero particle network */
var cv=document.getElementById('hero-canvas');
if(cv&&!reduce){
  var ctx=cv.getContext('2d'),W,Hh,pts=[],run=true,dpr=Math.min(window.devicePixelRatio||1,2);
  function size(){var r=cv.parentNode.getBoundingClientRect();W=r.width;Hh=r.height;cv.width=W*dpr;cv.height=Hh*dpr;ctx.setTransform(dpr,0,0,dpr,0,0);
    var n=Math.max(18,Math.min(48,Math.round(W/28)));pts=[];for(var i=0;i<n;i++)pts.push({x:Math.random()*W,y:Math.random()*Hh,vx:(Math.random()-.5)*.35,vy:(Math.random()-.5)*.35})}
  size();window.addEventListener('resize',size);
  document.addEventListener('visibilitychange',function(){run=!document.hidden;if(run)frame()});
  function frame(){
    if(!run||cv.offsetParent===null&&false)return;
    ctx.clearRect(0,0,W,Hh);
    for(var i=0;i<pts.length;i++){var p=pts[i];p.x+=p.vx;p.y+=p.vy;if(p.x<0||p.x>W)p.vx*=-1;if(p.y<0||p.y>Hh)p.vy*=-1;
      ctx.fillStyle='rgba(255,255,255,.7)';ctx.beginPath();ctx.arc(p.x,p.y,1.6,0,6.283);ctx.fill();
      for(var j=i+1;j<pts.length;j++){var q=pts[j],dx=p.x-q.x,dy=p.y-q.y,d=dx*dx+dy*dy;
        if(d<12100){ctx.strokeStyle='rgba(255,255,255,'+(.28*(1-d/12100)).toFixed(3)+')';ctx.lineWidth=1;ctx.beginPath();ctx.moveTo(p.x,p.y);ctx.lineTo(q.x,q.y);ctx.stroke()}}}
    requestAnimationFrame(frame);
  }
  frame();
}
})();
