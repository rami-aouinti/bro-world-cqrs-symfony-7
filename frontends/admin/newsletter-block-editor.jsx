import React,{useState} from 'react';
import {SharedMediaPicker} from './cms-media';
import {newsletterMediaUrl} from './shared-media-model.js';
import {DndContext,PointerSensor,KeyboardSensor,useSensor,useSensors,closestCenter} from '@dnd-kit/core';
import {SortableContext,useSortable,verticalListSortingStrategy,sortableKeyboardCoordinates,arrayMove} from '@dnd-kit/sortable';
import {CSS} from '@dnd-kit/utilities';
import {GripVertical} from 'lucide-react';
function SortableBlock({id,children,label}){
 const {attributes,listeners,setNodeRef,setActivatorNodeRef,transform,transition,isDragging}=useSortable({id});
 return <div ref={setNodeRef} className="card bw-email-block" style={{transform:CSS.Transform.toString(transform),transition,opacity:isDragging?.65:1}}>
 <button type="button" ref={setActivatorNodeRef} {...attributes} {...listeners} aria-label={label} style={{touchAction:'none',cursor:'grab'}}><GripVertical size={18}/></button>{children}</div>
}
import {Button} from '../shared/ui';
import {useLocale} from '../shared/locale';
export function NewsletterBlockEditor({blocks=[],onChange,call}){
 const {t}=useLocale();
 const [mediaError,setMediaError]=useState('');
 const selectMedia=(i,item)=>{try{const url=newsletterMediaUrl(item,window.location.origin);update(i,{url,text:blocks[i].text||String(item.alt_text||'').slice(0,160)});setMediaError('')}catch(error){setMediaError(error.message)}};
 const sensors=useSensors(useSensor(PointerSensor,{activationConstraint:{distance:6}}),useSensor(KeyboardSensor,{coordinateGetter:sortableKeyboardCoordinates}));
 const ids=blocks.map((_,i)=>'block-'+i);
 function reorder({active,over}){if(!over||active.id===over.id)return;const from=ids.indexOf(active.id),to=ids.indexOf(over.id);if(from>=0&&to>=0)onChange(arrayMove(blocks,from,to))}
 const update=(i,patch)=>onChange(blocks.map((b,j)=>j===i?{...b,...patch}:b));
 const move=(i,d)=>{const copy=[...blocks];[copy[i],copy[i+d]]=[copy[i+d],copy[i]];onChange(copy)};
 return <section className="bw-email-designer"><h3>{t('Email blocks')}</h3>{mediaError&&<p role="alert" className="error">{t(mediaError)}</p>}<div className="row">{['heading','text','image','button','divider'].map(type=><Button key={type} type="button" variant="secondary" disabled={blocks.length>=20} onClick={()=>onChange([...blocks,{type,...(type==='divider'?{}:{text:''}),...(['image','button'].includes(type)?{url:''}:{})}])}>+ {t(type)}</Button>)}</div><DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={reorder}><SortableContext items={ids} strategy={verticalListSortingStrategy}>{blocks.map((b,i)=><SortableBlock key={ids[i]} id={ids[i]} label={t('Move block')}><div className="row"><strong>{i+1}. {t(b.type)}</strong><Button type="button" variant="secondary" disabled={i===0} onClick={()=>move(i,-1)}>↑</Button><Button type="button" variant="secondary" disabled={i===blocks.length-1} onClick={()=>move(i,1)}>↓</Button><Button type="button" variant="secondary" onClick={()=>onChange(blocks.filter((_,j)=>j!==i))}>{t('Delete')}</Button></div>{b.type!=='divider'&&<label>{t(b.type==='image'?'Alternative text':'Text')}{b.type==='text'?<textarea required rows={3} maxLength={2000} value={b.text} onChange={e=>update(i,{text:e.target.value})}/>:<input required maxLength={160} value={b.text} onChange={e=>update(i,{text:e.target.value})}/>}</label>}{['image','button'].includes(b.type)&&<label>HTTPS URL<input required type="url" pattern="https://.*" value={b.url} onChange={e=>update(i,{url:e.target.value})}/></label>}{b.type==='image'&&call&&<SharedMediaPicker call={call} onSelect={item=>selectMedia(i,item)} value={b.url}/>}</SortableBlock>)}</SortableContext></DndContext></section>
}
