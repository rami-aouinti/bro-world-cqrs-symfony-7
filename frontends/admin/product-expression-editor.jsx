import React,{useState} from 'react';
import {Button} from '../shared/ui';
import {Modal} from '../shared/components/Modal';
import {useLocale} from '../shared/locale';
import {expressionValid,newRule,newGroup,statuses,currencies} from './product-filter-expression.js';
const labels={status:'Statut',currency:'Devise',cents:'Prix en centimes'};
function Group({value,onChange,depth=0,currency}){
 const {t}=useLocale();
 const change=(i,next)=>onChange({...value,rules:value.rules.map((r,j)=>i===j?next:r)});
 return <fieldset className="bw-expression-group"><legend>{t('Filtres')} · {depth+1}</legend>
 <div className="bw-expression-controls"><select aria-label="AND / OR" value={value.logic} onChange={e=>onChange({...value,logic:e.target.value})}><option value="and">AND</option><option value="or">OR</option></select><Button variant="secondary" disabled={value.rules.length>=8||depth>=3} onClick={()=>onChange({...value,rules:[...value.rules,newRule()]})}>+ {t('Filtres')}</Button>{depth<2&&<Button variant="secondary" disabled={value.rules.length>=8} onClick={()=>onChange({...value,rules:[...value.rules,newGroup()]})}>+ AND / OR</Button>}</div>
 {value.rules.map((r,i)=><div className="bw-expression-rule" key={i}>{'logic' in r?<Group value={r} onChange={v=>change(i,v)} depth={depth+1} currency={currency}/>:<div className="bw-expression-fields">
 <select aria-label={t('Filtres')} value={r.field} onChange={e=>{const field=e.target.value;change(i,{field,op:'eq',value:field==='status'?'published':field==='currency'?'EUR':0})}}>{Object.entries(labels).map(([field,label])=><option key={field} value={field} disabled={field==='cents'&&!currency}>{t(label)}</option>)}</select>
 <select aria-label={t('Action')} value={r.op} onChange={e=>change(i,{...r,op:e.target.value})}>{(r.field==='cents'?['eq','ne','gte','lte']:['eq','ne']).map(op=><option key={op} value={op}>{({eq:'=',ne:'≠',gte:'≥',lte:'≤'})[op]}</option>)}</select>
 {r.field==='cents'?<input aria-label={t('Prix en centimes')} type="number" min="0" max="2147483647" step="1" value={r.value??''} onChange={e=>change(i,{...r,value:e.target.value===''?null:Number(e.target.value)})}/>:<select aria-label={t(labels[r.field])} value={r.value} onChange={e=>change(i,{...r,value:e.target.value})}>{(r.field==='status'?statuses:currencies).map(v=><option key={v} value={v}>{t(v)}</option>)}</select>}</div>}
 <Button variant="secondary" disabled={value.rules.length===1} onClick={()=>onChange({...value,rules:value.rules.filter((_,j)=>i!==j)})} aria-label={t('Supprimer')}>×</Button></div>)}</fieldset>
}
export function ProductExpressionEditor({value,onApply,currency}){
 const {t}=useLocale();const [open,setOpen]=useState(false),[draft,setDraft]=useState(newGroup);
 const valid=expressionValid(draft,currency);
 return <><Button variant="secondary" aria-pressed={!!value} onClick={()=>{setDraft(value??newGroup());setOpen(true)}}>{t('Filtres')} · AND/OR{value?' ✓':''}</Button>
 <Modal open={open} onClose={()=>setOpen(false)} title="Filtres"><Group value={draft} onChange={setDraft} currency={currency}/><div className="bw-expression-controls"><Button variant="secondary" onClick={()=>{onApply(null);setOpen(false)}}>{t('Réinitialiser')}</Button><Button disabled={!valid} onClick={()=>{onApply(draft);setOpen(false)}}>{t('Appliquer')}</Button></div>{!valid&&<p role="alert" className="error">{t('Invalid filter expression')}</p>}</Modal></>;
}
