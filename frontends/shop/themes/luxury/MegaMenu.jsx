import React,{useEffect,useId,useRef,useState} from 'react';
import {Link,useLocation} from 'react-router-dom';
import {ChevronDown,ArrowUpRight} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {useResource} from '../../../shared/use-resource';
import {api} from '../../../shared/api';
import {catalogPaths} from '../../../shared/catalog-api';
import {categoryTree,categoryHref} from '../../catalog-menu-model';

export function LuxuryMegaMenu(){
 const {t}=useLocale(),location=useLocation(),[open,setOpen]=useState(false),[selected,setSelected]=useState(null),root=useRef(null),trigger=useRef(null),id=useId();
 const categories=useResource(api,open?catalogPaths.categories():null),brands=useResource(api,open?catalogPaths.brands():null);
 const nodes=categoryTree(categories.data?.items),active=nodes.find(n=>n.id===selected)||nodes[0];
 const close=()=>setOpen(false);
 useEffect(()=>setOpen(false),[location.pathname,location.search]);
 useEffect(()=>{if(!open)return;const outside=e=>{if(!root.current?.contains(e.target))close()};const key=e=>{if(e.key==='Escape'){close();trigger.current?.focus()}};document.addEventListener('pointerdown',outside);document.addEventListener('keydown',key);return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',key)}},[open]);
 return <div ref={root} className="lx-menu"><button type="button" ref={trigger} className="lx-menu-trigger" aria-expanded={open} aria-controls={id} onClick={()=>setOpen(v=>!v)}>{t('News')} <ChevronDown size={14}/></button>{open&&<div id={id} className="lx-menu-panel">
 <div className="lx-menu-index"><span className="lx-menu-kicker">01 / {t('luxury.collections')}</span>{categories.error?<p role="alert">{t('Page indisponible.')}</p>:!categories.data?<p role="status">{t('Chargement…')}</p>:nodes.map(node=><button type="button" key={node.id} aria-pressed={active?.id===node.id} onClick={()=>setSelected(node.id)}>{node.name}<ArrowUpRight size={14}/></button>)}<Link to="/catalog" onClick={close}>{t('Catalogue')} <ArrowUpRight size={14}/></Link></div>
 <div className="lx-menu-detail"><span className="lx-menu-kicker">02 / {t('luxury.edit')}</span>{active&&<><h2>{active.name}</h2><Link to={categoryHref(active.slug)} onClick={close}>{t('Voir plus')} <ArrowUpRight size={14}/></Link>{active.children.map(child=><Link key={child.id} to={categoryHref(child.slug)} onClick={close}>{child.name}</Link>)}</>}</div>
 <div className="lx-menu-feature"><span className="lx-menu-kicker">03 / {t('luxury.discover')}</span><h2>{t('Brands')}</h2>{brands.data?.items?.slice(0,6).map(b=><Link key={b.slug} to={'/catalog?'+new URLSearchParams({brand:b.slug})} onClick={close}>{b.name}<ArrowUpRight size={14}/></Link>)}<Link to="/brands" onClick={close}>{t('Brands')} <ArrowUpRight size={14}/></Link></div>
 </div>}</div>;
}
