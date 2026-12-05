import {useLayoutEffect,useRef} from 'react';
import {useLocation,useNavigationType} from 'react-router-dom';
import {resetPageScroll} from '../scroll-reset.js';

// Store only catalogue history entries; other routes retain the original reset behaviour.
export function ScrollToTop({restoreCatalog=false}){
  const {pathname,search,key}=useLocation(),navigation=useNavigationType();
  const positions=useRef(new Map());
  useLayoutEffect(()=>{
    const previous=window.history.scrollRestoration;
    window.history.scrollRestoration='manual';
    return ()=>{window.history.scrollRestoration=previous;};
  },[]);
  const catalog=restoreCatalog&&pathname.replace(/\/$/,'')==='/catalog';
  const resetKey=catalog?key:pathname;
  useLayoutEffect(()=>{
    if(!catalog){resetPageScroll(window,document);return}
    const saved=navigation==='POP'?positions.current.get(key):undefined;
    resetPageScroll(window,document);
    let restoring=Boolean(saved),frame=0,timeout=0,observer;
    const record=()=>{
      if(restoring)return;
      positions.current.set(key,{top:window.scrollY,containers:[...document.querySelectorAll('[data-scroll-container]')].map(el=>el.scrollTop)});
      if(positions.current.size>100)positions.current.delete(positions.current.keys().next().value);
    };
    const stop=()=>{restoring=false;observer?.disconnect();cancelAnimationFrame(frame);clearTimeout(timeout)};
    const apply=()=>{
      if(!restoring)return;
      window.scrollTo({top:saved.top,left:0,behavior:'instant'});
      const containers=[...document.querySelectorAll('[data-scroll-container]')];
      containers.forEach((el,i)=>el.scrollTo({top:saved.containers[i]||0,left:0,behavior:'instant'}));
      if(Math.abs(window.scrollY-saved.top)<2&&containers.every((el,i)=>Math.abs(el.scrollTop-(saved.containers[i]||0))<2))stop();
    };
    if(saved){
      frame=requestAnimationFrame(apply);
      if(typeof ResizeObserver!=='undefined'){observer=new ResizeObserver(apply);observer.observe(document.body);document.querySelectorAll('[data-scroll-container]').forEach(el=>observer.observe(el))}
      timeout=setTimeout(()=>{apply();stop()},5000);
    }
    const interrupt=()=>{if(restoring){stop();record()}};
    window.addEventListener('scroll',record,true);
    window.addEventListener('wheel',interrupt,{passive:true});
    window.addEventListener('touchstart',interrupt,{passive:true});
    window.addEventListener('keydown',interrupt);
    return ()=>{stop();window.removeEventListener('scroll',record,true);window.removeEventListener('wheel',interrupt);window.removeEventListener('touchstart',interrupt);window.removeEventListener('keydown',interrupt)};
  },[resetKey,catalog]);
  return null;
}
