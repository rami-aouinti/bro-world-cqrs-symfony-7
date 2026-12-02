import {useLocale} from '../shared/locale';
import React,{useEffect,useState,useId} from 'react';
import {useNavigate} from 'react-router-dom';
import {Search,ArrowUpRight,LoaderCircle} from 'lucide-react';
import {api} from '../shared/api';

function useSuggestions(value,enabled){
 const query=value.trim();
 const [result,setResult]=useState({query:'',items:[],status:'idle'});
 useEffect(()=>{
  if(!enabled||query.length<2)return;
  const controller=new AbortController();
  const timer=setTimeout(()=>{
   setResult({query,items:[],status:'loading'});
   api('/api/catalog/public/suggestions?'+new URLSearchParams({q:query}),{signal:controller.signal})
    .then(d=>{if(!controller.signal.aborted)setResult({query,items:Array.isArray(d?.items)?d.items.slice(0,8):[],status:'ready'})})
    .catch(()=>{if(!controller.signal.aborted)setResult({query,items:[],status:'error'})});
  },250);
  return()=>{clearTimeout(timer);controller.abort()};
 },[query,enabled]);
 return enabled&&query.length>=2?(result.query===query?result:{query,items:[],status:'loading'}):{items:[],status:'idle'};
}

export function SearchSuggestions({value,onChange}){
 const {t}=useLocale(),navigate=useNavigate(),id=useId();
 const [open,setOpen]=useState(false),[active,setActive]=useState(-1);
 const {items,status}=useSuggestions(value,open);
 const expanded=open&&items.length>0;
 const index=active>=0&&active<items.length?active:-1;
 const choose=p=>{setOpen(false);setActive(-1);navigate(p.canonical_path||'/products/'+encodeURIComponent(p.id))};
 const close=()=>{setOpen(false);setActive(-1)};
 function keyDown(e){
  if(e.key==='Escape'){e.preventDefault();close();return}
  if(e.key==='ArrowDown'||e.key==='ArrowUp'){
   if(!open){setOpen(true);return}
   if(!items.length)return;
   e.preventDefault();
   const direction=e.key==='ArrowDown'?1:-1;
   setActive(i=>i<0?(direction===1?0:items.length-1):(i+direction+items.length)%items.length);
  }else if(e.key==='Enter'){
   if(expanded&&index>=0){e.preventDefault();choose(items[index])}else close();
  }
 }
 return <div className="search-autocomplete" onBlur={e=>{if(!e.currentTarget.contains(e.relatedTarget))close()}}>
  <input type="search" role="combobox" aria-autocomplete="list" aria-expanded={expanded} aria-controls={id} aria-activedescendant={expanded&&index>=0?id+'-'+index:undefined} aria-label={t('search')} placeholder={t('search')+'…'} value={value} onFocus={()=>setOpen(true)} onChange={e=>{setActive(-1);setOpen(true);onChange(e.target.value)}} onKeyDown={keyDown} autoComplete="off"/>
  {open&&status!=='idle'&&<div className="search-suggestions">
   {status==='loading'&&<div className="suggestion-message" role="status"><LoaderCircle size={16}/>{t('Chargement des produits')}</div>}
   {status==='ready'&&!items.length&&<div className="suggestion-message" role="status">{t('Aucun produit trouvé')}</div>}
   {status==='error'&&<div className="suggestion-message" role="status">{t('Réessayer')}</div>}
   <div id={id} role="listbox" aria-label={t('Suggestions de produits')}>
    {items.map((p,i)=><div id={id+'-'+i} key={p.id} role="option" aria-selected={index===i} className="suggestion-option" onPointerDown={e=>e.preventDefault()} onClick={()=>choose(p)} onMouseEnter={()=>setActive(i)}><Search size={16} aria-hidden="true"/><span><strong>{p.name}</strong>{p.sku&&<small>{p.sku}</small>}</span><ArrowUpRight size={14} aria-hidden="true"/></div>)}
   </div>
  </div>}
 </div>
}
