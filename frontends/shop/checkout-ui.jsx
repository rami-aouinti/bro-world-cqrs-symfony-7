import React,{useId} from 'react';
import {Link} from 'react-router-dom';
import {Check,MapPin,ShoppingBag,ClipboardCheck} from 'lucide-react';
import {useLocale} from '../shared/locale';
import './checkout-ui.css';

export function CheckoutStepper({step}){
 const {t}=useLocale();
 const steps=[{id:0,label:'Panier',icon:ShoppingBag},{id:1,label:'Livraison',description:'Vos coordonnées',icon:MapPin},{id:2,label:'Vérification',description:'Récapitulatif final',icon:ClipboardCheck}];
 return <ol className="checkout-steps bw-checkout-steps" aria-label={t('Étapes de commande')}>{steps.map(({id,label,description,icon:Icon})=>{
  const complete=id<step,active=id===step;
  const content=<><span className="bw-checkout-step-icon">{complete?<Check size={18} aria-hidden="true"/>:<Icon size={18} aria-hidden="true"/>}</span><div><strong>{t(label)}</strong>{description&&<small>{t(description)}</small>}</div></>;
  return <li key={id} className={complete?'complete':active?'active':''} aria-current={active?'step':undefined}>{id===0?<Link className="checkout-previous-step" to="/cart">{content}</Link>:content}</li>;
 })}</ol>;
}
export function SavedAddressSelector({items=[],onSelect,disabled=false}){
 const {t}=useLocale(),id=useId();
 if(!items.length)return null;
 return <div className="bw-saved-address"><MapPin size={20} aria-hidden="true"/><label htmlFor={id}>{t('Utiliser une adresse enregistrée')}<select id={id} value="" disabled={disabled} onChange={e=>{const selected=items.find(item=>item.id===e.target.value);if(selected)onSelect(selected)}}><option value="">{t('Choisir une adresse')}</option>{items.map(item=><option key={item.id} value={item.id}>{[item.label,item.address,item.city].filter(Boolean).join(' · ')}</option>)}</select></label></div>;
}
export function QuantityControl({name,value,onChange,min=1,max=99,disabled=false,compact=false}){
 const {t}=useLocale();
 const label=t('Quantité')+' — '+name;
 return <div className={compact?'bw-mini-cart-controls bw-quantity-control':'customer-quantity bw-quantity-control'}>
 <button type="button" className="secondary" disabled={disabled||value<=min} aria-label={label+' −'} onClick={()=>onChange(value-1)}>−</button>
 {compact?<span aria-live="polite">{value}</span>:<input type="number" aria-label={label} min={min} max={max} step="1" disabled={disabled} value={value} onChange={e=>{const n=e.target.valueAsNumber;if(Number.isFinite(n))onChange(Math.max(min,Math.min(max,Math.trunc(n))))}}/>}
 <button type="button" className="secondary" disabled={disabled||value>=max} aria-label={label+' +'} onClick={()=>onChange(value+1)}>+</button>
 </div>;
}
