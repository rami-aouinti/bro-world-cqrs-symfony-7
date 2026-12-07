import React,{useEffect,useRef,useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {BarChart3,Download,RefreshCw,X} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {syncAnalyticsPath,SYNC_REPORT_PERIODS} from './connect-sync-model.js';

const format=value=>value==null?'—':new Intl.NumberFormat(undefined,{maximumFractionDigits:2}).format(value);
function Activity({series}){
 const max=Math.max(1,...series.map(row=>row.completed+row.failed+row.cancelled));
 return <div className="connect-analytics-chart">
 <h5>Daily synchronization activity</h5>
 <div className="connect-analytics-legend"><span data-kind="completed">Completed</span><span data-kind="failed">Failed</span><span data-kind="cancelled">Cancelled</span></div>
 <div className="connect-analytics-bars" role="img" aria-label="Daily terminal jobs. Exact values are in the table below.">
 {series.map(row=><div key={row.day} className="connect-analytics-column" title={row.day+': '+row.completed+' completed, '+row.failed+' failed, '+row.cancelled+' cancelled'}><div className="connect-analytics-stack">{['completed','failed','cancelled'].map(kind=><span key={kind} data-kind={kind} style={{height:(100*row[kind]/max)+'%'}}/>)}</div><small>{row.day.slice(8)}</small></div>)}
 </div></div>;
}
export function SyncAnalytics({account,id,draft,onClose}){
 const [days,setDays]=useState(7),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const pending=useRef(null);
 useEffect(()=>()=>pending.current?.abort(),[]);
 const q=useQuery({queryKey:['connect-customer',account,id,'sync-analytics',draft,days],queryFn:({signal})=>callForAccount(account,syncAnalyticsPath(id,draft,days),{signal}),retry:false,staleTime:60000,gcTime:0});
 async function download(){
  if(pending.current||q.isError||!q.data)return;
  const controller=new AbortController();pending.current=controller;setBusy(true);setError('');
  let url;
  try{
   const blob=await callForAccount(account,syncAnalyticsPath(id,draft,days,true),{signal:controller.signal,responseType:'blob',headers:{Accept:'text/csv'}});
   if(controller.signal.aborted)return;
   if(!(blob instanceof Blob)||blob.type.split(';')[0].trim().toLowerCase()!=='text/csv'||blob.size>65536)throw new Error('Unexpected report');
   url=URL.createObjectURL(blob);
   const link=document.createElement('a');link.href=url;link.download='synchronization-report-'+days+'d.csv';document.body.appendChild(link);
   try{link.click()}finally{link.remove()}
  }catch{if(!controller.signal.aborted)setError('CSV download unavailable. Please retry.')}
  finally{if(url)setTimeout(()=>URL.revokeObjectURL(url),1000);pending.current=null;if(!controller.signal.aborted)setBusy(false)}
 }
 const totals=q.data?.totals;
 return <section className="connect-sync-history connect-analytics" aria-label="Synchronization analytics">
 <header className="connect-sync-history-header"><h4><BarChart3 size={17}/> Synchronization analytics</h4><button type="button" className="secondary" title="Close analytics" aria-label="Close analytics" onClick={onClose}><X size={15}/></button></header>
 <div className="connect-draft-actions"><label>Period <select value={days} disabled={busy} onChange={e=>{setDays(Number(e.target.value));setError('')}}>{SYNC_REPORT_PERIODS.map(n=><option key={n} value={n}>{n} days</option>)}</select></label><button type="button" className="secondary" disabled={q.isFetching||busy} title="Refresh analytics" aria-label="Refresh analytics" onClick={()=>q.refetch()}><RefreshCw size={15}/></button><button type="button" className="secondary" disabled={busy||q.isPending||q.isError} title="Download CSV report" aria-label="Download CSV report" onClick={download}><Download size={15}/></button></div>
 {error&&<p role="alert">{error}</p>}
 {q.isPending?<TableSkeleton rows={4} columns={4}/>:q.isError?<Feedback title="Analytics unavailable" onRetry={()=>q.refetch()}/>:<>
 <small>Complete UTC days: {q.data.from} to {q.data.until_exclusive} (exclusive). Today is excluded.</small>
 <div className="connect-draft-summary">{[['Success rate',totals.success_rate==null?'—':format(totals.success_rate)+'%'],['Completed jobs',format(totals.completed)],['Failed jobs',format(totals.failed)],['Products processed',format(totals.processed)],['Mean successful attempt',totals.mean_successful_attempt_seconds==null?'—':format(totals.mean_successful_attempt_seconds)+' s'],['Cancelled jobs',format(totals.cancelled)]].map(([label,value])=><article key={label}><small>{label}</small><strong>{value}</strong></article>)}</div>
 <Activity series={q.data.series}/>
 <h5>Product reconciliation</h5><div className="connect-draft-summary">{[['Added','added'],['Modified','changed'],['Unchanged','unchanged']].map(([label,key])=><article key={key}><small>{label}</small><strong>{format(totals[key])}</strong></article>)}</div>
 <details><summary>Daily data</summary><div className="connect-members-scroll"><table className="connect-members-table"><thead><tr><th>UTC day</th><th>Completed</th><th>Failed</th><th>Cancelled</th><th>Products</th></tr></thead><tbody>{q.data.series.map(row=><tr key={row.day}><td>{row.day}</td><td>{format(row.completed)}</td><td>{format(row.failed)}</td><td>{format(row.cancelled)}</td><td>{format(row.processed)}</td></tr>)}</tbody></table></div></details>
 </>}</section>;
}
