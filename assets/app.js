(function(){
  var d=document.documentElement,t=document.getElementById('tg');
  if(t)t.onclick=function(){var n=d.dataset.theme==='light'?'dark':'light';d.dataset.theme=n;try{localStorage.setItem('nx-theme',n)}catch(e){}};
  document.querySelectorAll('[data-copy]').forEach(function(b){b.onclick=function(){navigator.clipboard&&navigator.clipboard.writeText(b.dataset.copy);var o=b.textContent;b.textContent='Copied ✓';setTimeout(function(){b.textContent=o},1400)}});
  document.querySelectorAll('[data-confirm]').forEach(function(f){f.addEventListener('submit',function(e){if(!confirm(f.dataset.confirm))e.preventDefault()})});
})();
