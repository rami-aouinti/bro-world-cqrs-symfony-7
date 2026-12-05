import {useEffect,useRef} from 'react';
// No overlapping requests, no background-tab traffic, cancellation on unmount.
export function useVisibleRefresh(enabled,refresh,interval=15000){
 const latest=useRef(refresh);
 useEffect(()=>{latest.current=refresh},[refresh]);
 useEffect(()=>{
  if(!enabled)return;
  let stopped=false,timer,controller;
  const clear=()=>{clearTimeout(timer);controller?.abort()};
  const schedule=()=>{if(!stopped&&!document.hidden)timer=setTimeout(run,interval)};
  async function run(){
   if(stopped||document.hidden||controller)return;
   const current=new AbortController();controller=current;
   try{await latest.current(current.signal)}catch{}finally{if(controller===current)controller=null;if(!stopped)schedule()}
  }
  const visibility=()=>{clear();if(!document.hidden&&!controller)schedule()};
  document.addEventListener('visibilitychange',visibility);schedule();
  return()=>{stopped=true;clear();document.removeEventListener('visibilitychange',visibility)};
 },[enabled,interval]);
}
