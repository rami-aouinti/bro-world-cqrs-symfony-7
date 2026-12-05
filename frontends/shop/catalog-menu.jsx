import React,{useEffect,useRef,useState,useId} from 'react';
import {Link,useLocation} from 'react-router-dom';
import {ChevronDown} from 'lucide-react';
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
 useEffect(()=>setOpen(false),[location.pathname,location.search]);
 useEffect(()=>{if(!open)return;const outside=e=>{if(!ref.current?.contains(e.target))setOpen(false)};const key=e=>{if(e.key==='Escape'){setOpen(false);trigger.current?.focus()}};document.addEventListener('pointerdown',outside);document.addEventListener('keydown',key);return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',key)}},[open]);
 const close=()=>setOpen(false);
 return <div className="bw-catalog-nav" ref={ref}><button type="button" ref={trigger} className={'bw-catalog-nav-trigger'+(location.pathname==='/catalog'?' is-active':'')} aria-expanded={open} aria-controls={id} onClick={()=>setOpen(v=>!v)}>{t('Catalogue')}<ChevronDown size={15}/></button>{open&&<div className="bw-catalog-dropdown" id={id}><Link className="bw-catalog-all" to="/catalog" onClick={close}>{t('Tout')} · {t('Catalogue')}</Link>{error?<p role="alert">{t('Page indisponible.')}</p>:!data?<p role="status">{t('Chargement…')}</p>:<ul>{categoryTree(data.items).map(node=><CategoryBranch key={node.id} node={node} onClose={close} selected={selected}/>)}</ul>}</div>}</div>;
}
