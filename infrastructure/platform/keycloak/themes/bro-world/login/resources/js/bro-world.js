// Embedded presentation only; never read credentials or change the OIDC flow.
(function(){
 if(window.parent===window)return;
 const shop='http://localhost:5173',root=document.documentElement;
 root.classList.add('bw-embedded');
 const send=(type,extra={})=>window.parent.postMessage({type,...extra},shop);
 let mode=null,measure=()=>{};
 function classify(){
  const login=!!document.querySelector('#kc-form-login'),register=!!document.querySelector('#kc-register-form');
  root.classList.toggle('bw-primary-form',(mode==='login'&&login)||(mode==='register'&&register));
 }
 window.addEventListener('message',function(event){
  if(event.origin!==shop||event.source!==window.parent||event.data?.type!=='bro-world:theme')return;
  const dark=event.data.theme==='dark';
  mode=event.data.mode;
  root.dataset.bwTheme=dark?'dark':'light';
  root.classList.toggle('pf-v5-theme-dark',dark);
  root.style.colorScheme=dark?'dark':'light';
  classify();requestAnimationFrame(measure);
 });
 function ready(){
  const target=document.querySelector('.pf-v5-c-login__main')||document.body;
  let previous=0;
  measure=()=>{const h=Math.ceil(target.getBoundingClientRect().height+2);if(h>0&&h!==previous){previous=h;send('bro-world:auth-height',{height:h})}};
  send('bro-world:auth-ready');measure();
  if(typeof ResizeObserver!=='undefined')new ResizeObserver(measure).observe(target);
  if(document.fonts?.ready)document.fonts.ready.then(measure);
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready,{once:true});else ready();
})();
