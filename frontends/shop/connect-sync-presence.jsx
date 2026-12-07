import React,{useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {PackageSearch,RefreshCw,X} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {syncPresencePath} from './connect-sync-model.js';

export function SyncPresence({account,id,draft,onClose}){
 const [filter,setFilter]=useState('missing'),[offset,setOffset]=useState(0);
 const q=useQuery({queryKey:['connect-customer',account,id,'sync-presence',draft,filter,offset],queryFn:({signal})=>callForAccount(account,syncPresencePath(id,draft,filter,offset),{signal}),retry:false,staleTime:60000,gcTime:0});
 return <section className="connect-sync-history connect-presence" aria-label="Product presence">
 <header className="connect-sync-history-header"><h4><PackageSearch size={17}/> Product presence</h4><button type="button" className="secondary" aria-label="Close presence monitoring" onClick={onClose}><X size={15}/></button></header>
 <p className="connect-sync-meta">Absence is observational, not proof of deletion. No products are automatically deleted.</p>
 <div className="connect-draft-actions"><label>Presence <select value={filter} onChange={e=>{setFilter(e.target.value);setOffset(0)}}><option value="missing">Potentially missing</option><option value="present">Observed present</option><option value="all">All known products</option></select></label><button type="button" className="secondary" aria-label="Refresh presence" title="Refresh presence" disabled={q.isFetching} onClick={()=>q.refetch()}><RefreshCw size={15}/></button></div>
 {q.isPending?<TableSkeleton rows={3} columns={4}/>:q.isError?<Feedback title="Presence report unavailable" onRetry={()=>q.refetch()}/>:<>
 <div className="connect-draft-summary">{[['Known products','total'],['Observed present','present'],['Potentially missing','missing']].map(([label,field])=><article key={field}><small>{label}</small><strong>{q.data[field]}</strong></article>)}</div>
 <div className="connect-members-scroll"><table className="connect-members-table connect-presence-table"><thead><tr><th>Product</th><th>Presence</th><th>Last seen (UTC)</th><th>Missing since (UTC)</th><th>Missed full syncs</th></tr></thead><tbody>{q.data.items.map(p=><tr key={p.external_id}><td><strong>{p.name??p.sku??p.external_id}</strong><small className="connect-sync-meta">{p.sku??p.external_id}</small></td><td><span className="connect-diagnostic-status" data-tone={p.missing_since?'warning':'success'}>{p.missing_since?'Potentially missing':'Present'}</span></td><td>{p.last_seen_at??'—'}</td><td>{p.missing_since??'—'}</td><td>{p.missing_full_count}</td></tr>)}</tbody></table></div>
 {!q.data.items.length&&<p>No products match this filter.</p>}
 <div className="connect-draft-actions"><button type="button" className="secondary" disabled={!offset||q.isFetching} onClick={()=>setOffset(x=>x-20)}>Previous</button><button type="button" className="secondary" disabled={q.isFetching||q.data.items.length<20||offset>=10000} onClick={()=>setOffset(x=>x+20)}>Next</button></div>
 </>}</section>;
}
