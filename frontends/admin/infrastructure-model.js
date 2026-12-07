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

export function brokerModel(report,stale=false){
 const bindings=report?.broker_bindings?.bindings||[];
 const queues=report?.rabbitmq?.queues||[];
 const nodes=new Map();
 const add=(id,name,kind,metrics)=>{if(!nodes.has(id))nodes.set(id,{id,name,kind,status:stale?'Unknown':'Running',metrics,rows:[]})};
 for(const q of queues)add('queue:'+q.name,q.name,'Queue',q);
 const edges=[];
 for(const b of bindings){
  const source='exchange:'+b.source_name;
  const kind=b.destination_kind==='exchange'?'Exchange':'Queue';
  const target=kind.toLowerCase()+':'+b.destination_name;
  add(source,b.source_name,'Exchange');add(target,b.destination_name,kind);
  edges.push({id:JSON.stringify([source,target,b.routing_key]),source,target,label:b.routing_key});
 }
 return {nodes:[...nodes.values()].map(n=>({...n,status:'Unknown'})),edges:[...new Map(edges.map(e=>[e.id,e])).values()]};
}
export function layoutNodes(nodes,edges){
 const levels=new Map(nodes.map(n=>[n.id,0]));
 // Bounded relaxation: cycles cannot make the algorithm unbounded.
 for(let i=0;i<Math.min(nodes.length,8);i++){
  let changed=false;
  for(const e of edges){if(!levels.has(e.source)||!levels.has(e.target))continue;
   const next=Math.min(8,levels.get(e.source)+1);
   if(next>levels.get(e.target)){levels.set(e.target,next);changed=true}}
  if(!changed)break;
 }
 const counts=new Map();
 return new Map(nodes.map(n=>{const level=levels.get(n.id),row=counts.get(level)||0;counts.set(level,row+1);return [n.id,{x:row*290,y:level*125}]}));
}

export function simulateFailure(model,id){
 const affected=impactOf(id,model.edges);
 return {failed:id,affected:[...affected].sort()};
}
export function workerSummary(model){
 const workers=model.nodes.filter(n=>n.kind==='Worker');
 return {total:workers.length,healthy:workers.filter(n=>['Healthy','Running'].includes(n.status)).length,
  attention:workers.filter(n=>['Down','Degraded','Restarting'].includes(n.status)).length,
  other:workers.filter(n=>!['Healthy','Running','Down','Degraded','Restarting'].includes(n.status)).length};
}
