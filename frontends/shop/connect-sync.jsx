import React,{useEffect,useRef,useState} from 'react';
import {useQuery,useQueryClient} from '@tanstack/react-query';
import {RefreshCw,Play,Database,Ban,RotateCcw,Check,X,History,BarChart3,GitCompare,PackageSearch} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {syncPath,syncStatus,syncActive,syncError,syncActionPath,canSyncAction} from './connect-sync-model.js';

import {SyncJobHistory} from './connect-sync-history.jsx';
import {SyncAnalytics} from './connect-sync-analytics.jsx';
import {SyncProductChanges} from './connect-sync-changes.jsx';
import {SyncPresence} from './connect-sync-presence.jsx';

function Status({value}){
 const s=syncStatus(value);
 return <span className="connect-diagnostic-status" data-tone={s.tone}>{s.label}</span>;
}
function Products({account,id,draft,job}){
 const [offset,setOffset]=useState(0);
 const q=useQuery({queryKey:['connect-customer',account,id,'sync-products',draft,job,offset],queryFn:({signal})=>callForAccount(account,syncPath(id,draft,job,true,offset),{signal}),retry:false,gcTime:0});
 return <section aria-label="Staged products"><h4>Staged products</h4>{q.isPending?<TableSkeleton rows={3} columns={4}/>:q.isError?<Feedback title="Products unavailable" onRetry={()=>q.refetch()}/>:<><div className="connect-members-scroll"><table className="connect-members-table"><thead><tr><th>SKU</th><th>Name</th><th>Stock</th><th>Active</th></tr></thead><tbody>{q.data.items.map(p=><tr key={p.external_id}><td>{String(p.payload?.productNumber??'—')}</td><td>{String(p.payload?.name??'—')}</td><td>{String(p.payload?.stock??'—')}</td><td>{p.payload?.active===true?'Yes':p.payload?.active===false?'No':'—'}</td></tr>)}</tbody></table></div>{!q.data.items.length&&<p>No products on this page.</p>}<div className="connect-draft-actions"><button type="button" className="secondary" disabled={!offset} onClick={()=>setOffset(x=>x-50)}>Previous</button><button type="button" className="secondary" disabled={q.data.items.length<50||offset>=10000} onClick={()=>setOffset(x=>x+50)}>Next</button></div></>}</section>;
}
export function ConnectorSyncDashboard({account,id,draft}){
 const [offset,setOffset]=useState(0),[selected,setSelected]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState(''),[confirmation,setConfirmation]=useState(null),[historyJob,setHistoryJob]=useState(null),[analyticsOpen,setAnalyticsOpen]=useState(false),[changesJob,setChangesJob]=useState(null),[presenceOpen,setPresenceOpen]=useState(false);
 const lock=useRef(false),controller=useRef(null),client=useQueryClient();
 const key=['connect-customer',account,id,'sync-jobs',draft];
 useEffect(()=>()=>controller.current?.abort(),[]);
 const q=useQuery({queryKey:[...key,offset],queryFn:({signal})=>callForAccount(account,syncPath(id,draft,null,false,offset),{signal}),retry:false,staleTime:0,gcTime:0,refetchInterval:query=>query.state.data?.items?.some(j=>syncActive(j.status))?5000:false,refetchIntervalInBackground:false});
 const active=q.data?.items?.some(j=>syncActive(j.status))??false;
 const completed=q.data?.items?.find(j=>j.status==='completed');
 const latestCompleted=offset===0?completed:null;
 async function refresh(){
  await Promise.all([client.invalidateQueries({queryKey:key}),client.invalidateQueries({queryKey:['connect-customer',account,id,'sync-presence',draft]}),client.invalidateQueries({queryKey:['connect-customer',account,id,'sync-history',draft]}),client.invalidateQueries({queryKey:['connect-customer',account,id,'sync-schedule',draft]})]);
 }
 // Refresh schedule eligibility when a previously active job completes.
 const observed=useRef(null);
 useEffect(()=>{
  if(offset!==0||!q.data)return;
  const stamp=latestCompleted?.id??null;
  if(observed.current!==stamp){
   observed.current=stamp;
   void client.invalidateQueries({queryKey:['connect-customer',account,id,'sync-schedule',draft]});
   void client.invalidateQueries({queryKey:['connect-customer',account,id,'sync-presence',draft]});
  }
 },[offset,q.data,latestCompleted?.id,client,account,id,draft]);
 async function mutate(action,jobId){
  if(lock.current||q.isError||!q.data)return;
  const job=q.data.items.find(j=>j.id===jobId);
  if(action==='start'){
   if(q.data.start_enabled!==true||active||offset!==0)return;
  }else if(!canSyncAction(job,action,q.data)||(action==='retry'&&(active||offset!==0)))return;
  lock.current=true;setBusy(true);setError('');
  const abort=new AbortController();controller.current=abort;
  try{
   const path=action==='start'?syncPath(id,draft):syncActionPath(id,draft,jobId,action);
   const request={method:'POST',signal:abort.signal};
   if(action==='start')request.body={mode:'full'};
   const result=await callForAccount(account,path,request);
   if(action==='cancel'?result?.status!=='cancelled'||result?.id!==jobId:result?.status!=='queued'||typeof result?.id!=='string')throw new Error('Unconfirmed operation');
   if(!abort.signal.aborted){setConfirmation(null);setOffset(0);setSelected(null);setHistoryJob(null);setChangesJob(null);await refresh();}
  }catch(e){if(!abort.signal.aborted){setError(syncError(e.status));setConfirmation(null);await refresh();}}
  finally{lock.current=false;if(!abort.signal.aborted)setBusy(false);}
 }
 const confirmedJob=q.data?.items?.find(j=>j.id===confirmation?.jobId);
 return <section className="connect-diagnostic-history connect-sync-dashboard" aria-label="Synchronization dashboard">
 <header><h4><Database size={16}/> Synchronization</h4><button type="button" className="secondary" aria-label="Refresh synchronization history" disabled={q.isFetching||busy} onClick={refresh}><RefreshCw size={15}/></button></header>
 {q.isPending?<TableSkeleton rows={3} columns={4}/>:q.isError?<Feedback title="Synchronization unavailable" onRetry={()=>q.refetch()}/>:<>
 <div className="connect-draft-actions"><button type="button" className="secondary" disabled={busy||q.data.start_enabled!==true||offset!==0||active} onClick={()=>mutate('start')}><Play size={16}/> Start full synchronization</button><button type="button" className="secondary" aria-expanded={analyticsOpen} onClick={()=>setAnalyticsOpen(v=>!v)}><BarChart3 size={16}/> Analytics</button><button type="button" className="secondary" aria-expanded={presenceOpen} onClick={()=>setPresenceOpen(v=>!v)}><PackageSearch size={16}/> Presence</button></div>
 {presenceOpen&&<SyncPresence account={account} id={id} draft={draft} onClose={()=>setPresenceOpen(false)}/>}
 {analyticsOpen&&<SyncAnalytics account={account} id={id} draft={draft} onClose={()=>setAnalyticsOpen(false)}/>}
 {q.data.start_enabled!==true&&<p>New synchronization jobs are disabled.</p>}
 {latestCompleted&&<><small>Latest completed job on this page</small><div className="connect-draft-summary">{[['Processed','processed_count'],['Added','added_count'],['Modified','changed_count'],['Unchanged','unchanged_count'],['Newly missing','newly_missing_count'],['Reappeared','reappeared_count']].map(([label,field])=><article key={field}><small>{label}</small><strong>{latestCompleted[field]??'—'}</strong></article>)}</div></>}
 {error&&<p role="alert">{error}</p>}
 {confirmation&&<form className="connect-setup-form connect-member-confirm" onSubmit={e=>{e.preventDefault();void mutate(confirmation.action,confirmation.jobId)}}>
 <p>{confirmation.action==='cancel'?'Cancel this synchronization and discard its incomplete staging data?':'Create a new synchronization using the current committed cursor?'}</p>
 <div className="connect-draft-actions"><button type="submit" className={confirmation.action==='cancel'?'danger':'secondary'} disabled={busy||!canSyncAction(confirmedJob,confirmation.action,q.data)||(confirmation.action==='retry'&&(active||offset!==0))}><Check size={16}/>{busy?'Working…':'Confirm'}</button><button type="button" className="secondary" disabled={busy} onClick={()=>setConfirmation(null)}><X size={16}/> Close</button></div></form>}
 <div className="connect-members-scroll"><table className="connect-members-table connect-sync-table"><thead><tr><th>Created (UTC)</th><th>Status</th><th>Products</th><th>Execution</th><th>Actions</th></tr></thead><tbody>
 {q.data.items.map(j=><tr key={j.id}><td>{j.created_at}<small className="connect-sync-meta">{j.mode}</small></td><td><Status value={j.status}/></td><td>{j.processed_count}</td><td><small className="connect-sync-meta">Attempts: {j.attempt_count??'—'} · Published: {j.publication_count??'—'}</small>{j.retry_at&&<small className="connect-sync-meta">Retry (UTC): {j.retry_at}</small>}{j.last_error_code&&<small className="connect-sync-meta">{String(j.last_error_code).replaceAll('_',' ')}</small>}</td><td><div className="connect-draft-actions">
 <button type="button" className="secondary" disabled={busy} aria-label="View job history" title="View job history" onClick={()=>setHistoryJob(j.id)}><History size={15}/></button>
 {j.status==='completed'&&<button type="button" className="secondary" aria-label="View product changes" title="View product changes" onClick={()=>setChangesJob(j.id)}><GitCompare size={15}/></button>}
 {j.status==='completed'&&<button type="button" className="secondary" aria-label="View staged products" title="View staged products" onClick={()=>setSelected(j.id)}><Database size={15}/></button>}
 {syncActive(j.status)&&<button type="button" className="danger" disabled={busy||!canSyncAction(j,'cancel',q.data)} aria-label="Cancel synchronization" title="Cancel synchronization" onClick={()=>setConfirmation({action:'cancel',jobId:j.id})}><Ban size={15}/></button>}
 {['failed','cancelled'].includes(j.status)&&<button type="button" className="secondary" disabled={busy||active||offset!==0||!canSyncAction(j,'retry',q.data)} aria-label="Retry synchronization" title="Retry synchronization" onClick={()=>setConfirmation({action:'retry',jobId:j.id})}><RotateCcw size={15}/></button>}
 </div></td></tr>)}</tbody></table></div>
 {!q.data.items.length&&<p>No synchronization jobs recorded.</p>}
 <div className="connect-draft-actions"><button type="button" className="secondary" disabled={!offset||busy} onClick={()=>{setSelected(null);setHistoryJob(null);setChangesJob(null);setConfirmation(null);setOffset(x=>x-50)}}>Previous</button><button type="button" className="secondary" disabled={busy||q.data.items.length<50||offset>=10000} onClick={()=>{setSelected(null);setHistoryJob(null);setChangesJob(null);setConfirmation(null);setOffset(x=>x+50)}}>Next</button></div>
 {changesJob&&q.data.items.some(j=>j.id===changesJob&&j.status==='completed')&&<SyncProductChanges key={changesJob} account={account} id={id} draft={draft} job={changesJob} onClose={()=>setChangesJob(null)}/>}
 {historyJob&&q.data.items.some(j=>j.id===historyJob)&&<SyncJobHistory key={historyJob} account={account} id={id} draft={draft} job={q.data.items.find(j=>j.id===historyJob)} onClose={()=>setHistoryJob(null)}/>}
 {selected&&q.data.items.some(j=>j.id===selected&&j.status==='completed')&&<Products key={selected} account={account} id={id} draft={draft} job={selected}/>}
 </>}</section>;
}
