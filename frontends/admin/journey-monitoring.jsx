import React,{useEffect,useState} from 'react';
import {Activity,Inbox,Clock,ShieldCheck} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {IntelligenceSkeleton} from './intelligence-skeleton';
import {formatDate} from './business-display.js';

export function JourneyMonitoring({call,revision}){
 const {t,locale}=useLocale();
 const [state,setState]=useState({loading:true});
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true});
  call('/api/marketing/admin/journeys/monitoring',{signal:controller.signal})
   .then(data=>{if(!controller.signal.aborted)setState({data})})
   .catch(error=>{if(!controller.signal.aborted)setState({error:error.message||'Request failed'})});
  return()=>controller.abort();
 },[call,revision]);
 const number=new Intl.NumberFormat(locale);
 return <section className="bw-revenue-panel">
  <div className="bw-intelligence-heading"><div><h3><Activity size={20}/> {t('Journey monitoring')}</h3><p className="muted">{t('Unique purchase receipts, not executed journeys or delivered messages.')}</p></div></div>
  {state.loading?<IntelligenceSkeleton/>:state.error?<p role="alert" className="error">{t(state.error)}</p>:(()=>{
   const data=state.data,series=data.series||[],max=Math.max(1,...series.map(row=>Number(row.received)||0));
   return <><div className="bw-campaign-kpis">
    {[[Inbox,'Unique receipts',number.format(data.received_total)],[Clock,'Received in last 24 hours',number.format(data.received_last_24h)],[Clock,'First receipt',formatDate(data.first_received_at_utc,locale)],[Activity,'Last receipt',formatDate(data.last_received_at_utc,locale)]].map(([Icon,label,value])=><article className="card" key={label}><Icon size={20}/><small>{t(label)}</small><strong>{value}</strong></article>)}
   </div><h4>{t('Receipt history')}</h4><div className="bw-revenue-chart">{series.map(row=><div className="bw-revenue-bar" key={row.day}><div className="row"><span>{formatDate(row.day,locale,false)}</span><strong>{number.format(row.received)}</strong></div><div className="bw-revenue-track"><div className="is-current" style={{width:row.received/max*100+'%'}}/></div></div>)}</div>
   <p className="muted">{t('Today is incomplete. Queue backlog and failed messages are not measured here.')}</p><div className="row"><ShieldCheck size={18}/><strong>{t('Automatic purchase journey dispatch disabled')}</strong></div></>;
  })()}
 </section>;
}
