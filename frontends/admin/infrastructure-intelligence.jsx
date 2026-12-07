import React,{useMemo,useState} from 'react';
import {Activity,AlertTriangle,ShieldCheck} from 'lucide-react';
import {analyzeInfrastructure} from './infrastructure-intelligence.js';
export function InfrastructureIntelligence({report,stale,onInspect}){
 const result=useMemo(()=>analyzeInfrastructure(report,stale),[report,stale]);
 const [severity,setSeverity]=useState('all');
 const shown=result.findings.filter(f=>severity==='all'||f.severity===severity);
 return <section className="infra-incident-panel infra-intelligence"><header><h2><Activity size={20}/> Smart Infrastructure Intelligence</h2><small>Rule-based · read-only</small></header>
 {!result.available?<p role="status">Fresh snapshot required. No current health assessment available.</p>:<>
 <div className="infra-summary"><div>Advisory health score<strong>{result.score===null?'—':result.score+'/100'}</strong></div><div>Critical findings<strong>{result.findings.filter(f=>f.severity==='critical').length}</strong></div><div>Warnings<strong>{result.findings.filter(f=>f.severity==='warning').length}</strong></div><div>Coverage<strong>{result.coverage.filter(c=>c.available).length}/{result.coverage.length}</strong></div></div>
 <p>{result.note}. Score subtracts 20 per critical finding and 5 per warning; unavailable when required sources are missing.</p><div className="infra-coverage">{result.coverage.map(c=><span key={c.label}>{c.available?'✓':'—'} {c.label}</span>)}</div>
 <header><h3>Prioritized findings</h3><select aria-label="Finding severity" value={severity} onChange={e=>setSeverity(e.target.value)}><option value="all">All</option><option value="critical">Critical</option><option value="warning">Warning</option></select></header>
 <div className="infra-incident-list">{shown.map(f=><article key={f.id}><strong><AlertTriangle size={15}/> {f.subject}</strong><span data-severity={f.severity}>{f.severity} · {f.evidence}</span><p>{f.recommendation}</p>{f.target&&<button className="secondary" onClick={()=>onInspect(f.target)}>Inspect component</button>}</article>)}</div>
 {!shown.length&&<p>No matching rule violations in the available snapshot.</p>}
 <h3>Dependency concentration</h3><p>Declared startup dependencies only. A single observed replica with many dependents is a review candidate, not proof of a single point of failure.</p><div className="infra-trace-table"><table><thead><tr><th>Component</th><th>Transitive dependents</th><th>Running replicas</th><th>Status</th></tr></thead><tbody>{result.risks.slice(0,20).map(r=><tr key={r.id}><td><button className="secondary" onClick={()=>onInspect(r.id)}>{r.id}</button></td><td>{r.dependents}</td><td>{r.replicas}</td><td>{r.status}</td></tr>)}</tbody></table></div>
 {!result.risks.length&&<p>No dependency concentration data available.</p>}
 <small>No autonomous restart, queue purge or configuration mutation is performed.</small></>}
 </section>
}
