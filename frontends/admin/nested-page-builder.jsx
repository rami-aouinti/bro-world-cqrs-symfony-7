import React,{useState} from 'react';
import {DndContext,PointerSensor,KeyboardSensor,useSensors,useSensor,useDraggable,useDroppable,closestCenter} from '@dnd-kit/core';
import {GripVertical,Trash2,Plus,Save,Layers,ArrowLeftRight} from 'lucide-react';
import {Button} from '../shared/ui';
import {useLocale} from '../shared/locale';
import {RichContent,sanitizeRich} from '../shared/components/RichContent';
import {encodeRich} from '../shared/rich-content';
import {transferColumnBlock,normalizeTemplates} from './nested-page-model.js';

function parseSection(html){
 const root=document.createElement('div');root.innerHTML=sanitizeRich(html);return root.firstElementChild;
}
function fragments(el){return [...el.childNodes].filter(n=>n.nodeType===1||n.textContent.trim()).map(n=>{if(n.nodeType===1)return n.outerHTML;const p=document.createElement('p');p.textContent=n.textContent;return p.outerHTML})}
function DropSlot({column,index,disabled}){
 const {setNodeRef,isOver}=useDroppable({id:'slot:'+column+':'+index,data:{column,index},disabled});
 return <div ref={setNodeRef} className="bw-nested-slot" data-over={isOver} aria-hidden="true"/>;
}
function ColumnBlock({html,column,index,count,disabled,onTransfer}){
 const {t}=useLocale();const {attributes,listeners,setNodeRef,setActivatorNodeRef,transform,isDragging}=useDraggable({id:'item:'+column+':'+index,data:{column,index},disabled});
 return <div ref={setNodeRef} className="bw-nested-item" data-dragging={isDragging} style={{transform:transform?'translate3d('+transform.x+'px,'+transform.y+'px,0)':undefined}}>
 <header><button type="button" ref={setActivatorNodeRef} {...attributes} {...listeners} disabled={disabled} className="secondary bw-admin-action bw-page-block-grip" aria-label={t('Move block')}><GripVertical size={16}/></button><span>{index+1}</span><select aria-label={t('Move to column')} disabled={disabled} value={column} onChange={e=>onTransfer(column,index,Number(e.target.value))}>{Array.from({length:count},(_,i)=><option key={i} value={i}>{t('Column')} {i+1}</option>)}</select></header>
 <div className="bw-nested-content"><RichContent value={encodeRich(html)}/></div></div>;
}
export function ColumnOrganizer({html,onChange,disabled=false}){
 const {t}=useLocale();const section=parseSection(html);
 const columns=section?.hasAttribute('data-bw-section')?[...section.children].map(fragments):[];
 const sensors=useSensors(useSensor(PointerSensor,{activationConstraint:{distance:6}}),useSensor(KeyboardSensor));
 function apply(from,to){
  if(disabled)return;const next=transferColumnBlock(columns,from,to);if(next===columns)return;
  [...section.children].forEach((el,i)=>{el.innerHTML=next[i].join('')||'<p></p>'});onChange(section.outerHTML);
 }
 if(!columns.length)return null;
 return <div className="bw-nested-organizer"><strong><ArrowLeftRight size={15}/> {t('Move blocks between columns')}</strong>
 <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={({active,over})=>{if(over)apply(active.data.current,over.data.current)}}><div className="bw-nested-columns" style={{gridTemplateColumns:'repeat('+columns.length+',minmax(0,1fr))'}}>{columns.map((items,c)=><div className="bw-nested-column" key={c}><small>{t('Column')} {c+1}</small>{items.map((item,i)=><React.Fragment key={i}><DropSlot column={c} index={i} disabled={disabled}/><ColumnBlock html={item} column={c} index={i} count={columns.length} disabled={disabled} onTransfer={(from,index,to)=>apply({column:from,index},{column:to,index:columns[to].length})}/></React.Fragment>)}<DropSlot column={c} index={items.length} disabled={disabled}/></div>)}</div></DndContext></div>;
}
const storageKey='bw-cms-templates-v1';
function load(){try{return normalizeTemplates(JSON.parse(localStorage.getItem(storageKey)||'[]'))}catch{return []}}
export function TemplateLibrary({disabled,draft,onDraft,onInsert,onSavePage}){
 const {t}=useLocale();const [items,setItems]=useState(load),[name,setName]=useState(''),[open,setOpen]=useState(false),[error,setError]=useState('');
 function persist(next){try{localStorage.setItem(storageKey,JSON.stringify(next));setItems(next);setError('');return true}catch{setError('Template storage unavailable');return false}}
 function save(){if(disabled||!name.trim()||!draft||items.length>=30)return;const html=sanitizeRich(draft);if(!html||html.length>19000){setError('Invalid template size');return}if(persist([...items,{id:crypto.randomUUID(),name:name.trim().slice(0,100),html}])){setName('');onDraft(null);setOpen(true)}}
 return <div className="bw-template-library"><div className="row"><Button variant="secondary" onClick={()=>setOpen(v=>!v)} aria-expanded={open}><Layers size={16}/> {t('Reusable templates')} ({items.length})</Button><Button variant="secondary" disabled={disabled} onClick={onSavePage}><Save size={16}/> {t('Save page as template')}</Button></div>
 {draft!==null&&<div className="row"><input aria-label={t('Template name')} placeholder={t('Template name')} maxLength={100} value={name} onChange={e=>setName(e.target.value)}/><Button disabled={disabled||!name.trim()||!draft||items.length>=30} onClick={save}><Save size={16}/></Button><Button variant="secondary" onClick={()=>onDraft(null)}>{t('Annuler')}</Button></div>}
 {error&&<p role="alert" className="error">{t(error)}</p>}
 {open&&<><small>{t('Templates saved in this browser')}</small>{items.map(item=><div key={item.id} className="bw-template-row"><strong>{item.name}</strong><Button variant="secondary" className="bw-admin-action" disabled={disabled} title={t('Add block')} aria-label={t('Add block')+' '+item.name} onClick={()=>onInsert(sanitizeRich(item.html))}><Plus size={16}/></Button><Button variant="secondary" className="bw-admin-action" disabled={disabled} title={t('Supprimer')} aria-label={t('Supprimer')+' '+item.name} onClick={()=>persist(items.filter(x=>x.id!==item.id))}><Trash2 size={16}/></Button></div>)}</>}</div>;
}
