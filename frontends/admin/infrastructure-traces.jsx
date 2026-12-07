import React,{useMemo,useState} from 'react';
export function InfrastructureTraces({data,stale}){
 const [id,setId]=useState(''),[errors,setErrors]=useState(false);
 const groups=useMemo(()=>{const map=new Map();for(const r of data?.observations||[]){const a=map.get(r.correlation_id)||[];a.push(r);map.set(r.correlation_id,a)}return [...map.entries()]},[data]);
 const visible=groups.filter(([key,rows])=>key.includes(id.trim().toLowerCase())&&(!errors||rows.some(r=>!r.success)));
 const selected=visible[0];
 return <section className="infra-incident-panel"><h2>Transaction observations</h2><p>HTTP, CQRS, outbox and Messenger consumer log observations · not complete distributed spans. No payloads collected.</p>
 {(!data?.available||stale)&&<p role="status">Trace snapshot unavailable or stale.</p>}
 {data?.partial&&<p>Partial collection; results are not exhaustive.</p>}
 <label>Correlation ID <input value={id} onChange={e=>setId(e.target.value)} placeholder="UUID"/></label><label><input type="checkbox" checked={errors} onChange={e=>setErrors(e.target.checked)}/> Errors only</label>
 <div className="infra-incident-list">{visible.slice(0,30).map(([key,rows])=><button className="secondary" key={key} onClick={()=>setId(key)}>{key} · {rows.length} observations · {rows.filter(r=>!r.success).length} failures</button>)}</div>
 {selected&&<><h3>{selected[0]}</h3><div className="infra-incident-list">{[...selected[1]].sort((a,b)=>Date.parse(a.timestamp)-Date.parse(b.timestamp)).map((r,i)=><article key={i}><strong>{r.service} · {r.kind}</strong><span data-severity={r.success?'info':'critical'}>{r.success?'Success':'Failed'} · {r.duration_ms.toFixed(2)} ms</span><p>{r.operation}</p>{r.kind==='outbox'&&<small>Durable event ID · publication transaction observation</small>}{r.kind==='consumer'&&<small>Attempt {r.attempt} · {r.retry?'Retry scheduled':'No retry indicated'} · {r.correlation_origin==='local'?'Local correlation only':r.correlation_origin==='event_id'?'AMQP event ID':'Propagated correlation'}</small>}<small>{new Date(r.timestamp).toLocaleString()}</small></article>)}</div></>}
 {!visible.length&&<p>No matching observations in the sampled window.</p>}</section>
}
