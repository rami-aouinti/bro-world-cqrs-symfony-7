import React,{useState} from 'react';
export function InfrastructureIncidents({data,stale,onSelect}){
 const [filter,setFilter]=useState('open');
 const rows=data?.incidents||[];
 const shown=rows.filter(r=>filter==='all'||(filter==='open'?!r.resolved_at:!!r.resolved_at));
 return <section className="infra-incident-panel"><header><h2>Incident history</h2><select aria-label="Incident filter" value={filter} onChange={e=>setFilter(e.target.value)}><option value="open">Open</option><option value="resolved">Cleared</option><option value="all">All</option></select></header>
 {(!data?.available||stale)&&<p role="status">Incident snapshot unavailable or stale. No current status can be confirmed.</p>}
 <div className="infra-incident-list">{shown.map(r=><article key={r.key+r.first_seen}><strong>{r.subject}</strong><span data-severity={r.severity}>{r.severity} · {r.resolved_at?'Cleared':r.observation==='unknown'||stale?'Unverified':'Open'}</span><p>{r.message}</p><small>First observed: {new Date(r.first_seen).toLocaleString()} · Last observed: {new Date(r.last_seen).toLocaleString()}</small>{r.resolved_at&&<small>Cleared: {new Date(r.resolved_at).toLocaleString()}</small>}<button className="secondary" onClick={()=>onSelect(r.subject)}>Inspect component</button></article>)}</div>
 {data?.available&&!shown.length&&<p>No matching observed incidents.</p>}<small>History is bounded to 500 records. Detection times are snapshot observations, not exact outage times.</small></section>
}
