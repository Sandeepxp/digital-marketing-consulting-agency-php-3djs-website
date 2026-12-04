(function(){
'use strict';
var d=document,root=d.documentElement,$=function(s,c){return(c||d).querySelector(s)},$$=function(s,c){return Array.prototype.slice.call((c||d).querySelectorAll(s))};
/* theme */
var tg=$('#tg');tg&&tg.addEventListener('click',function(){var n=root.getAttribute('data-theme')==='dark'?'light':'dark';root.setAttribute('data-theme',n);try{localStorage.setItem('nx-theme',n)}catch(e){}});
/* header shadow */
var hdr=$('.hdr');function sc(){hdr&&hdr.classList.toggle('sc',scrollY>8)}addEventListener('scroll',sc,{passive:true});sc();
/* mega + region dropdowns */
function closeAll(except){$$('.hasm.open,.rgn.open').forEach(function(x){if(x!==except){x.classList.remove('open');var b=$('button',x);b&&b.setAttribute('aria-expanded','false')}})}
$$('.hasm>button,.rgn>button').forEach(function(b){b.addEventListener('click',function(e){e.stopPropagation();var p=b.parentNode,o=!p.classList.contains('open');closeAll(p);p.classList.toggle('open',o);b.setAttribute('aria-expanded',o)})});
d.addEventListener('click',function(e){if(!e.target.closest('.hasm,.rgn'))closeAll()});
d.addEventListener('keydown',function(e){if(e.key==='Escape'){closeAll();setDrawer(false)}});
/* mobile drawer */
var bg=$('#burger');function setDrawer(o){root.classList.toggle('drawer-open',o);bg&&bg.setAttribute('aria-expanded',o);d.body.style.overflow=o?'hidden':''}
bg&&bg.addEventListener('click',function(){setDrawer(!root.classList.contains('drawer-open'))});
$$('.menu a').forEach(function(a){a.addEventListener('click',function(){setDrawer(false)})});
/* remember region on switch */
$$('.rlist a').forEach(function(a){a.addEventListener('click',function(){try{var r=a.getAttribute('data-r'),mk=r==='in'?'in':'us',x='; path=/; max-age=7776000; samesite=lax';d.cookie='rg='+r+x;d.cookie='m='+mk+x}catch(e){}})});
/* reveal on scroll */
var rv=$$('.rv');
if('IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{rootMargin:'0px 0px -8% 0px',threshold:.05});rv.forEach(function(x){io.observe(x)})}else rv.forEach(function(x){x.classList.add('in')});
/* pillar tabs */
var tabs=$$('.ptab');tabs.forEach(function(t,i){t.addEventListener('click',function(){tabs.forEach(function(x){x.setAttribute('aria-selected',x===t)});$$('.ppanel').forEach(function(p){p.classList.toggle('on',p.id===t.getAttribute('aria-controls'))});t.focus()});t.addEventListener('keydown',function(e){var n=e.key==='ArrowRight'?1:e.key==='ArrowLeft'?-1:0;if(n){tabs[(i+n+tabs.length)%tabs.length].click()}})});
/* help chips */
var help=$('#help'),go=$('#helpgo');
if(help&&go){help.addEventListener('click',function(e){var c=e.target.closest('.chip');if(!c)return;var on=c.getAttribute('aria-pressed')!=='true';$$('.chip',help).forEach(function(x){x.setAttribute('aria-pressed','false')});c.setAttribute('aria-pressed',on);if(on)go.setAttribute('href',c.getAttribute('data-href'))})}
/* Instagram embeds: lazy, never when Save-Data */
var sd=navigator.connection&&navigator.connection.saveData;
function loadIg(el){if(el.dataset.l)return;el.dataset.l=1;var f=d.createElement('iframe');f.src=el.dataset.embed;f.loading='lazy';f.title='Instagram';f.setAttribute('allowtransparency','true');f.setAttribute('scrolling','no');el.appendChild(f);el.classList.add('on');var b=$('.sl',el);b&&b.remove()}
$$('.sv.ig').forEach(function(el){var b=$('.sl',el);b&&b.addEventListener('click',function(){loadIg(el)});if(!sd&&'IntersectionObserver' in window){var o=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){loadIg(el);o.disconnect()}})},{rootMargin:'250px'});o.observe(el)}});
/* own videos */
$$('.sv.vid').forEach(function(w){var v=$('video',w),b=$('.sp',w);function t(){if(v.paused){$$('.sv.vid video').forEach(function(o){o!==v&&o.pause()});v.muted=false;v.play();w.classList.add('on');v.controls=true}else{v.pause();w.classList.remove('on')}}b.addEventListener('click',t);v.addEventListener('ended',function(){w.classList.remove('on')})});
/* booking date min */
var sdte=$('#sd');if(sdte){var t=new Date(Date.now()+864e5);sdte.min=t.toISOString().slice(0,10);if(!sdte.value)sdte.value=sdte.min}
/* back to top */
})();
