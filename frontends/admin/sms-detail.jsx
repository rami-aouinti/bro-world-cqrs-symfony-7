import React,{useEffect,useState} from 'react';
import {RefreshCw,AlertTriangle} from 'lucide-react';
import {EntityDetailDrawer} from '../shared/components/EntityDetailDrawer.jsx';
import {TableSkeleton} from '../shared/components/Feedback.jsx';
import {useLocale} from '../shared/locale';
import {formatMicros} from './sms-governance.js';
import {notificationDate} from './notification-jobs.js';
import {detailUrl,detailSnapshot} from './sms-detail.js';

export function SmsDetail({row,call,onClose}){
 const {t,locale}=useLocale();
 const [revision,setRevision]=useState(0);
 const [state,setState]=useState({loading:true,data:null,error:false});
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true,data:null,error:false});
  Promise.resolve().then(()=>call(detailUrl(row),{signal:controller.signal})).then(data=>detailSnapshot(data,row)).then(data=>{
   if(!controller.signal.aborted)setState({loading:false,data,error:false});
  }).catch(()=>{if(!controller.signal.aborted)setState({loading:false,data:null,error:true})});
  return()=>controller.abort();
 },[call,row,revision]);
 const data=state.data;
 const badge=value=><span className="bw-sms-status" data-status={value}>{t('sms.state.'+value)}</span>;
 const date=value=>notificationDate(value,locale);
 const fields=data?[
  {label:'notification.id',value:<code className="bw-sms-detail-id">{data.attempt.notification_id}</code>},
  {label:'Tentatives',value:data.attempt.attempt},
  {label:'Fournisseur',value:data.attempt.provider},
  {label:'Statut',value:badge(data.attempt.status)},
  {label:'sms.governance.budget',value:formatMicros(data.attempt.reserved_micros,locale)},
  {label:'notification.created',value:date(data.attempt.created_at)},
  {label:'sms.operations.updated',value:date(data.attempt.updated_at)}
 ]:[];
 return <EntityDetailDrawer open onClose={onClose} title="sms.detail.title" name={row.provider} fields={fields} actions={<button type="button" className="secondary" disabled={state.loading} aria-label={t('Actualiser')} title={t('Actualiser')} onClick={()=>setRevision(n=>n+1)}><RefreshCw size={17} aria-hidden="true"/></button>}>
  {state.loading&&<TableSkeleton rows={4} columns={2}/>}
  {state.error&&<p role="alert" className="error">{t('sms.governance.error')}</p>}
  {data&&<div className="bw-sms-detail">
   {data.attempt.status==='unknown'&&<p className="bw-sms-review"><AlertTriangle size={18} aria-hidden="true"/>{t('sms.detail.unknown')}</p>}
   <section><h3>{t('sms.detail.segments')}</h3>
    {!data.segments.length&&<p className="muted">{t('Aucun résultat')}</p>}
    <ul className="bw-sms-history">{data.segments.map((segment,index)=><li key={index}><div>{badge(segment.status)}<small>{date(segment.created_at)}</small></div><small>{date(segment.updated_at)}</small></li>)}</ul>
    {data.segments_truncated&&<p role="status">{t('sms.detail.truncated')}</p>}
   </section>
   <section><h3>{t('sms.detail.receipts')}</h3>
    {!data.receipts.length&&<p className="muted">{t('Aucun résultat')}</p>}
    <ul className="bw-sms-history">{data.receipts.map((receipt,index)=><li key={index}>{badge(receipt.status)}<small>{date(receipt.received_at)}</small></li>)}</ul>
    {data.receipts_truncated&&<p role="status">{t('sms.detail.truncated')}</p>}
   </section>
  </div>}
 </EntityDetailDrawer>;
}
