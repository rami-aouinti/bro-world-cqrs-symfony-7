import React,{useEffect,useId,useRef,useState} from 'react';
import {Link,useLocation} from 'react-router-dom';
import {Menu,ChevronDown,ChevronRight,Tags,Gift,Package,LayoutGrid,X} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {useResource} from '../../../shared/use-resource';
import {api} from '../../../shared/api';
import {catalogPaths} from '../../../shared/catalog-api';
import {categoryTree,categoryHref} from '../../catalog-menu-model';
import './marketplace-menu.css';

function CategoryBranch({node,onClose,selected}){
 return <li><Link to={categoryHref(node.slug)} onClick={onClose} aria-current={selected===node.slug?'page':undefined}>{node.name}</Link>{node.children.length>0&&<details><summary aria-label={node.name}><ChevronDown size={16} aria-hidden="true"/></summary><ul>{node.children.map(child=><CategoryBranch key={child.id} node={child} onClose={onClose} selected={selected}/>)}</ul></details>}</li>;
}

export function MarketplaceMegaMenu(){
 const {t}=useLocale(),location=useLocation(),[open,setOpen]=useState(false),[selected,setSelected]=useState(null),root=useRef(null),trigger=useRef(null),id=useId();
 const categories=useResource(api,open?catalogPaths.categories():null),brands=useResource(api,open?catalogPaths.brands():null);
 const roots=categoryTree(categories.data?.items),active=roots.find(node=>node.id===selected)||roots[0];
 const current=new URLSearchParams(location.search).get('category');
 const close=()=>setOpen(false),closeFocus=()=>{close();trigger.current?.focus()};
 useEffect(()=>{setOpen(false)},[location.pathname,location.search]);
 useEffect(()=>{if(!open)return;const outside=e=>{if(!root.current?.contains(e.target))setOpen(false)};const key=e=>{if(e.key==='Escape'){setOpen(false);trigger.current?.focus()}};document.addEventListener('pointerdown',outside);document.addEventListener('keydown',key);return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',key)}},[open]);
 return <div ref={root} className="mp-mega">
 <button ref={trigger} type="button" className="mp-mega-trigger" aria-expanded={open} aria-controls={open?id:undefined} onClick={()=>setOpen(v=>!v)}><Menu size={20} aria-hidden="true"/>{t('Catégories')}<ChevronDown size={15} aria-hidden="true"/></button>
 {open&&<div id={id} className="mp-mega-panel">
 <header><Link to="/catalog" onClick={close}><LayoutGrid size={18}/>{t('Catalogue')}</Link><button type="button" aria-label={t('Fermer')} onClick={closeFocus}><X size={20}/></button></header>
 <div className="mp-mega-body">
 <div className="mp-mega-roots" role="group" aria-label={t('Catégories')}>
 {categories.error?<p role="alert">{t('Page indisponible.')}</p>:!categories.data?<p role="status">{t('Chargement…')}</p>:roots.map(node=><button type="button" key={node.id} aria-pressed={active?.id===node.id} onClick={()=>setSelected(node.id)}>{node.name}<ChevronRight size={16} aria-hidden="true"/></button>)}
 </div>
 <div className="mp-mega-children">{active&&<><h2>{active.name}</h2><Link className="mp-mega-all" to={categoryHref(active.slug)} onClick={close}>{t('Voir plus')}<ChevronRight size={16}/></Link><ul>{active.children.map(node=><CategoryBranch key={node.id} node={node} onClose={close} selected={current}/>)}</ul></>}</div>
 <aside className="mp-mega-explore"><h2>{t('Brands')}</h2>{brands.error?<p role="status">{t('Page indisponible.')}</p>:brands.data?.items?.slice(0,6).map(brand=><Link key={brand.slug} to={'/catalog?'+new URLSearchParams({brand:brand.slug})} onClick={close}>{brand.name}</Link>)}<Link to="/brands" onClick={close}><Package size={18}/>{t('Brands')}</Link><Link to="/sale" onClick={close}><Tags size={18}/>{t('Sale')}</Link><Link to="/gift-cards" onClick={close}><Gift size={18}/>{t('Gift Cards')}</Link></aside>
 </div></div>}
 </div>;
}
