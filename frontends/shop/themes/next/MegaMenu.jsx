import React,{useEffect,useId,useRef,useState} from 'react';
import {Link,useLocation} from 'react-router-dom';
import {ArrowUpRight,ChevronDown,LayoutGrid,Package,Tags,Gift,X} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {useResource} from '../../../shared/use-resource';
import {api} from '../../../shared/api';
import {catalogPaths} from '../../../shared/catalog-api';
import {categoryTree,categoryHref} from '../../catalog-menu-model';
import './next-menu.css';

function CategoryBranch({node,current,onClose}){
 return <li><Link to={categoryHref(node.slug)} aria-current={current===node.slug?'page':undefined} onClick={onClose}>{node.name}<ArrowUpRight size={14} aria-hidden="true"/></Link>{node.children.length>0&&<details><summary>{node.name}<ChevronDown size={14} aria-hidden="true"/></summary><ul>{node.children.map(child=><CategoryBranch key={child.id} node={child} current={current} onClose={onClose}/>)}</ul></details>}</li>;
}
export function NextMegaMenu(){
 const {t}=useLocale(),location=useLocation(),id=useId(),root=useRef(null),trigger=useRef(null);
 const [open,setOpen]=useState(false),[selected,setSelected]=useState(null);
 const categories=useResource(api,open?catalogPaths.categories():null),brands=useResource(api,open?catalogPaths.brands():null);
 const roots=categoryTree(categories.data?.items),active=roots.find(node=>node.id===selected)||roots[0];
 const current=new URLSearchParams(location.search).get('category');
 const close=()=>setOpen(false),closeFocus=()=>{setOpen(false);trigger.current?.focus()};
 useEffect(()=>{setOpen(false)},[location.pathname,location.search]);
 useEffect(()=>{if(!open)return;const outside=e=>{if(!root.current?.contains(e.target))setOpen(false)};const key=e=>{if(e.key==='Escape'){e.preventDefault();setOpen(false);trigger.current?.focus()}};document.addEventListener('pointerdown',outside);document.addEventListener('keydown',key);return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',key)}},[open]);
 return <div ref={root} className="nx-mega">
 <button ref={trigger} type="button" className="nx-mega-trigger" aria-expanded={open} aria-controls={open?id:undefined} onClick={()=>setOpen(v=>!v)}><LayoutGrid size={18} aria-hidden="true"/>{t('Catégories')}<ChevronDown size={15} aria-hidden="true"/></button>
 {open&&<div id={id} className="nx-mega-panel">
 <header><h2>{t('Catégories')}</h2><button type="button" onClick={closeFocus} aria-label={t('Fermer')}><X size={20} aria-hidden="true"/></button></header>
 <div className="nx-mega-bento">
 <div className="nx-mega-categories" role="group" aria-label={t('Catégories')}>
 {categories.error?<p role="alert">{t('Page indisponible.')}</p>:!categories.data?<p role="status">{t('Chargement…')}</p>:roots.map(node=><button type="button" key={node.id} aria-pressed={active?.id===node.id} onClick={()=>setSelected(node.id)}><LayoutGrid size={18} aria-hidden="true"/><strong>{node.name}</strong><ArrowUpRight size={14} aria-hidden="true"/></button>)}
 <Link className="nx-mega-all" to="/catalog" onClick={close}>{t('Catalogue')}<ArrowUpRight size={16} aria-hidden="true"/></Link>
 </div>
 <section className="nx-mega-detail" aria-live="polite">{active&&<><h3>{active.name}</h3><Link className="nx-mega-all" to={categoryHref(active.slug)} onClick={close}>{t('Voir plus')}<ArrowUpRight size={16} aria-hidden="true"/></Link><ul>{active.children.map(node=><CategoryBranch key={node.id} node={node} current={current} onClose={close}/>)}</ul></>}</section>
 <section className="nx-mega-brands"><h3>{t('Brands')}</h3>{brands.error?<p role="status">{t('Page indisponible.')}</p>:brands.data?.items?.slice(0,6).map(brand=><Link key={brand.slug} to={'/catalog?'+new URLSearchParams({brand:brand.slug})} onClick={close}>{brand.name}<ArrowUpRight size={14} aria-hidden="true"/></Link>)}<Link to="/brands" onClick={close}><Package size={18} aria-hidden="true"/>{t('Brands')}</Link></section>
 <div className="nx-mega-promos"><Link to="/sale" onClick={close}><Tags size={24} aria-hidden="true"/><strong>{t('Sale')}</strong><ArrowUpRight size={18} aria-hidden="true"/></Link><Link to="/gift-cards" onClick={close}><Gift size={24} aria-hidden="true"/><strong>{t('Gift Cards')}</strong><ArrowUpRight size={18} aria-hidden="true"/></Link></div>
 </div></div>}
 </div>;
}
