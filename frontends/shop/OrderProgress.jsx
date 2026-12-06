import React from 'react';
import {ClipboardCheck,PackageCheck,CreditCard,CheckCircle2,AlertCircle} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {orderProgress} from './order-progress.js';
const icons={pending:ClipboardCheck,reserved:PackageCheck,authorized:CreditCard,paid:CheckCircle2};
const labels={pending:'Order prepared',reserved:'Stock reserved',authorized:'Payment authorized',paid:'Order confirmed'};
export function OrderProgress({status,reason}){
 const {t}=useLocale(),progress=orderProgress(status);
 return <section className="bw-order-progress" aria-label={t('Order progress')}>
 <h2>{t('Order progress')}</h2>
 {progress.interrupted?<p className="bw-order-progress-interrupted"><AlertCircle size={18} aria-hidden="true"/>{t(status==='cancelled'&&reason==='Insufficient stock'?'Insufficient stock':status==='declined'||reason==='Payment declined'?'Payment declined':status==='cancelled'?'Annulée':'Order processing interrupted')}</p>:<ol>{progress.stages.map(({key,state})=>{const Icon=icons[key];return <li key={key} data-state={state} aria-current={state==='current'?'step':undefined}><span className="bw-order-progress-icon">{state==='complete'?<CheckCircle2 size={20} aria-hidden="true"/>:<Icon size={20} aria-hidden="true"/>}</span><strong>{t(labels[key])}</strong><small>{t(state==='complete'?'Completed':state==='current'?'In progress':state==='upcoming'?'Pending':'Unknown')}</small></li>})}</ol>}
 </section>;
}
