import React,{useEffect,useState} from 'react';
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
const storageKey='bw-cms-templates-v1',endpoint='/api/blog/admin/templates';
function load(){try{return normalizeTemplates(JSON.parse(localStorage.getItem(storageKey)||'[]'))}catch{return []}}
export function TemplateLibrary({call,disabled,draft,onDraft,onInsert,onSavePage}){
 const {t}=useLocale();const [items,setItems]=useState([]),[name,setName]=useState(''),[category,setCategory]=useState('General'),[open,setOpen]=useState(false),[error,setError]=useState(''),[busy,setBusy]=useState(false),[q,setQ]=useState(''),[filter,setFilter]=useState(''),[page,setPage]=useState(1),[total,setTotal]=useState(0),[revision,setRevision]=useState(0),[history,setHistory]=useState(null),[edit,setEdit]=useState(null);
 useEffect(()=>{if(!open)return;let alive=true;call(endpoint+'?'+new URLSearchParams({q,category:filter,page:String(page)})).then(result=>{if(alive){setItems(result.items);setTotal(result.total);setError('')}}).catch(e=>{if(alive)setError(e.message)});return()=>{alive=false}},[call,open,q,filter,page,revision]);
 async function perform(fn){if(busy||disabled)return;setBusy(true);setError('');try{await fn();setRevision(n=>n+1)}catch(e){setError(e.message)}finally{setBusy(false)}}
 function save(){perform(async()=>{const html=sanitizeRich(draft);if(!html||html.length>19000)throw new Error('Invalid template size');await call(endpoint,{method:'POST',body:{name:name.trim(),category:category.trim(),html}});setName('');onDraft(null);setOpen(true);setPage(1)})}
 function download(item){const url=URL.createObjectURL(new Blob([JSON.stringify({name:item.name,category:item.category,html:item.html},null,2)],{type:'application/json'}));const a=document.createElement('a');a.href=url;a.download='cms-template.json';a.click();URL.revokeObjectURL(url)}
 async function importFile(file){if(!file)return;await perform(async()=>{if(file.size>100000)throw new Error('Invalid template file');const x=JSON.parse(await file.text());if(typeof x.name!=='string'||typeof x.html!=='string')throw new Error('Invalid template file');await call(endpoint,{method:'POST',body:{name:x.name,category:typeof x.category==='string'?x.category:'General',html:sanitizeRich(x.html)}});setOpen(true);setPage(1)})}
 return <div className="bw-template-library"><div className="row"><Button variant="secondary" onClick={()=>setOpen(v=>!v)} aria-expanded={open}><Layers size={16}/> {t('Reusable templates')}</Button><Button variant="secondary" disabled={disabled||busy} onClick={onSavePage}><Save size={16}/> {t('Save page as template')}</Button></div>
 {draft!==null&&<div className="row"><input aria-label={t('Template name')} placeholder={t('Template name')} maxLength={100} value={name} onChange={e=>setName(e.target.value)}/><input aria-label={t('Category')} maxLength={80} value={category} onChange={e=>setCategory(e.target.value)}/><Button disabled={disabled||busy||!name.trim()||!category.trim()||!draft} onClick={save}><Save size={16}/></Button><Button variant="secondary" onClick={()=>onDraft(null)}>{t('Annuler')}</Button></div>}
 {error&&<p role="alert" className="error">{t(error)}</p>}
 {open&&<><div className="row"><input aria-label={t('Search')} placeholder={t('Search')} value={q} maxLength={100} onChange={e=>{setQ(e.target.value);setPage(1)}}/><input aria-label={t('Category')} placeholder={t('Category')} maxLength={80} value={filter} onChange={e=>{setFilter(e.target.value);setPage(1)}}/><label>{t('Import JSON')}<input type="file" accept=".json,application/json" disabled={busy||disabled} onChange={e=>{const file=e.target.files?.[0];e.target.value='';importFile(file)}}/></label></div>
 {load().length>0&&<Button variant="secondary" disabled={busy||disabled} onClick={()=>perform(async()=>{for(const item of load()){await call(endpoint,{method:'POST',body:{name:item.name,category:'Imported',html:sanitizeRich(item.html)}});localStorage.setItem(storageKey,JSON.stringify(load().filter(x=>x.id!==item.id)))}})}>{t('Import browser templates')}</Button>}
 {items.map(item=><div key={item.id} className="bw-template-row"><strong>{item.name} · {item.category} · v{item.version}</strong><Button variant="secondary" disabled={disabled||busy} title={t('Add block')} aria-label={t('Add block')+' '+item.name} onClick={()=>onInsert(sanitizeRich(item.html))}><Plus size={16}/></Button><Button variant="secondary" disabled={disabled||busy} onClick={()=>setEdit({...item})}>{t('Modifier')}</Button><Button variant="secondary" disabled={busy} onClick={()=>perform(async()=>setHistory(await call(endpoint+'/'+item.id+'/history')))}>{t('History')}</Button><Button variant="secondary" onClick={()=>download(item)}>{t('Export')}</Button><Button variant="secondary" disabled={disabled||busy} title={t('Supprimer')} aria-label={t('Supprimer')+' '+item.name} onClick={()=>{if(window.confirm(t('Supprimer')))perform(()=>call(endpoint+'/'+item.id+'?version='+item.version,{method:'DELETE'}))}}><Trash2 size={16}/></Button></div>)}
 <div className="row"><Button variant="secondary" disabled={page<=1} onClick={()=>setPage(p=>p-1)}>←</Button><small>{page} · {total}</small><Button variant="secondary" disabled={page*20>=total} onClick={()=>setPage(p=>p+1)}>→</Button></div></>}
 {edit&&<div className="bw-section-inspector"><label>{t('Template name')}<input maxLength={100} value={edit.name} onChange={e=>setEdit(x=>({...x,name:e.target.value}))}/></label><label>{t('Category')}<input maxLength={80} value={edit.category} onChange={e=>setEdit(x=>({...x,category:e.target.value}))}/></label><Button disabled={disabled||busy||!edit.name.trim()||!edit.category.trim()} onClick={()=>perform(async()=>{await call(endpoint+'/'+edit.id,{method:'PUT',body:{name:edit.name,category:edit.category,html:sanitizeRich(edit.html),version:Number(edit.version)}});setEdit(null)})}><Save size={16}/></Button><Button variant="secondary" onClick={()=>setEdit(null)}>{t('Annuler')}</Button></div>}
 {history&&<div><Button variant="secondary" onClick={()=>setHistory(null)}>{t('Fermer')}</Button>{history.items.map(v=><div className="bw-template-row" key={v.version}><strong>v{v.version} · {v.name} · {v.created_at}</strong><Button variant="secondary" disabled={disabled} onClick={()=>onInsert(sanitizeRich(v.html))}><Plus size={16}/></Button></div>)}</div>}</div>;
}
