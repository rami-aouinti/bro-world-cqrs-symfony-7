import {T} from '../locale';
import React,{useState} from 'react';
import {Button} from '../ui';
function sameShape(a,b){if(a===null||b===null)return a===b;if(Array.isArray(a))return Array.isArray(b)&&b.every(x=>a.length?sameShape(a[0],x):x&&typeof x==='object'&&!Array.isArray(x));if(typeof a==='object'){return typeof b==='object'&&!Array.isArray(b)&&Object.keys(a).length===Object.keys(b).length&&Object.keys(a).every(k=>Object.hasOwn(b,k)&&sameShape(a[k],b[k]))}return typeof a===typeof b}
export function JsonEditor({value,onApply,disabled}){
 const [open,setOpen]=useState(false),[raw,setRaw]=useState(''),[error,setError]=useState('');
 const parse=()=>{const result=JSON.parse(raw);if(!sameShape(value,result))throw new Error('Structure ou types incompatibles avec la configuration actuelle');return result};
 return <section className="card"><h2><T>{"Configuration JSON"}</T></h2><Button variant="secondary" disabled={disabled} onClick={()=>{setRaw(JSON.stringify(value,null,2));setError('');setOpen(v=>!v)}}>{open?'Fermer':'Ouvrir l’éditeur JSON'}</Button>{open&&<><textarea className="bw-json-editor" aria-label="Configuration JSON" spellCheck={false} rows={18} value={raw} onChange={e=>setRaw(e.target.value)}/><div className="row"><Button variant="secondary" onClick={()=>{try{setRaw(JSON.stringify(JSON.parse(raw),null,2));setError('')}catch(e){setError(e.message)}}}><T>{"Formater"}</T></Button><Button disabled={disabled} onClick={()=>{try{onApply(parse());setError('');setOpen(false)}catch(e){setError(e.message)}}}><T>{"Appliquer au brouillon local"}</T></Button></div>{error&&<p role="alert" className="error">{error}</p>}<small>La sauvegarde et la validation serveur restent nécessaires. Aucun changement publié automatiquement.</small></>}</section>
}
