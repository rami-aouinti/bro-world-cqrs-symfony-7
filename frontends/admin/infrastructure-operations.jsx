import React,{useState} from 'react';
import {Server,ShieldCheck,Terminal,Activity} from 'lucide-react';
const date=v=>v?new Date(v).toLocaleString():'—';
const validWorker=s=>/^[a-z0-9][a-z0-9-]{0,100}$/.test(s)&&/-(worker|consumer|outbox|relay)(-|$)/.test(s)&&!s.endsWith('-migrate');
export function OperationsCenter({report,stale,onInspect}){
 const [filter,setFilter]=useState(''),[selected,setSelected]=useState(''),[tab,setTab]=useState('containers');
 const containers=report?.containers||[];
 const shown=containers.filter(c=>c.service.includes(filter.toLowerCase()));
 const detail=containers.find(c=>c.name===selected);
 const audit=report?.operations_audit;
 return <section className="infra-incident-panel infra-ops"><header><h2><ShieldCheck size={20}/> Operations Center</h2><small>Read-only web access</small></header>
 {stale&&<p role="status">Snapshot stale or unavailable. Verify state on host before any maintenance.</p>}
 <div className="infra-tools" role="group" aria-label="Operations view">{[['containers','Containers'],['queues','Queues'],['audit','Operations audit']].map(([key,label])=><button className="secondary" key={key} aria-pressed={tab===key} onClick={()=>setTab(key)}>{label}</button>)}</div>
 <input aria-label="Filter operations" placeholder="Filter by name…" value={filter} onChange={e=>setFilter(e.target.value)}/>
 {tab==='containers'&&<><div className="infra-trace-table"><table><thead><tr><th>Service</th><th>State</th><th>Health</th><th>Restarts</th><th>Inspect</th></tr></thead><tbody>{shown.map((c,i)=><tr key={c.name||i}><td>{c.service}</td><td>{stale?'Unknown':c.status}</td><td>{stale?'Unknown':c.health}</td><td>{c.restarts}</td><td><button className="secondary" aria-label={'Inspect '+c.service} onClick={()=>setSelected(c.name)}><Server size={16}/></button></td></tr>)}</tbody></table></div>
 {detail&&<article className="infra-ops-detail"><h3>{detail.name}</h3><button className="secondary" onClick={()=>onInspect(detail.service)}>Locate in graph</button><p>Started: {date(detail.started_at)} · OOM: {detail.oom?'Yes':'No'} · Exit code: {detail.diagnostics?.exit_code??'—'}</p><p>Health failing streak: {detail.diagnostics?.failing_streak??'—'} · Paused: {detail.diagnostics?.paused?'Yes':'No'}</p><h4><Activity size={16}/> Recent health checks</h4>{(detail.diagnostics?.health_checks||[]).map((h,i)=><div key={i}>{date(h.end)} · Exit {h.exit_code}</div>)}{!detail.diagnostics?.health_checks?.length&&<p>No health check history available.</p>}
 <h4><Terminal size={16}/> Host diagnostics</h4><p>Raw logs remain on the host. Review locally; they may contain sensitive data.</p>{/^[a-z0-9][a-z0-9-]{0,150}$/.test(detail.name)&&<pre>{'docker logs --since 10m --tail 100 '+detail.name}</pre>}
 {!stale&&detail.running&&validWorker(detail.service)&&<><h4>Controlled worker restart</h4><p>Requires shell access and explicit confirmation. Check active work and deployment state first.</p><pre>{'python3 scripts/infrastructure_operations.py '+detail.service+' --confirm "restart '+detail.service+'"'}</pre></>}</article>}</>}
 {tab==='queues'&&<>{!report?.rabbitmq?.available||stale?<p>Queue snapshot unavailable or stale.</p>:<div className="infra-trace-table"><table><thead><tr><th>Queue</th><th>Ready</th><th>Unacked</th><th>Consumers</th></tr></thead><tbody>{(report.rabbitmq.queues||[]).filter(q=>q.name.includes(filter.toLowerCase())).map(q=><tr key={q.name}><td>{q.name}</td><td>{q.messages_ready}</td><td>{q.messages_unacknowledged}</td><td>{q.consumers}</td></tr>)}</tbody></table></div>}<p>Queue counts only; message payloads are not exposed.</p></>}
 {tab==='audit'&&<>{!audit?.available?<p>Audit snapshot unavailable.</p>:<div className="infra-incident-list">{[...(audit.entries||[])].reverse().filter(r=>r.service.includes(filter.toLowerCase())).map((r,i)=><article key={r.id+r.status+i}><strong>{r.service} · {r.action}</strong><span>{r.status}</span><small>{date(r.timestamp)} · Host UID {r.actor_uid}</small></article>)}</div>}<p>Last 100 host-local operations records; not an audit of every Docker action.</p></>}
 </section>
}
