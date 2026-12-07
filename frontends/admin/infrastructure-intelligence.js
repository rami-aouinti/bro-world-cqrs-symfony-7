import {graphModel,impactOf} from './infrastructure-model.js';

const finite=v=>typeof v==='number'&&Number.isFinite(v);
const percent=m=>m&&finite(m.used)&&finite(m.total)&&m.total>0?100*m.used/m.total:null;
const median=values=>{const a=values.filter(finite).sort((a,b)=>a-b);return a.length?(a[Math.floor((a.length-1)/2)]+a[Math.floor(a.length/2)])/2:null};
export function analyzeInfrastructure(report,stale=false){
 const model=graphModel(report,stale),findings=[],coverage=[];
 const add=(id,severity,subject,evidence,recommendation,target=null)=>findings.push({id,severity,subject,evidence,recommendation,target});
 if(!report||stale)return {available:false,score:null,findings:[],risks:[],coverage:[],restarts:[],note:'Fresh snapshot required'};
 const host=report.resources;
 const broker=report.rabbitmq;
 const topology=report.infrastructure_graph?.available===true;
 const expected=report.expected_runtime?.configured===true;
 coverage.push({label:'Host resources',available:!!host},{label:'Broker metrics',available:broker?.available===true},{label:'Compose dependencies',available:topology},{label:'Expected runtime',available:expected});
 const metrics=[['RAM',percent(host?.memory),85,95],['Swap',percent(host?.swap),75,95],['Disk',percent(host?.disk),85,95],['CPU',host?.cpu_percent,85,95]];
 for(const [name,value,w,c] of metrics){
  if(!finite(value)||value<w)continue;
  add('pressure:'+name,value>=c?'critical':'warning',name,value.toFixed(1)+'% used','Check sustained pressure and workload; defer noncritical work before restarting anything.');
 }
 if(finite(host?.load_1m)&&finite(host?.cpu_count)&&host.cpu_count>0&&host.load_1m/host.cpu_count>=2)
  add('host-load','warning','Host load',host.load_1m.toFixed(2)+' load / '+host.cpu_count+' CPUs','Inspect CPU and I/O contention; load average is not CPU utilization.');
 const active=model.nodes.filter(n=>['Healthy','Running','Degraded','Down','Restarting'].includes(n.status));
 for(const n of active.filter(n=>['Down','Degraded','Restarting'].includes(n.status))){
  const affected=topology?impactOf(n.id,model.edges).size:null;
  add('component:'+n.id,n.status==='Down'?'critical':'warning',n.id,n.status+(affected===null?'':' · '+affected+' declared dependents'),'Inspect health, dependencies and expected runtime before remediation.',n.id);
 }
 const restarts=(report.containers||[]).filter(c=>c.running&&finite(c.restarts)&&c.restarts>=5).map(c=>({service:c.service,count:c.restarts}));
 for(const r of restarts)add('restart-count:'+r.service,'warning',r.service,r.count+' cumulative restarts','Inspect restart timestamps and logs; cumulative count alone does not establish a restart storm.',r.service);
 if(broker?.available){
  for(const q of broker.queues||[]){
   if(!finite(q.messages_ready)||q.messages_ready<100)continue;
   const noConsumers=q.consumers===0;
   add('queue:'+q.name,'warning',q.name,q.messages_ready+' ready messages'+(noConsumers?' · no registered consumers':''),'Check queue trend and configured workers; polling workers may not register consumers. Do not purge automatically.','queue:'+q.name);
  }
  const now=Date.parse(report.generated_at)/1000;
  const recent=(report.metrics_history||[]).filter(p=>finite(p.ts)&&p.ts>=now-3600&&p.ts<Math.floor(now/300)*300).sort((a,b)=>a.ts-b.ts);
  const baseline=median(recent.map(p=>p.ready));
  if(recent.filter(p=>finite(p.ready)).length>=6&&finite(broker.ready)&&baseline!==null&&broker.ready-baseline>=100&&broker.ready>=2*Math.max(1,baseline))
   add('backlog-anomaly','warning','RabbitMQ backlog',broker.ready+' ready vs recent median '+baseline,'Check producer rate, consumption and retry activity. This is a threshold-based deviation, not a forecast.');
 }
 const risks=topology?model.nodes.filter(n=>!n.id.endsWith('-migrate')).map(n=>({id:n.id,status:n.status,dependents:[...impactOf(n.id,model.edges)].filter(id=>!id.endsWith('-migrate')).length,replicas:n.rows.filter(c=>c.running).length})).filter(n=>n.dependents>0).sort((a,b)=>b.dependents-a.dependents||a.id.localeCompare(b.id)): [];
 const critical=findings.filter(f=>f.severity==='critical').length,warnings=findings.length-critical;
 const complete=coverage.every(c=>c.available);
 // This deliberately is an advisory score, never an availability percentage.
 const score=complete?Math.max(0,100-20*critical-5*warnings):null;
 return {available:true,score,findings:findings.sort((a,b)=>Number(b.severity==='critical')-Number(a.severity==='critical')),risks,coverage,restarts,note:'Rule-based snapshot assessment; not an SLA or prediction'};
}
