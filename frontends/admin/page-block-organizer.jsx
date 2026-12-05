import {ColumnOrganizer,TemplateLibrary} from './nested-page-builder.jsx';
import {sectionOptions,readSectionProperties,sectionPropertyAttributes,sectionLayouts,columnCount} from '../shared/cms-section.js';
import {Settings2} from 'lucide-react';
import React,{useState} from 'react';
import {DndContext,PointerSensor,KeyboardSensor,useSensor,useSensors,closestCenter} from '@dnd-kit/core';
import {SortableContext,useSortable,verticalListSortingStrategy,sortableKeyboardCoordinates} from '@dnd-kit/sortable';
import {CSS} from '@dnd-kit/utilities';
import {GripVertical,ArrowUp,ArrowDown,Copy,Trash2,Undo2,Redo2,Layers} from 'lucide-react';
import {Button} from '../shared/ui';
import {useLocale} from '../shared/locale';
import {decodeRich,encodeRich,legacyHtml} from '../shared/rich-content';
import {RichContent,sanitizeRich} from '../shared/components/RichContent';
import {moveBlock,duplicateBlock,removeBlock} from './page-block-model.js';

function split(value){
 const root=document.createElement('div');root.innerHTML=sanitizeRich(decodeRich(value)??legacyHtml(value));
 return [...root.childNodes].filter(node=>node.nodeType===1||node.textContent.trim()).map(node=>{
  if(node.nodeType===1)return node.outerHTML;
  const p=document.createElement('p');p.textContent=node.textContent;return p.outerHTML;
 });
}
function labelFor(html){
 const root=document.createElement('div');root.innerHTML=html;const el=root.firstElementChild;
 if(!el)return 'Text';
 if(el.hasAttribute('data-bw-section'))return 'Section · '+el.children.length+' columns';
 if(el.hasAttribute('data-bw-look'))return 'Shop the Look';
 if(el.hasAttribute('data-bw-products'))return el.getAttribute('data-bw-layout')==='carousel'?'Product carousel':'Product grid';
 return ({H2:'Heading',H3:'Heading',P:'Text',IMG:'Image',UL:'List',OL:'List',BLOCKQUOTE:'Quote',PRE:'Code',HR:'Divider'})[el.tagName]||'Content';
}
function SortableBlock({id,html,index,count,disabled,onMove,onCopy,onRemove,onConfigure,onReplace,onSaveTemplate}){
 const {t}=useLocale();
 const [expanded,setExpanded]=useState(false);
 const root=document.createElement('div');root.innerHTML=html;const section=root.firstElementChild?.hasAttribute('data-bw-section')?root.firstElementChild:null;
 const {attributes,listeners,setNodeRef,setActivatorNodeRef,transform,transition,isDragging}=useSortable({id,disabled});
 const action=(Icon,label,handler,off=false)=><Button type="button" variant="secondary" className="bw-admin-action" title={t(label)} aria-label={t(label)+' '+(index+1)} disabled={disabled||off} onClick={handler}><Icon size={16}/></Button>;
 return <article ref={setNodeRef} className="bw-page-block" data-dragging={isDragging} style={{transform:CSS.Transform.toString(transform),transition}}>
 <header><button type="button" className="secondary bw-admin-action bw-page-block-grip" ref={setActivatorNodeRef} {...attributes} {...listeners} disabled={disabled} aria-label={t('Move block')+' '+(index+1)}><GripVertical size={18}/></button><span className="bw-page-block-index">{String(index+1).padStart(2,'0')}</span><strong>{t(labelFor(html))}</strong><div className="bw-page-block-actions">{action(ArrowUp,'Déplacer avant',()=>onMove(index,index-1),index===0)}{action(ArrowDown,'Déplacer après',()=>onMove(index,index+1),index===count-1)}{section&&action(Settings2,'Section properties',()=>setExpanded(v=>!v))}{action(Layers,'Save as template',()=>onSaveTemplate(html))}{action(Copy,'Duplicate',()=>onCopy(index))}{action(Trash2,'Supprimer',()=>onRemove(index))}</div></header>
 {expanded&&section&&<div className="bw-section-inspector"><label>{t('Layout')}<select disabled={disabled} value={section.getAttribute('data-bw-section')} onChange={e=>onConfigure(index,{layout:e.target.value})}>{sectionLayouts.filter(l=>columnCount(l)===section.children.length).map(l=><option key={l} value={l}>{l}</option>)}</select></label>{Object.entries(sectionOptions).map(([key,values])=><label key={key}>{t(key)}<select disabled={disabled} value={readSectionProperties(section)[key]} onChange={e=>onConfigure(index,{[key]:e.target.value})}>{values.map(v=><option key={v} value={v}>{t(v)}</option>)}</select></label>)}</div>}
 {expanded&&section&&<ColumnOrganizer html={html} disabled={disabled} onChange={next=>onReplace(index,next)}/>}
 <div className="bw-page-block-preview"><RichContent value={encodeRich(html)}/></div>
 </article>;
}
export function PageBlockOrganizer({value,onChange,disabled=false,call}){
 const {t}=useLocale();
 const [history,setHistory]=useState({past:[],future:[],expected:value}),[error,setError]=useState(''),[templateDraft,setTemplateDraft]=useState(null);
 const current=history.expected===value?history:{past:[],future:[],expected:value};
 const blocks=value?split(value):[],ids=blocks.map((_,i)=>'block-'+i);
 const sensors=useSensors(useSensor(PointerSensor,{activationConstraint:{distance:8}}),useSensor(KeyboardSensor,{coordinateGetter:sortableKeyboardCoordinates}));
 function commit(next){
  if(disabled)return;
  const encoded=encodeRich(sanitizeRich(next.join('')));
  if(encoded.length>20000){setError('Limite de 20 000 caractères HTML atteinte.');return}
  if(encoded===value)return;
  setError('');setHistory({past:[...current.past.slice(-19),value],future:[],expected:encoded});onChange(encoded);
 }
 function undo(){if(disabled||!current.past.length)return;const next=current.past.at(-1);setHistory({past:current.past.slice(0,-1),future:[value,...current.future],expected:next});onChange(next);setError('')}
 function redo(){if(disabled||!current.future.length)return;const next=current.future[0];setHistory({past:[...current.past,value],future:current.future.slice(1),expected:next});onChange(next);setError('')}
 function configure(index,patch){
  const root=document.createElement('div');root.innerHTML=blocks[index]||'';const el=root.firstElementChild;
  if(!el?.hasAttribute('data-bw-section'))return;
  if(patch.layout&&sectionLayouts.includes(patch.layout)&&columnCount(patch.layout)===el.children.length)el.setAttribute('data-bw-section',patch.layout);
  for(const [key,val] of Object.entries(sectionPropertyAttributes({...readSectionProperties(el),...patch})))el.setAttribute(key,val);
  commit(blocks.map((b,i)=>i===index?el.outerHTML:b));
 }
 function move(from,to){const next=moveBlock(blocks,from,to);if(next!==blocks)commit(next)}
 return <section className="bw-page-organizer"><div className="bw-page-organizer-head"><Layers size={18}/><strong>{t('Content blocks')} · {blocks.length}</strong><div className="bw-page-block-actions"><Button variant="secondary" className="bw-admin-action" disabled={disabled||!current.past.length} title={t('Annuler')} aria-label={t('Annuler')} onClick={undo}><Undo2 size={17}/></Button><Button variant="secondary" className="bw-admin-action" disabled={disabled||!current.future.length} title={t('Rétablir')} aria-label={t('Rétablir')} onClick={redo}><Redo2 size={17}/></Button></div></div>
 {error&&<p role="alert" className="error">{t(error)}</p>}
 <TemplateLibrary call={call} disabled={disabled} draft={templateDraft} onDraft={setTemplateDraft} onInsert={html=>commit([...blocks,html])} onSavePage={()=>setTemplateDraft(blocks.join(''))}/>
 {!blocks.length&&<p className="muted">{t('Aucun résultat')}</p>}
 <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={({active,over})=>{if(over)move(ids.indexOf(active.id),ids.indexOf(over.id))}}><SortableContext items={ids} strategy={verticalListSortingStrategy}>{blocks.map((html,i)=><SortableBlock key={ids[i]} id={ids[i]} html={html} index={i} count={blocks.length} disabled={disabled} onMove={move} onConfigure={configure} onReplace={(index,html)=>commit(blocks.map((b,i)=>i===index?html:b))} onSaveTemplate={setTemplateDraft} onCopy={index=>commit(duplicateBlock(blocks,index))} onRemove={index=>commit(removeBlock(blocks,index))}/>)}</SortableContext></DndContext></section>;
}
