import {useLocale,T} from '../shared/locale';
import React,{useEffect,useRef,useState,useId} from 'react';
import {useNavigate} from 'react-router-dom';
import {groups,ModuleIcon} from './navigation';
import {Search} from 'lucide-react';
import {Modal} from '../shared/components/Modal';
import {matchModules} from '../shared/module-search';
import {moveIndex} from '../shared/components/keyboard-navigation.js';
import '../shared/components/Interactive.css';
export function CommandPalette(){
 const {t}=useLocale(),id=useId();
 const [open,setOpen]=useState(false),[query,setQuery]=useState(''),[index,setIndex]=useState(0);
 const input=useRef(null),results=useRef(null),navigate=useNavigate();
 const items=matchModules(groups.map(([group,items])=>[t(group),items.map(([path,label,icon])=>[path,t(label),icon])]),query);
 const active=items.length?Math.max(0,Math.min(index,items.length-1)):-1;
 const show=()=>{setQuery('');setIndex(0);setOpen(true)};
 const close=()=>setOpen(false);
 const go=path=>{close();navigate(path)};
 useEffect(()=>{const listener=e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'&&!e.repeat){e.preventDefault();setQuery('');setIndex(0);setOpen(v=>!v)}};window.addEventListener('keydown',listener);return()=>window.removeEventListener('keydown',listener)},[]);
 useEffect(()=>{if(open)input.current?.focus()},[open]);
 useEffect(()=>{if(open&&active>=0)results.current?.children[active]?.scrollIntoView({block:'nearest'})},[open,active,query]);
 return <><button type="button" className="bw-command-trigger secondary" onClick={show} aria-haspopup="dialog" aria-expanded={open} aria-keyshortcuts="Control+K Meta+K"><Search size={17} aria-hidden="true"/> <T>{"Rechercher"}</T> <kbd>Ctrl K</kbd></button>
 <Modal open={open} onClose={close} title="Accès rapide" dismissOnBackdrop>
 <input ref={input} autoFocus type="search" role="combobox" aria-expanded={open} aria-autocomplete="list" aria-controls={id} aria-activedescendant={active>=0?id+'-'+active:undefined} aria-label={t("Rechercher un module")} placeholder={t("Produits, paiements, configuration…")} value={query} onChange={e=>{setQuery(e.target.value);setIndex(0)}} onKeyDown={e=>{if(['ArrowDown','ArrowUp'].includes(e.key)){e.preventDefault();setIndex(moveIndex(active,e.key,items.length))}else if(e.key==='Enter'&&items[active]){e.preventDefault();go(items[active].path)}}}/>
 <div ref={results} id={id} role="listbox" className="bw-command-results" aria-label={t("Modules disponibles")}>{items.map((item,i)=><div role="option" aria-selected={i===active} id={id+'-'+i} className="bw-command-item" key={item.path} onMouseDown={e=>e.preventDefault()} onClick={()=>go(item.path)}><span aria-hidden="true"><ModuleIcon path={item.path}/></span><span><strong>{item.label}</strong><small>{item.group}</small></span><span aria-hidden="true">↵</span></div>)}</div>
 {!items.length&&<p role="status" className="muted"><T>{"Aucun module trouvé."}</T></p>}<small><T>{"↑ ↓ Naviguer · Entrée Ouvrir · Échap Fermer"}</T></small></Modal></>;
}
