import React,{useId,useRef} from 'react';
import {useLocale} from '../locale';
import {moveTabIndex} from './keyboard-navigation.js';
import './Interactive.css';

// Controlled, manually activated tabs; arrow keys move focus, Enter/Space activate.
export function Tabs({items,value,onChange,label,children}){
 const {t}=useLocale(),id=useId(),refs=useRef(new Map());
 const active=items.findIndex(item=>item.value===value);
 const selected=active<0?0:active;
 if(!items.length)return null;
 return <div className="bw-tabs">
 <div role="tablist" aria-label={t(label)} className="bw-tabs-list">
 {items.map((item,i)=><button key={item.value} ref={node=>{if(node)refs.current.set(item.value,node);else refs.current.delete(item.value)}} type="button" role="tab" id={id+'-tab-'+i} aria-selected={i===selected} aria-controls={i===selected?id+'-panel':undefined} tabIndex={i===selected?0:-1} onClick={()=>onChange(item.value)} onKeyDown={event=>{if(!['ArrowLeft','ArrowRight','Home','End'].includes(event.key))return;event.preventDefault();const next=moveTabIndex(i,event.key,items.length,getComputedStyle(event.currentTarget).direction==='rtl');refs.current.get(items[next].value)?.focus()}}>{item.icon&&<item.icon size={16} aria-hidden="true"/>}{t(item.label)}</button>)}
 </div><div role="tabpanel" id={id+'-panel'} aria-labelledby={id+'-tab-'+selected} tabIndex={0} className="bw-tabs-panel">{typeof children==='function'?children(items[selected].value):children}</div>
 </div>;
}
