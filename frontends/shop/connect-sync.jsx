import React,{useEffect,useRef,useState} from 'react';
import {useQuery,useQueryClient} from '@tanstack/react-query';
import {RefreshCw,Play,Database} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {syncPath,syncStatus,syncActive,syncError} from './connect-sync-model.js';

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
 const [offset,setOffset]=useState(0),[selected,setSelected]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const lock=useRef(false),controller=useRef(null),client=useQueryClient();
 const key=['connect-customer',account,id,'sync-jobs',draft];
 useEffect(()=>()=>controller.current?.abort(),[]);
 const q=useQuery({queryKey:[...key,offset],queryFn:({signal})=>callForAccount(account,syncPath(id,draft,null,false,offset),{signal}),retry:false,staleTime:0,gcTime:0,refetchInterval:query=>query.state.data?.items?.some(j=>syncActive(j.status))?5000:false,refetchIntervalInBackground:false});
 async function start(){
  if(q.data?.start_enabled!==true||lock.current||q.data.items.some(j=>syncActive(j.status)))return;
  lock.current=true;setBusy(true);setError('');
  const abort=new AbortController();controller.current=abort;
  try{await callForAccount(account,syncPath(id,draft),{method:'POST',body:{mode:'full'},signal:abort.signal});if(!abort.signal.aborted){setOffset(0);setSelected(null);await client.invalidateQueries({queryKey:key});}}
  catch(e){if(!abort.signal.aborted){setError(syncError(e.status));await client.invalidateQueries({queryKey:key});}}
  finally{lock.current=false;if(!abort.signal.aborted)setBusy(false);}
 }
 return <section className="connect-diagnostic-history" aria-label="Synchronization dashboard"><header><h4><Database size={16}/> Synchronization</h4><button type="button" className="secondary" aria-label="Refresh synchronization history" disabled={q.isFetching} onClick={()=>q.refetch()}><RefreshCw size={15}/></button></header>{q.isPending?<TableSkeleton rows={3} columns={4}/>:q.isError?<Feedback title="Synchronization unavailable" onRetry={()=>q.refetch()}/>:<><div className="connect-draft-actions"><button type="button" className="secondary" disabled={busy||q.data.start_enabled!==true||offset!==0||q.data.items.some(j=>syncActive(j.status))} onClick={start}><Play size={16}/>{busy?'Starting…':'Start full synchronization'}</button></div>{q.data.start_enabled!==true&&<p>Synchronization is disabled.</p>}{error&&<p role="alert">{error}</p>}<div className="connect-members-scroll"><table className="connect-members-table"><thead><tr><th>Created (UTC)</th><th>Status</th><th>Products</th><th>Details</th></tr></thead><tbody>{q.data.items.map(j=><tr key={j.id}><td>{j.created_at}</td><td><Status value={j.status}/></td><td>{j.processed_count}</td><td><button type="button" className="secondary" disabled={j.status!=='completed'} aria-label="View staged products" title="View staged products" onClick={()=>setSelected(j.id)}><Database size={15}/></button></td></tr>)}</tbody></table></div>{!q.data.items.length&&<p>No synchronization jobs recorded.</p>}<div className="connect-draft-actions"><button type="button" className="secondary" disabled={!offset} onClick={()=>{setSelected(null);setOffset(x=>x-50)}}>Previous</button><button type="button" className="secondary" disabled={q.data.items.length<50||offset>=10000} onClick={()=>{setSelected(null);setOffset(x=>x+50)}}>Next</button></div>{selected&&q.data.items.some(j=>j.id===selected&&j.status==='completed')&&<Products key={selected} account={account} id={id} draft={draft} job={selected}/>}</>}</section>;
}
