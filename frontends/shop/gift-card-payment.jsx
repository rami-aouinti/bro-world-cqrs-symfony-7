import React,{useState,useRef,useEffect} from 'react';
import {Gift,CheckCircle2,X} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {money} from '../shared/api';
import './gift-cards.css';

export function GiftCardPayment({quote,disabled=false,onApply,onRemove,applied=false,pending=false,error}){
 const {t}=useLocale();
 const [value,setValue]=useState('');
 const input=useRef(null);
 useEffect(()=>{if(!applied)setValue('')},[applied]);
 const apply=()=>{const code=value.trim().toLowerCase();if(/^[a-f0-9]{64}$/.test(code)){onApply(code);setValue('')}};
 const valid=/^[a-f0-9]{64}$/i.test(value.trim());
 return <section className="bw-gift-payment" aria-label={t('Gift card payment')}>
 <h3><Gift size={20} aria-hidden="true"/>{t('Gift card payment')}</h3>
 {applied?<div className="bw-gift-payment-actions"><span>{t('Gift card code entered')}</span><button type="button" className="secondary" disabled={disabled} onClick={()=>{onRemove();setValue('');input.current?.focus()}} aria-label={t('Remove gift card')}><X size={16}/></button></div>:<><label>{t('Gift card code')}<input ref={input} type="password" autoComplete="off" spellCheck={false} autoCapitalize="none" maxLength={64} value={value} disabled={disabled} onChange={e=>setValue(e.target.value)}/></label><button type="button" className="secondary" disabled={disabled||!valid} onClick={apply}>{t('Apply gift card')}</button></>}
 {pending&&applied&&<p role="status">{t('Checking gift card…')}</p>}
 {error&&applied&&<p role="alert">{t('Gift card unavailable')}</p>}
 {applied&&quote&&<div className="bw-gift-payment-summary" aria-live="polite"><div><span><CheckCircle2 size={16}/>{t('Gift card amount')}</span><strong>− {money({cents:quote.applied_cents,currency:quote.currency})}</strong></div><div><span>{t('Remaining payment')}</span><strong>{money({cents:quote.payable_cents,currency:quote.currency})}</strong></div>{!quote.settlement_available&&<p role="status">{t('Gift card settlement unavailable')}</p>}</div>}
 </section>;
}
