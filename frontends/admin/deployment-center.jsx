import React,{useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {Server,ShieldCheck,History,AlertTriangle,RefreshCw,Search,Layers,Cpu,MemoryStick,HardDrive,Eye,Copy,CheckCircle2,Clock,Network,Workflow,ExternalLink} from 'lucide-react';
import {Button,PageHeader,LoadingState} from '../shared/ui';
import {MetricCard} from '../shared/components/AdminPrimitives.jsx';
import {Modal} from '../shared/components/Modal';
import {HistoricalAnalytics,MonitoringAlerts} from './deployment-analytics.jsx';
import './deployment-center.css';

const endpoint='/api/configuration/admin/deployments';
function Status({good,children}){return <span className="deploy-status" data-good={good}>{children}</span>}
function date(value){return value?new Date(value).toLocaleString():'—'}
function Resource({label,value,detail,icon:Icon}){
 const valid=Number.isFinite(value),pct=valid?Math.max(0,Math.min(100,value)):0;
 return <article className="deploy-resource"><div><Icon size={20}/><span>{label}</span><strong>{valid?pct.toFixed(1)+'%':'—'}</strong></div><div className="deploy-meter" role="meter" aria-label={label} aria-valuemin={0} aria-valuemax={100} aria-valuenow={valid?pct:undefined}><span data-high={pct>=85} style={{width:pct+'%'}}/></div><small>{detail||'Not collected'}</small></article>
}
const gib=n=>Number.isFinite(n)?(n/1073741824).toFixed(2)+' GiB':'—';
const percent=m=>m?.total>0?100*m.used/m.total:null;
function Resources({data}){
 const rows=[['Memory',data?.memory,MemoryStick],['Swap',data?.swap,MemoryStick],['Disk',data?.disk,HardDrive]];
 return <section className="card deploy-panel"><h2>Host resources</h2><p className="muted">Point-in-time Linux host measurements · not a historical trend</p><div className="deploy-resource-grid"><Resource label="CPU" value={data?.cpu_percent} icon={Cpu} detail={data?data.cpu_count+' logical CPUs · load '+data.load_1m.toFixed(2):null}/>{rows.map(([label,m,icon])=><Resource key={label} label={label} icon={icon} value={percent(m)} detail={m?gib(m.used)+' / '+gib(m.total):null}/>)}</div></section>
}
function Broker({data,matches}){
 if(!data?.available)return <p className="muted" role="status">RabbitMQ metrics unavailable in this snapshot.</p>;
 return <><div className="deploy-broker-kpis">{[['Queues',data.queue_count],['Ready',data.ready],['Unacknowledged',data.unacknowledged],['Consumers',data.consumers]].map(([label,value])=><MetricCard key={label} label={label} value={value}/>)}</div><p className="muted">Polling workers may have no registered consumers. Backlog alone does not establish a failure.</p>{data.truncated&&<p>Showing the first 200 queues by backlog.</p>}<table><thead><tr><th>Queue</th><th>Ready</th><th>Unacknowledged</th><th>Consumers</th></tr></thead><tbody>{data.queues.filter(q=>matches(q.name)).map(q=><tr key={q.name}><td>{q.name}</td><td><strong className={q.messages_ready?'deploy-backlog':''}>{q.messages_ready}</strong></td><td>{q.messages_unacknowledged}</td><td>{q.consumers}</td></tr>)}</tbody></table></>
}
function Topology({data,matches}){
 if(!Array.isArray(data))return <p className="muted">Service topology unavailable in this snapshot.</p>;
 return <div className="deploy-topology">{data.filter(g=>matches(g.family)||g.members.some(m=>matches(m.service))).map(g=><article key={g.family}><header><Server size={18}/><strong>{g.family}</strong><small>{g.members.filter(m=>m.state==='running').length}/{g.members.length} running</small></header><div>{g.members.map(m=><div className="deploy-topology-member" key={m.service}><span title={m.service}>{m.service}</span><Status good={m.state==='running'&&['healthy','not-configured'].includes(m.health)}>{m.state==='running'?m.health==='not-configured'?'Running':m.health:m.state}</Status></div>)}</div></article>)}</div>
}
const github='https://github.com/rami-aouinti/bro-world-cqrs-symfony-7/actions';
function Pipeline({data,matches}){
 if(!data)return <p className="muted">CI snapshot unavailable. Run the host CI collector.</p>;
 const updates=data.comparison.filter(c=>c.status==='candidate').length;
 return <div className="deploy-ci"><div className="deploy-banner"><Status good={!data.stale}>{data.stale?'Stale CI snapshot':'CI snapshot available'}</Status><span>{date(data.generated_at)}</span><span>{data.stale?'—':updates} candidate updates</span></div>
 <h3>Recent workflow runs</h3><div className="deploy-timeline">{data.runs.filter(r=>matches(r.workflow)||matches(r.conclusion||r.status)).map(r=><article key={r.id}><span className="deploy-timeline-icon"><Workflow size={18}/></span><div><strong>{r.workflow}</strong><small>{date(r.created_at)} · {r.sha.slice(0,12)}</small><Status good={r.conclusion==='success'}>{r.conclusion||r.status}</Status></div><a href={github+'/runs/'+r.id} target="_blank" rel="noopener noreferrer" aria-label="Open GitHub workflow"><ExternalLink size={18}/></a></article>)}</div>
 <h3>Backend & frontend release comparison</h3><p className="muted">Backend candidates passed bounded PHPUnit discovery; frontend candidates come from successful publishing workflows with unchanged frontend sources. Preflight and approval are still required. An unknown result does not mean up to date.</p>{!data.discovery_available&&<p role="status">Candidate discovery unavailable.</p>}
 <table><thead><tr><th>Family</th><th>Deployed</th><th>Discovered</th><th>Comparison</th><th>Job</th></tr></thead><tbody>{data.comparison.filter(c=>matches(c.family)||matches(c.status)).map(c=><tr key={c.family}><td>{c.family}</td><td><code>{c.deployed?.slice(0,12)||'—'}</code></td><td><code>{c.candidate?.slice(0,12)||'—'}</code></td><td><Status good={c.status==='current'}>{data.stale?'Stale':({current:'Current',candidate:'Candidate update',review:'Review required',unknown:'Unknown'})[c.status]}</Status></td><td>{c.run_id&&<a href={github+'/runs/'+c.run_id+(c.job_id?'/job/'+c.job_id:'')} target="_blank" rel="noopener noreferrer" aria-label="Open CI job"><ExternalLink size={16}/></a>}</td></tr>)}</tbody></table></div>
}
export function DeploymentCenter({call}){
 const [tab,setTab]=useState('releases'),[filter,setFilter]=useState(''),[selected,setSelected]=useState(null),[copyState,setCopyState]=useState('');
 const query=useQuery({queryKey:['deployment-center'],queryFn:({signal})=>call(endpoint,{signal}),refetchInterval:60000,retry:1});
 const r=query.data;
 const families=r?.integrity?.families||[],containers=r?.containers||[],history=r?.history||[],alerts=r?.alerts||[];
 const matches=(value)=>String(value??'').toLowerCase().includes(filter.trim().toLowerCase());
 const stale=r&&(r.stale||Date.now()-Date.parse(r.generated_at)>600000);
 const running=containers.filter(c=>c.running).length;
 return <section className="deploy-center">
 <PageHeader eyebrow="INFRASTRUCTURE / OPERATIONS" title="Deployment Center" description="Production releases, container health and deployment history." actions={<Button variant="secondary" disabled={query.isFetching} onClick={()=>query.refetch()}><RefreshCw size={16}/> Refresh</Button>}/>
 {query.isPending&&<LoadingState label="Loading deployment snapshot…"/>}
 {query.isError&&<p role="alert" className="error">Unable to refresh deployment snapshot. {query.error?.message}</p>}
 {r&&<>
 <div className="deploy-banner" role="status"><Status good={!stale&&!query.isError&&r.status==='ok'}>{stale?'Stale snapshot':query.isError?'Refresh failed':r.status==='ok'?'Operational':'Attention required'}</Status><span>Snapshot: {date(r.generated_at)}</span><span>Read-only · GHCR</span></div>
 <div className="dashboard-kpis">
 <MetricCard label="Application families" value={families.length} icon={<Layers size={20}/>}/>
 <MetricCard label="Running containers" value={running+' / '+containers.length} icon={<Server size={20}/>}/>
 <MetricCard label="Image drift" value={r.integrity.problem_families} icon={<ShieldCheck size={20}/>}/>
 <MetricCard label="Alerts" value={Array.isArray(r.monitoring_alerts)?r.monitoring_alerts.filter(a=>a.severity!=='info').length:alerts.length} icon={<AlertTriangle size={20}/>}/>
 </div>
 <Resources data={r.resources}/>
 <HistoricalAnalytics data={r.metrics_history} generatedAt={r.generated_at}/>
 <section className="card deploy-panel">
 <div className="deploy-toolbar"><div role="group" aria-label="Deployment views">{[['releases','Releases'],['containers','Containers'],['history','History'],['topology','Architecture'],['rabbitmq','RabbitMQ'],['ci','CI / CD'],['alerts','Alerts']].map(([key,label])=><button type="button" className="secondary" aria-pressed={tab===key} key={key} onClick={()=>{setTab(key);setFilter('')}}>{label}</button>)}</div><label className="deploy-search"><Search size={16}/><input aria-label="Filter results" placeholder="Filter…" value={filter} onChange={e=>setFilter(e.target.value)}/></label></div>
 <div className="deploy-table-wrap">
 {tab==='releases'&&<table><thead><tr><th>Family</th><th>Revision / digest</th><th>Active</th><th>Integrity</th><th>Actions</th></tr></thead><tbody>{families.filter(f=>matches(f.family)||matches(f.revision)).map(f=><tr key={f.family}><td><strong>{f.family}</strong></td><td><code title={f.revision}>{f.revision?.slice(0,12)||'—'}</code><details><summary>Digest</summary><code className="deploy-digest">{f.pinned?.split('@')[1]||'—'}</code></details></td><td>{f.active}</td><td><Status good={!f.problems.length}>{f.problems.length?'Attention':'Verified'}</Status>{f.problems.map(p=><small key={p}>{p}</small>)}</td><td><button type="button" className="secondary" aria-label={'View '+f.family} title="Release details" onClick={()=>{setSelected(f.family);setCopyState('')}}><Eye size={16}/></button></td></tr>)}</tbody></table>}
 {tab==='containers'&&<table><thead><tr><th>Service</th><th>State</th><th>Health</th><th>Restarts</th><th>OOM</th></tr></thead><tbody>{containers.filter(c=>matches(c.service)||matches(c.status)).map((c,i)=><tr key={c.service+'-'+i}><td>{c.service}</td><td><Status good={c.running}>{c.status}</Status></td><td>{c.health}</td><td>{c.restarts}</td><td>{c.oom?'Yes':'No'}</td></tr>)}</tbody></table>}
 {tab==='history'&&<div className="deploy-timeline">{history.filter(h=>matches(h.family)||matches(h.status)||matches(h.id)).map(h=><article key={h.kind+h.id}><span className="deploy-timeline-icon">{h.status==='success'?<CheckCircle2 size={18}/>:<Clock size={18}/>}</span><div><strong>{h.family||h.kind}</strong><small>{h.id} · {h.sha?.slice(0,12)||h.head?.slice(0,12)||'—'}</small></div><Status good={['success','manual_rollback_success','planned'].includes(h.status)}>{h.status}</Status></article>)}</div>}

 {tab==='topology'&&<Topology data={r.topology} matches={matches}/>}
 {tab==='rabbitmq'&&<Broker data={r.rabbitmq} matches={matches}/>}
 {tab==='ci'&&<Pipeline data={r.ci} matches={matches}/>}
 {tab==='alerts'&&<MonitoringAlerts data={r.monitoring_alerts} legacy={alerts} matches={matches}/>}
 </div></section>
 <Modal open={!!selected} onClose={()=>setSelected(null)} title="Release details">{families.filter(f=>f.family===selected).map(f=><div key={f.family} className="deploy-release-details"><h3>{f.family}</h3><Status good={!f.problems.length}>{f.problems.length?'Attention':'Verified'}</Status><p>Active containers: {f.active}</p><label>Git revision</label><code>{f.revision||'—'}</code><label>Immutable image</label><code>{f.pinned||'—'}</code><Button variant="secondary" disabled={!f.pinned} onClick={async()=>{try{await navigator.clipboard.writeText(f.pinned);setCopyState('Copied')}catch{setCopyState('Copy unavailable')}}}><Copy size={16}/> Copy image reference</Button><small role="status">{copyState}</small>{f.problems.map(p=><p className="error" key={p}>{p}</p>)}</div>)}</Modal>
 </>}
 </section>
}
