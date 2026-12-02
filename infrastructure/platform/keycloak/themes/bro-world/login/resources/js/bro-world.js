// Only the explicitly trusted local Shop receives presentation messages.
(function(){
 if(window.parent===window)return;
 const shop='http://localhost:5173';
 document.documentElement.classList.add('bw-embedded');
 const send=(type,extra={})=>window.parent.postMessage({type,...extra},shop);
 window.addEventListener('message',function(event){
  if(event.origin!==shop||event.source!==window.parent||event.data?.type!=='bro-world:theme')return;
  const dark=event.data.theme==='dark';
  document.documentElement.classList.toggle('pf-v5-theme-dark',dark);
  document.documentElement.style.colorScheme=dark?'dark':'light';
 });
 function ready(){
  const target=document.querySelector('.pf-v5-c-login__main')||document.body;
  const resize=()=>send('bro-world:auth-height',{height:target.getBoundingClientRect().height+12});
  send('bro-world:auth-ready');resize();
  if(typeof ResizeObserver!=='undefined')new ResizeObserver(resize).observe(target);
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready,{once:true});else ready();
})();
