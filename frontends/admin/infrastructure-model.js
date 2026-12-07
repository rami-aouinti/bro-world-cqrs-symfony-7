export function kind(id){
 if(/outbox|consumer|worker|scheduler|relay|processor|migrate/.test(id))return 'Worker';
 if(/mysql|postgres|keycloak-db/.test(id))return 'Database';
 if(['shop','admin'].includes(id))return 'Frontend';
 if(id.endsWith('-service'))return 'Microservice';
 return 'Infrastructure';
}
export function graphModel(report,stale=false){
 const declared=report?.infrastructure_graph?.services||[];
 const observed=new Map();
 for(const c of report?.containers||[]){
  const rows=observed.get(c.service)||[];rows.push(c);observed.set(c.service,rows);
 }
 const expectedMissing=new Set(report?.expected_runtime?.missing||[]);
 const ids=[...new Set([...declared.map(s=>s.id),...observed.keys(),...expectedMissing])].sort();
 const nodes=ids.map(id=>{
  const rows=observed.get(id)||[];
  let status='Unknown';
  if(!stale){
   if(expectedMissing.has(id))status='Down';
   else if(rows.some(c=>c.status==='restarting'))status='Restarting';
   else if(rows.some(c=>c.health==='unhealthy'||c.oom))status='Degraded';
   else if(rows.some(c=>c.running))status=rows.every(c=>c.running&&c.health==='healthy')?'Healthy':rows.some(c=>!c.running||c.health==='starting')?'Degraded':'Running';
   else if(rows.length)status='Stopped';
   else status='Not created';
  }
  return {id,kind:kind(id),status,rows};
 });
 const edges=declared.flatMap(s=>(s.dependencies||[]).filter(d=>ids.includes(d)).map(d=>({source:s.id,target:d,id:s.id+'->'+d})));
 return {nodes,edges};
}
export function impactOf(id,edges){
 const seen=new Set([id]);let changed=true;
 while(changed){changed=false;for(const e of edges)if(seen.has(e.target)&&!seen.has(e.source)){seen.add(e.source);changed=true}}
 seen.delete(id);return seen;
}
