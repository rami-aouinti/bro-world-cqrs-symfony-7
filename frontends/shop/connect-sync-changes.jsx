import React,{useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {GitCompare,RefreshCw,X,ArrowUp,ArrowDown} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {syncChangesPath,diffValue} from './connect-sync-model.js';

const labels={productNumber:'SKU',name:'Name',stock:'Stock',active:'Active'};
export function SyncProductChanges({account,id,draft,job,onClose}){
 const [type,setType]=useState('all'),[offset,setOffset]=useState(0);
 const q=useQuery({queryKey:['connect-customer',account,id,'sync-changes',draft,job,type,offset],queryFn:({signal})=>callForAccount(account,syncChangesPath(id,draft,job,type,offset),{signal}),retry:false,gcTime:0,staleTime:60000});
 return <section className="connect-sync-history connect-product-changes" aria-label="Product changes">
 <header className="connect-sync-history-header"><h4><GitCompare size={17}/> Product changes</h4><button type="button" className="secondary" aria-label="Close product changes" onClick={onClose}><X size={15}/></button></header>
 <div className="connect-draft-actions"><label>Change type <select value={type} onChange={e=>{setType(e.target.value);setOffset(0)}}><option value="all">All changes</option><option value="added">Added</option><option value="modified">Modified</option></select></label><button type="button" className="secondary" disabled={q.isFetching} aria-label="Refresh changes" onClick={()=>q.refetch()}><RefreshCw size={15}/></button></div>
 {q.isPending?<TableSkeleton rows={3} columns={4}/>:q.isError?<Feedback title="Product changes unavailable" onRetry={()=>q.refetch()}/>:<>
 {!q.data.items.length&&<p>No recorded changes on this page.</p>}
 {q.data.items.map(item=><article className="connect-product-diff" key={item.external_id}><header><div><strong>{item.fields.find(f=>f.field==='productNumber'&&f.after_present)?.after??item.external_id}</strong><small className="connect-sync-meta">{item.external_id} · {item.created_at} UTC</small></div><span className="connect-diagnostic-status" data-tone={item.change_type==='added'?'success':'warning'}>{item.change_type==='added'?'Added':'Modified'}</span></header>
 <div className="connect-members-scroll"><table className="connect-members-table connect-diff-table"><thead><tr><th>Field</th><th>Before</th><th>After</th><th>Delta</th></tr></thead><tbody>{item.fields.map(f=><tr key={f.field}><td>{labels[f.field]??f.field}</td><td>{diffValue(f.before_present,f.before)}</td><td>{diffValue(f.after_present,f.after)}</td><td>{typeof f.delta==='number'?<span className="connect-diff-delta" data-direction={f.delta>0?'up':f.delta<0?'down':'flat'}>{f.delta>0?<ArrowUp size={13}/>:f.delta<0?<ArrowDown size={13}/>:null}{f.delta>0?'+':''}{f.delta}</span>:'—'}</td></tr>)}</tbody></table></div></article>)}
 <div className="connect-draft-actions"><button type="button" className="secondary" disabled={!offset||q.isFetching} onClick={()=>setOffset(x=>x-20)}>Previous</button><button type="button" className="secondary" disabled={q.isFetching||q.data.items.length<20||offset>=10000} onClick={()=>setOffset(x=>x+20)}>Next</button></div>
 </>}</section>;
}
