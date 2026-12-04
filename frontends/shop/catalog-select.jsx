import React,{useEffect,useRef,useState} from 'react';
import {useLocation,useNavigate} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {api} from '../shared/api';

export function CatalogSelect({label,value,onChange,options}){
 return <select className="catalog-select" aria-label={label} value={value} onChange={e=>onChange(e.target.value)}>{options.map(option=><option key={option.value} value={option.value} disabled={option.disabled}>{option.label}</option>)}</select>;
}

export function CategoryCommand(){
 const {t}=useLocale(),navigate=useNavigate(),location=useLocation();
 const dialog=useRef(null),trigger=useRef(null),input=useRef(null);
 const [open,setOpen]=useState(false),[items,setItems]=useState([]),[query,setQuery]=useState(''),[status,setStatus]=useState('loading');
 useEffect(()=>{const key=e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();setOpen(v=>!v)}};window.addEventListener('keydown',key);return()=>window.removeEventListener('keydown',key)},[]);
 useEffect(()=>{if(!open){if(dialog.current?.open){dialog.current.close();trigger.current?.focus()}return}setQuery('');dialog.current?.showModal();input.current?.focus();let active=true;setStatus('loading');api('/api/catalog/public/categories').then(data=>{if(active){setItems(data.items||[]);setStatus('ready')}}).catch(()=>{if(active)setStatus('error')});return()=>{active=false}},[open]);
 const choose=slug=>{const params=location.pathname==='/catalog'?new URLSearchParams(location.search):new URLSearchParams();if(slug)params.set('category',slug);else params.delete('category');params.delete('option');params.delete('page');navigate({pathname:'/catalog',search:params.toString()});window.scrollTo({top:0,behavior:'auto'});setOpen(false)};
 const visible=items.filter(c=>c.name.toLocaleLowerCase().includes(query.toLocaleLowerCase().trim()));
 return <><button ref={trigger} type="button" className="category-command-trigger" aria-label={t('Catégories')} aria-haspopup="dialog" aria-expanded={open} aria-keyshortcuts="Control+K Meta+K" onClick={()=>setOpen(true)}>Ctrl K</button><dialog ref={dialog} className="category-command" aria-labelledby="category-command-title" onCancel={e=>{e.preventDefault();setOpen(false)}} onClick={e=>{if(e.target===dialog.current)setOpen(false)}}><div className="category-command-head"><h2 id="category-command-title">{t('Catégories')}</h2><button type="button" className="secondary" aria-label={t('Fermer')} onClick={()=>setOpen(false)}>×</button></div><input ref={input} type="search" aria-label={t('search')} placeholder={t('search')+'…'} value={query} onChange={e=>setQuery(e.target.value)} onKeyDown={e=>{if(e.key==='Enter'){e.preventDefault();if(visible.length===1)choose(visible[0].slug)}}}/><div className="category-command-list">{status==='loading'?<p role="status">{t('Chargement…')}</p>:status==='error'?<p role="alert">{t('Page indisponible.')}</p>:<>{!query&&<button type="button" onClick={()=>choose('')}>{t('Tout')}</button>}{visible.map(c=><button type="button" key={c.slug} onClick={()=>choose(c.slug)}>{c.name}</button>)}{query&&!visible.length&&<p role="status">{t('Aucun produit trouvé')}</p>}</>}</div></dialog></>;
}
