import React,{useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {Server,ShieldCheck,History,AlertTriangle,RefreshCw,Search,Layers} from 'lucide-react';
import {Button,PageHeader,LoadingState} from '../shared/ui';
import {MetricCard} from '../shared/components/AdminPrimitives.jsx';
import './deployment-center.css';

const endpoint='/api/configuration/admin/deployments';
function Status({good,children}){return <span className="deploy-status" data-good={good}>{children}</span>}
function date(value){return value?new Date(value).toLocaleString():'—'}
export function DeploymentCenter({call}){
 const [tab,setTab]=useState('releases'),[filter,setFilter]=useState('');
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
 <MetricCard label="Alerts" value={alerts.length} icon={<AlertTriangle size={20}/>}/>
 </div>
 <section className="card deploy-panel">
 <div className="deploy-toolbar"><div role="group" aria-label="Deployment views">{[['releases','Releases'],['containers','Containers'],['history','History'],['alerts','Alerts']].map(([key,label])=><button type="button" className="secondary" aria-pressed={tab===key} key={key} onClick={()=>{setTab(key);setFilter('')}}>{label}</button>)}</div><label className="deploy-search"><Search size={16}/><input aria-label="Filter results" placeholder="Filter…" value={filter} onChange={e=>setFilter(e.target.value)}/></label></div>
 <div className="deploy-table-wrap">
 {tab==='releases'&&<table><thead><tr><th>Family</th><th>Revision / digest</th><th>Active</th><th>Integrity</th></tr></thead><tbody>{families.filter(f=>matches(f.family)||matches(f.revision)).map(f=><tr key={f.family}><td><strong>{f.family}</strong></td><td><code title={f.revision}>{f.revision?.slice(0,12)||'—'}</code><details><summary>Digest</summary><code className="deploy-digest">{f.pinned?.split('@')[1]||'—'}</code></details></td><td>{f.active}</td><td><Status good={!f.problems.length}>{f.problems.length?'Attention':'Verified'}</Status>{f.problems.map(p=><small key={p}>{p}</small>)}</td></tr>)}</tbody></table>}
 {tab==='containers'&&<table><thead><tr><th>Service</th><th>State</th><th>Health</th><th>Restarts</th><th>OOM</th></tr></thead><tbody>{containers.filter(c=>matches(c.service)||matches(c.status)).map((c,i)=><tr key={c.service+'-'+i}><td>{c.service}</td><td><Status good={c.running}>{c.status}</Status></td><td>{c.health}</td><td>{c.restarts}</td><td>{c.oom?'Yes':'No'}</td></tr>)}</tbody></table>}
 {tab==='history'&&<table><thead><tr><th>Deployment</th><th>Family / type</th><th>Revision</th><th>Status</th></tr></thead><tbody>{history.filter(h=>matches(h.family)||matches(h.status)||matches(h.id)).map(h=><tr key={h.kind+h.id}><td><code>{h.id}</code></td><td>{h.family||h.kind}</td><td>{h.sha?.slice(0,12)||h.head?.slice(0,12)||'—'}</td><td><Status good={['success','manual_rollback_success','planned'].includes(h.status)}>{h.status}</Status></td></tr>)}</tbody></table>}
 {tab==='alerts'&&<>{!alerts.length?<p>No active container alerts in this snapshot.</p>:alerts.filter(a=>matches(a.service)).map((a,i)=><p role="alert" key={i}><AlertTriangle size={16}/> {a.service} · {a.status} · {a.health} {a.oom?'· OOM':''}</p>)}</>}
 </div></section>
 </>}
 </section>
}
