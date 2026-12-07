import React,{useEffect,useState} from 'react';
import {ShieldCheck,RefreshCw,Clock,Wallet,MessageSquare,AlertTriangle} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {governanceSnapshot,formatMicros,attemptStates,inboxStates} from './sms-governance.js';
import './sms-governance.css';

export function SmsGovernance({call}){
 const {t,locale}=useLocale();
 const [revision,setRevision]=useState(0),[state,setState]=useState({loading:true,data:null,error:false});
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true,data:null,error:false});
  Promise.resolve().then(()=>call('/api/notifications/operations/sms/governance',{signal:controller.signal})).then(governanceSnapshot).then(data=>{
   if(!controller.signal.aborted)setState({loading:false,data,error:false});
  }).catch(()=>{if(!controller.signal.aborted)setState({loading:false,data:null,error:true})});
  return()=>controller.abort();
 },[call,revision]);
 const number=new Intl.NumberFormat(locale);
 const data=state.data;
 return <section className="bw-sms-center" aria-label={t('sms.governance.title')} aria-busy={state.loading}>
  <header className="bw-sms-header"><div><h2><ShieldCheck size={22} aria-hidden="true"/>{t('sms.governance.title')}</h2><p>{t('sms.governance.description')}</p></div><button type="button" className="secondary" title={t('Actualiser')} aria-label={t('Actualiser')} disabled={state.loading} onClick={()=>setRevision(n=>n+1)}><RefreshCw size={17} aria-hidden="true"/></button></header>
  {state.loading&&<div role="status" className="bw-sms-loading">{t('Chargement…')}</div>}
  {state.error&&<p className="error" role="alert">{t('sms.governance.error')}</p>}
  {data&&<>
   <div className="bw-sms-safety" data-live={data.live_dispatch_enabled}><ShieldCheck size={18} aria-hidden="true"/><strong>{t(data.live_dispatch_enabled?'sms.governance.liveEnabled':'sms.governance.liveLocked')}</strong></div>
   <div className="bw-sms-grid">{['day','month'].map(period=><article className="bw-sms-panel" key={period}><h3><Wallet size={18} aria-hidden="true"/>{t('sms.governance.'+period)}</h3><small>{data.quotas[period].period_start} · UTC</small><strong className="bw-sms-number">{number.format(data.quotas[period].reserved_count)}</strong><span>{t('sms.governance.reserved')}</span><strong>{formatMicros(data.quotas[period].reserved_micros,locale)}</strong><small>{t('sms.governance.budget')}</small></article>)}</div>
   <div className="bw-sms-grid"><article className="bw-sms-panel"><h3><MessageSquare size={18} aria-hidden="true"/>{t('sms.governance.attempts')}</h3>{attemptStates.map(key=><div className="bw-sms-line" key={key}><span>{t('sms.state.'+key)}</span><strong>{number.format(data.attempts[key])}</strong></div>)}</article>
   <article className="bw-sms-panel"><h3><Clock size={18} aria-hidden="true"/>{t('sms.governance.inbox')}</h3>{inboxStates.map(key=><div className="bw-sms-line" key={key}><span>{t('sms.state.'+key)}</span><strong>{number.format(data.inbox[key])}</strong></div>)}<div className="bw-sms-line"><span>{t('sms.governance.oldest')}</span><strong>{number.format(data.oldest_pending_seconds)} s</strong></div>{data.inbox.review>0&&<p role="status" className="bw-sms-review"><AlertTriangle size={16} aria-hidden="true"/>{t('sms.governance.reviewNeeded')}</p>}</article></div>
  </>}
 </section>;
}
