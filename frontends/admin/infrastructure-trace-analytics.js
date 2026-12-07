export function percentile(values,p){
 const sorted=values.filter(v=>Number.isFinite(v)&&v>=0).sort((a,b)=>a-b);
 return sorted.length?sorted[Math.max(0,Math.min(sorted.length-1,Math.ceil(p*sorted.length)-1))]:null;
}
export function summarizeTraces(rows,slowMs=250){
 const groups=new Map(),errors=new Map();
 for(const r of rows){
  const key=r.service+' / '+r.kind;
  const g=groups.get(key)||{service:r.service,kind:r.kind,rows:[]};g.rows.push(r);groups.set(key,g);
  if(!r.success){const id=JSON.stringify([r.service,r.kind,r.operation]);const e=errors.get(id)||{service:r.service,kind:r.kind,operation:r.operation,count:0};e.count++;errors.set(id,e)}
 }
 return {count:rows.length,failed:rows.filter(r=>!r.success).length,slow:rows.filter(r=>r.duration_ms>=slowMs).length,
 retries:rows.filter(r=>r.kind==='consumer'&&r.retry===true).length,
 services:[...groups.values()].map(g=>({service:g.service,kind:g.kind,count:g.rows.length,failures:g.rows.filter(r=>!r.success).length,p50:percentile(g.rows.map(r=>r.duration_ms),.5),p95:percentile(g.rows.map(r=>r.duration_ms),.95)})).sort((a,b)=>(b.p95??0)-(a.p95??0)),
 errors:[...errors.values()].sort((a,b)=>b.count-a.count)};
}
export function observationWaterfall(rows){
 const valid=rows.filter(r=>Number.isFinite(Date.parse(r.timestamp))&&Number.isFinite(r.duration_ms)&&r.duration_ms>=0).map(r=>({...r,end:Date.parse(r.timestamp),start:Date.parse(r.timestamp)-r.duration_ms})).sort((a,b)=>a.start-b.start);
 if(!valid.length)return {window:0,rows:[]};
 const start=Math.min(...valid.map(r=>r.start)),end=Math.max(...valid.map(r=>r.end)),window=end-start;
 return {window,rows:valid.map(r=>({...r,offset:window?100*(r.start-start)/window:0,width:window?100*r.duration_ms/window:0}))};
}
export function traceExport(rows,metadata){
 return {schema:1,scope:'sampled_observations',partial:!!metadata?.partial,stale:!!metadata?.stale,observations:rows.map(r=>({correlation_id:r.correlation_id,service:r.service,kind:r.kind,operation:r.operation,duration_ms:r.duration_ms,success:r.success,timestamp:r.timestamp,attempt:r.attempt,retry:r.retry,correlation_origin:r.correlation_origin}))};
}
