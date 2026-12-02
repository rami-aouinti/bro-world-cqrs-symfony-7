import {useLocale} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {api} from '../shared/api';
export function SearchSuggestions({value,onChange}){
 const {t}=useLocale();const [items,setItems]=useState([]),[open,setOpen]=useState(false);
 useEffect(()=>{let active=true;const controller=new AbortController();setItems([]);const q=value.trim();if(q.length<2||!open)return;const t=setTimeout(()=>api('/api/catalog/public/suggestions?'+new URLSearchParams({q}),{signal:controller.signal}).then(d=>{if(active)setItems(d.items||[])}).catch(()=>{}),350);return()=>{active=false;controller.abort();clearTimeout(t)}},[value,open]);
 return <div className="search-autocomplete" onBlur={e=>{if(!e.currentTarget.contains(e.relatedTarget))setOpen(false)}} onKeyDown={e=>{if(e.key==='Escape')setOpen(false);if(e.key==='Enter'&&e.target.tagName==='INPUT')setOpen(false)}}><input type="search" aria-label={t("search")} placeholder={t("search")+"…"} value={value} onFocus={()=>setOpen(true)} onChange={e=>{setOpen(true);onChange(e.target.value)}} autoComplete="off"/>{open&&items.length>0&&<div className="search-suggestions" aria-label={t("Suggestions de produits")}>{items.map(p=><Link key={p.id} to={p.canonical_path} onClick={()=>setOpen(false)}>{p.name}<small>{p.sku}</small></Link>)}</div>}</div>
}
