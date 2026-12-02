import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useEffect,useRef,useState} from 'react';
import {useNavigate} from 'react-router-dom';
import {groups,ModuleIcon} from './navigation';
import {Search} from 'lucide-react';
import {Modal} from '../shared/components/Modal';
import {matchModules} from '../shared/module-search';
export function CommandPalette(){
 const {t}=useLocale();
 const [open,setOpen]=useState(false),[query,setQuery]=useState(''),[index,setIndex]=useState(0);
 const input=useRef(null),navigate=useNavigate();
 const items=matchModules(groups.map(([group,items])=>[t(group),items.map(([path,label,icon])=>[path,t(label),icon])]),query);
 const show=()=>{setQuery('');setIndex(0);setOpen(true)};
 const close=()=>setOpen(false);
 const go=path=>{close();navigate(path)};
 useEffect(()=>{const listener=e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();setQuery('');setIndex(0);setOpen(v=>!v)}};window.addEventListener('keydown',listener);return()=>window.removeEventListener('keydown',listener)},[]);
 useEffect(()=>{if(open)input.current?.focus()},[open]);
 return <><button type="button" className="bw-command-trigger secondary" onClick={show}><Search size={17} aria-hidden="true"/> <T>{"Rechercher"}</T> <kbd>Ctrl K</kbd></button><Modal open={open} onClose={close} title={t("Accès rapide")}><input ref={input} autoFocus type="search" aria-label={t("Rechercher un module")} placeholder={t("Produits, paiements, configuration…")} value={query} onChange={e=>{setQuery(e.target.value);setIndex(0)}} onKeyDown={e=>{if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();setIndex(i=>Math.max(0,Math.min(items.length-1,i+(e.key==='ArrowDown'?1:-1))))}else if(e.key==='Enter'&&items[index]){e.preventDefault();go(items[index].path)}}}/><div className="bw-command-results" aria-label={t("Modules disponibles")}>{items.map((item,i)=><button type="button" className={'bw-command-item '+(i===index?'bw-command-active':'')} key={item.path} onClick={()=>go(item.path)}><span aria-hidden="true"><ModuleIcon path={item.path}/></span><span><strong>{item.label}</strong><small>{item.group}</small></span><span aria-hidden="true">↵</span></button>)}{!items.length&&<p className="muted"><T>{"Aucun module trouvé."}</T></p>}</div><small><T>{"↑ ↓ Naviguer · Entrée Ouvrir · Échap Fermer"}</T></small></Modal></>;
}
