import {normalizeSearch,normalizeSearchHistory,rememberSearch} from './search-model.js';
import {useLocale} from '../shared/locale';
import React,{useState,useId,useEffect,useRef} from 'react';
import {useNavigate} from 'react-router-dom';
import {Search,ArrowUpRight,LoaderCircle,Clock,Trash2} from 'lucide-react';
import {useSuggestions} from './catalog-hooks';

const historyKey='bw.search-history.v1';
function readHistory(){try{return normalizeSearchHistory(JSON.parse(sessionStorage.getItem(historyKey)||'[]'))}catch{return []}}
export function saveSearch(value){try{sessionStorage.setItem(historyKey,JSON.stringify(rememberSearch(readHistory(),value)))}catch{}}
export function SearchSuggestions({value,onChange,onSearch}){
 const {t}=useLocale(),navigate=useNavigate(),id=useId();
 const [open,setOpen]=useState(false),[active,setActive]=useState(-1),[history,setHistory]=useState(readHistory);
 const recent=open&&!normalizeSearch(value)&&history.length>0;
 const {items,status,retry}=useSuggestions(value,open);
 const list=useRef(null);
 const expanded=open&&items.length>0;
 const index=active>=0&&active<items.length?active:-1;
 useEffect(()=>{if(index>=0)list.current?.children[index]?.scrollIntoView({block:'nearest'})},[index,items.length]);
 const choose=p=>{saveSearch(value);setOpen(false);setActive(-1);navigate(p.canonical_path||'/products/'+encodeURIComponent(p.id))};
 const close=()=>{setOpen(false);setActive(-1)};
 function keyDown(e){
  if(e.key==='Escape'){e.preventDefault();close();return}
  if(e.key==='ArrowDown'||e.key==='ArrowUp'){
   if(!open){e.preventDefault();setOpen(true);return}
   if(!items.length)return;
   e.preventDefault();
   const direction=e.key==='ArrowDown'?1:-1;
   setActive(i=>i<0?(direction===1?0:items.length-1):(i+direction+items.length)%items.length);
  }else if(e.key==='Enter'){
   if(expanded&&index>=0){e.preventDefault();choose(items[index])}else close();
  }
 }
 return <div className="search-autocomplete" onBlur={e=>{if(!e.currentTarget.contains(e.relatedTarget))close()}}>
  <input type="search" role="combobox" aria-autocomplete="list" aria-expanded={expanded} aria-controls={open&&status!=='idle'?id:undefined} aria-activedescendant={expanded&&index>=0?id+'-'+index:undefined} aria-label={t('search')} placeholder={t('search')+'…'} value={value} onFocus={()=>{setHistory(readHistory());setOpen(true)}} onChange={e=>{setActive(-1);setOpen(true);onChange(e.target.value)}} onKeyDown={keyDown} autoComplete="off"/>
  {recent&&<div className="search-suggestions bw-recent-search"><div className="bw-recent-search-heading"><strong>{t('Recent searches')}</strong><button type="button" className="secondary" aria-label={t('Effacer l’historique')} onClick={()=>{try{sessionStorage.removeItem(historyKey)}catch{}setHistory([])}}><Trash2 size={15}/></button></div>{history.map(term=><button type="button" className="suggestion-option" key={term} onClick={()=>{close();onChange(term);onSearch?.(term)}}><Clock size={16} aria-hidden="true"/><span>{term}</span><ArrowUpRight size={14} aria-hidden="true"/></button>)}</div>}
  {open&&status!=='idle'&&<div className="search-suggestions">
   {status==='loading'&&<div className="suggestion-message" role="status"><LoaderCircle size={16}/>{t('Chargement des produits')}</div>}
   {status==='ready'&&!items.length&&<div className="suggestion-message" role="status">{t('Aucun produit trouvé')}</div>}
   {status==='error'&&<div className="suggestion-message" role="status"><button type="button" className="secondary" onMouseDown={e=>e.preventDefault()} onClick={retry}>{t('Réessayer')}</button></div>}
   <div ref={list} id={id} role="listbox" aria-label={t('Suggestions de produits')}>
    {items.map((p,i)=><div id={id+'-'+i} key={p.id} role="option" aria-selected={index===i} className="suggestion-option" onPointerDown={e=>e.preventDefault()} onClick={()=>choose(p)} onMouseEnter={()=>setActive(i)}><Search size={16} aria-hidden="true"/><span><strong>{p.name}</strong>{p.sku&&<small>{p.sku}</small>}</span><ArrowUpRight size={14} aria-hidden="true"/></div>)}
   </div>
   {status==='ready'&&normalizeSearch(value)&&<button type="button" className="suggestion-option bw-search-all" onClick={()=>{close();onSearch?.(value)}}><Search size={16}/><span>{t('Tout voir')} · {normalizeSearch(value)}</span><ArrowUpRight size={14}/></button>}
  </div>}
 </div>
}
