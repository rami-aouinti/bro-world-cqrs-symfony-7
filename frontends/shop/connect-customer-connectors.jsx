import React,{useEffect,useRef,useState} from 'react';
import {useQuery,useQueryClient} from '@tanstack/react-query';
import {Activity,History,Plug,ShoppingBag,ShieldCheck,RefreshCw} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {draftPath,diagnosticStatus,diagnosticError,canTestDraft} from './connect-diagnostics-model.js';
import {ConnectorLifecycleActions} from './connect-lifecycle.jsx';
import {ConnectorSyncDashboard} from './connect-sync.jsx';
import {ConnectorScheduleManager} from './connect-schedule.jsx';
import {RealConnectorSetup} from './connect-real-setup.jsx';
import './connect-customer-connectors.css';

function Status({value}){
 const status=diagnosticStatus(value);
 return <span className="connect-diagnostic-status" data-tone={status.tone}>{status.label}</span>
}
function DiagnosticHistory({account,id,draft}){
 const query=useQuery({queryKey:['connect-customer',account,id,'draft-history',draft],queryFn:({signal})=>callForAccount(account,draftPath(id,draft,'diagnostics'),{signal}),retry:false,staleTime:0,gcTime:0});
 return <section className="connect-diagnostic-history" aria-label="Diagnostic history"><header><h4>Diagnostic history</h4><button type="button" className="secondary" title="Refresh history" aria-label="Refresh history" disabled={query.isFetching} onClick={()=>query.refetch()}><RefreshCw size={15}/></button></header>{query.isPending?<TableSkeleton rows={3} columns={3}/>:query.isError?<Feedback title="History unavailable" description="Refresh to try again." onRetry={()=>query.refetch()}/>:query.data.items.length?<div className="connect-members-scroll"><table className="connect-members-table"><thead><tr><th>Started (UTC)</th><th>Status</th><th>Finished (UTC)</th></tr></thead><tbody>{query.data.items.map(attempt=><tr key={attempt.id}><td>{attempt.started_at}</td><td><Status value={attempt.status}/></td><td>{attempt.finished_at||'—'}</td></tr>)}</tbody></table></div>:<p>No diagnostics recorded yet.</p>}</section>
}
function DraftCard({account,id,draft,enabled,lifecycle}){
 const [open,setOpen]=useState(false),[busy,setBusy]=useState(false),[error,setError]=useState(''),[result,setResult]=useState(null);
 const lock=useRef(false),controller=useRef(null),client=useQueryClient();
 useEffect(()=>()=>controller.current?.abort(),[]);
 async function run(){
  if(!enabled||lock.current)return;
  lock.current=true;setBusy(true);setError('');setResult(null);
  const request=new AbortController();controller.current=request;
  try{
   const response=await callForAccount(account,draftPath(id,draft.id,'test'),{method:'POST',signal:request.signal});
   if(!request.signal.aborted){setResult(response.status);setOpen(true)}
  }catch(err){if(!request.signal.aborted){setError(diagnosticError(err.status));setOpen(true)}}
  finally{
   lock.current=false;
   if(!request.signal.aborted){setBusy(false);await client.invalidateQueries({queryKey:['connect-customer',account,id,'draft-history',draft.id]})}
  }
 }
 return <article className="connect-draft-card"><header><span className="connect-market-icon"><ShoppingBag size={22} aria-hidden="true"/></span><div><h4>{draft.name}</h4><small>{draft.connector==='shopware'?'Shopware 6':draft.connector}</small></div><span className="connect-market-preview">Draft</span></header><small>Created {draft.created_at} UTC</small><div className="connect-draft-actions"><button type="button" className="secondary" disabled={!enabled||busy} title={enabled?'Test connection':'Testing disabled'} onClick={run}><Activity size={16}/>{busy?'Testing…':'Test connection'}</button><button type="button" className="secondary" aria-expanded={open} aria-label="Toggle diagnostic history" title="Diagnostic history" onClick={()=>setOpen(x=>!x)}><History size={16}/></button></div>{result&&<div role="status"><Status value={result}/></div>}{error&&<p role="alert">{error}</p>}{open&&<DiagnosticHistory account={account} id={id} draft={draft.id}/>}{lifecycle&&<ConnectorLifecycleActions account={account} id={id} draft={draft} disabled={busy} onChanged={async()=>{setResult(null);await client.invalidateQueries({queryKey:["connect-customer",account,id]})}}/>}<ConnectorSyncDashboard key={account+":"+id+":"+draft.id} account={account} id={id} draft={draft.id}/><ConnectorScheduleManager key={"schedule:"+account+":"+id+":"+draft.id} account={account} id={id} draft={draft.id}/></article>
}
export function CustomerConnectors({account,id}){
 const [creating,setCreating]=useState(false),client=useQueryClient();
 const query=useQuery({queryKey:['connect-customer',account,id,'connector-drafts'],queryFn:({signal})=>callForAccount(account,draftPath(id),{signal}),retry:false,staleTime:0,gcTime:0});
 return <section className="connect-insights" aria-label="My connectors"><header className="connect-market-heading"><div><h3><Plug size={20}/> My connectors</h3><p>Manage isolated connector drafts and verify API access.</p></div><ShieldCheck size={22}/></header>{query.isPending?<TableSkeleton rows={3} columns={3}/>:query.isError?<Feedback title="Connectors unavailable" description="An eligible subscription and management permissions are required." onRetry={()=>query.refetch()}/>:<><div className="connect-draft-summary"><article><small>Stored drafts</small><strong>{query.data.items.length}</strong></article><article><small>Diagnostics</small><strong>{query.data.test_enabled?'Enabled':'Disabled'}</strong></article><article><small>Synchronization</small><strong>See connector status</strong></article></div>{query.data.create_enabled===true?<><button type="button" className="secondary" aria-expanded={creating} onClick={()=>setCreating(v=>!v)}>{creating?"Close setup":"Add Shopware connector"}</button>{creating&&<RealConnectorSetup account={account} id={id} onClose={()=>setCreating(false)} onCreated={async()=>{setCreating(false);await client.invalidateQueries({queryKey:["connect-customer",account,id]})}}/>}</>:<p>New configurations are not enabled yet.</p>}{query.data.items.length?<div className="connect-draft-grid">{query.data.items.map(draft=><DraftCard key={draft.id} account={account} id={id} draft={draft} enabled={canTestDraft(query.data,draft)} lifecycle={query.data.lifecycle_enabled===true}/>)}</div>:<Feedback kind="empty" title="No connector drafts" description="Explore the marketplace to preview a connector setup."/>}</>}</section>
}
