import React,{useEffect,useRef,useState,useId} from 'react';
import {Ellipsis} from 'lucide-react';
import {IconButton} from './IconButton';
import {useLocale} from '../locale';
import './ActionMenu.css';
export function ActionMenu({actions=[],disabled=false,label='Actions'}){
 const {t}=useLocale(),root=useRef(null),id=useId(),[open,setOpen]=useState(false);
 const close=()=>{setOpen(false);root.current?.querySelector('button')?.focus()};
 useEffect(()=>{
  if(!open)return;
  const outside=e=>{if(!root.current?.contains(e.target))setOpen(false)};
  const keyboard=e=>{if(e.key==='Escape'&&root.current?.contains(document.activeElement)){e.preventDefault();close()}};
  document.addEventListener('pointerdown',outside);document.addEventListener('keydown',keyboard);
  return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',keyboard)};
 },[open]);
 return <div ref={root} className="bw-action-menu"><IconButton icon={Ellipsis} size="sm" label={t(label)} disabled={disabled} aria-expanded={open} aria-controls={id} onClick={()=>setOpen(v=>!v)}/>
 {open&&<div id={id} className="bw-action-menu-panel" role="group" aria-label={t(label)}>{actions.map(({id:actionId,label:actionLabel,icon:Icon,onClick,disabled:blocked,danger})=><button type="button" className="secondary" key={actionId} disabled={disabled||blocked} data-danger={danger||undefined} onClick={()=>{close();onClick?.()}}>{Icon&&<Icon size={16} aria-hidden="true"/>}{t(actionLabel)}</button>)}</div>}</div>;
}
