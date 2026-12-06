import React,{useEffect,useRef,useState,useId} from 'react';
import {Link,useLocation} from 'react-router-dom';
import {ChevronDown,ArrowUpRight,LayoutGrid} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {useResource} from '../shared/use-resource';
import {api} from '../shared/api';
import {catalogPaths} from '../shared/catalog-api';
import {categoryTree,categoryHref} from './catalog-menu-model';

function CategoryBranch({node,onClose,selected}){
 const [expanded,setExpanded]=useState(false),id=useId();
 return <li><div className="bw-category-row"><Link to={categoryHref(node.slug)} onClick={onClose} aria-current={selected===node.slug?'page':undefined}>{node.name}</Link>{node.children.length>0&&<button type="button" className="bw-category-expand" aria-label={node.name} aria-expanded={expanded} aria-controls={id} onClick={()=>setExpanded(v=>!v)}><ChevronDown size={16}/></button>}</div>{node.children.length>0&&<ul id={id} hidden={!expanded}>{expanded&&node.children.map(child=><CategoryBranch key={child.id} node={child} onClose={onClose} selected={selected}/>)}</ul>}</li>;
}
export function CatalogMenu(){
 const {t}=useLocale(),location=useLocation(),[open,setOpen]=useState(false),ref=useRef(null),trigger=useRef(null),id=useId();
 const {data,error}=useResource(api,open?catalogPaths.categories():null);
 const selected=new URLSearchParams(location.search).get('category');
 const brands=useResource(api,open?catalogPaths.brands():null);
 useEffect(()=>setOpen(false),[location.pathname,location.search]);
 useEffect(()=>{if(!open)return;const outside=e=>{if(!ref.current?.contains(e.target))setOpen(false)};const key=e=>{if(e.key==='Escape'){setOpen(false);trigger.current?.focus()}};document.addEventListener('pointerdown',outside);document.addEventListener('keydown',key);return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',key)}},[open]);
 const close=()=>setOpen(false);
 const roots=categoryTree(data?.items),visible=roots.slice(0,14);
 const displayName=name=>name.includes('-')?name.replace(/-/g,' ').replace(/\b\w/g,c=>c.toUpperCase()):name.charAt(0).toUpperCase()+name.slice(1);
 return <div className="bw-catalog-nav" ref={ref}><button type="button" ref={trigger} className={'bw-catalog-nav-trigger'+(location.pathname==='/catalog'?' is-active':'')} aria-expanded={open} aria-controls={id} onClick={()=>setOpen(v=>!v)}>{t('Catalogue')}<ChevronDown size={15}/></button>{open&&<div className="bw-catalog-dropdown" id={id}><Link className="bw-catalog-all" to="/catalog" onClick={close}><LayoutGrid size={18}/>{t('Tout')} · {t('Catalogue')}<ArrowUpRight size={16}/></Link>{error?<p role="alert">{t('Page indisponible.')}</p>:!data?<p role="status">{t('Chargement…')}</p>:<div className="bw-mega-grid">{visible.map(node=><section key={node.id}><strong><Link to={categoryHref(node.slug)} onClick={close}>{displayName(node.name)}<ArrowUpRight size={14}/></Link></strong>{node.children.slice(0,3).map(child=><Link key={child.id} to={categoryHref(child.slug)} onClick={close}>{displayName(child.name)}</Link>)}{node.children.length>3&&<Link to={categoryHref(node.slug)} onClick={close}>{t('Voir plus')}</Link>}</section>)}{brands.data?.items?.length>0&&<section><strong>{t('Marque')}</strong>{brands.data.items.slice(0,3).map(b=><Link key={b.slug} to={'/catalog?'+new URLSearchParams({brand:b.slug})} onClick={close}>{b.name}</Link>)}</section>}</div>}{roots.length>visible.length&&<Link className="bw-catalog-more" to="/catalog" onClick={close}>{t('Voir plus')} · {t('Catégories')}<ArrowUpRight size={16}/></Link>}</div>}</div>;
}
