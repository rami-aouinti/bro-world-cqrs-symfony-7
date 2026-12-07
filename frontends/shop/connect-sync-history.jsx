import React,{useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {History,RotateCcw,Ban,RefreshCw,X} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {syncHistoryPath,syncStatus} from './connect-sync-model.js';

function HistoryPage({account,id,draft,job,kind}){
 const [offset,setOffset]=useState(0);
 const q=useQuery({queryKey:['connect-customer',account,id,'sync-history',draft,job,kind,offset],queryFn:({signal})=>callForAccount(account,syncHistoryPath(id,draft,job,kind,offset),{signal}),retry:false,gcTime:0});
 return <section aria-label={kind==='audit'?'Management audit':'Direct retries'}>
 <header className="connect-sync-history-header"><h4>{kind==='audit'?'Management audit':'Direct retries'}</h4><button type="button" className="secondary" disabled={q.isFetching} onClick={()=>q.refetch()} aria-label="Refresh history"><RefreshCw size={15}/></button></header>
 {q.isPending?<TableSkeleton rows={3} columns={2}/>:q.isError?<Feedback title="History unavailable" onRetry={()=>q.refetch()}/>:<>
 {q.data.items.length===0?<p>No events recorded on this page.</p>:<ol className="connect-sync-timeline">{q.data.items.map(item=>{
  const status=syncStatus(item.status);
  const title=item.action==='manual_retry'?'Manual retry requested':item.action==='cancelled'?'Synchronization cancelled':'Management action';
  const Icon=item.action==='cancelled'?Ban:item.action==='manual_retry'?RotateCcw:History;
  return <li key={item.id}><span className="connect-sync-timeline-icon">{kind==='audit'?<Icon size={16}/>:<RotateCcw size={16}/>}</span><div><strong>{kind==='audit'?title:item.mode+' synchronization'}</strong><small className="connect-sync-meta">{item.created_at} UTC</small>{kind==='retries'&&<><small className="connect-sync-meta">{item.id}</small><small className="connect-sync-meta">Attempts: {item.attempt_count??'—'}</small></>}</div>{kind==='retries'&&<span className="connect-diagnostic-status" data-tone={status.tone}>{status.label}</span>}</li>;
 })}</ol>}
 <div className="connect-draft-actions"><button type="button" className="secondary" disabled={offset===0||q.isFetching} onClick={()=>setOffset(x=>x-50)}>Previous</button><button type="button" className="secondary" disabled={q.isFetching||q.data.items.length<50||offset>=10000} onClick={()=>setOffset(x=>x+50)}>Next</button></div>
 </>}</section>;
}
export function SyncJobHistory({account,id,draft,job,onClose}){
 const [kind,setKind]=useState('audit');
 return <section className="connect-sync-history" aria-label="Job history">
 <header className="connect-sync-history-header"><h4><History size={17}/> Job history</h4><button type="button" className="secondary" aria-label="Close job history" onClick={onClose}><X size={15}/></button></header>
 <small className="connect-sync-meta">Job: {job.id}</small>
 {job.retry_of_job_id&&<small className="connect-sync-meta">Retry of: {job.retry_of_job_id}</small>}
 <div className="connect-draft-actions"><button type="button" className="secondary" aria-pressed={kind==='audit'} onClick={()=>setKind('audit')}>Audit</button><button type="button" className="secondary" aria-pressed={kind==='retries'} onClick={()=>setKind('retries')}>Retries</button></div>
 <HistoryPage key={job.id+':'+kind} account={account} id={id} draft={draft} job={job.id} kind={kind}/>
 </section>;
}
