import React,{useState} from 'react';
import {Activity,AlertTriangle,Info,ShieldAlert} from 'lucide-react';

const ranges=[['1h',3600],['6h',21600],['24h',86400],['7d',604800]];
const metrics=[['cpu','CPU','#2563eb'],['ram','RAM','#16a34a'],['swap','Swap','#d97706'],['disk','Disk','#9333ea'],['ready','RabbitMQ ready','#ea580c']];
function Trend({rows,field,label,color,start,end}){
 const valid=rows.filter(p=>Number.isFinite(p[field]));
 const max=field==='ready'?Math.max(1,...valid.map(p=>p[field])):100;
 const x=p=>42+(p.ts-start)/Math.max(1,end-start)*290;
 const y=p=>106-90*Math.min(max,Math.max(0,p[field]))/max;
 let paths=[],segment=[];
 for(const p of rows){
   if(!Number.isFinite(p[field])||(segment.length&&p.ts-segment[segment.length-1].ts>600)){
     if(segment.length)paths.push(segment);segment=[];
   }
   if(Number.isFinite(p[field]))segment.push(p);
 }
 if(segment.length)paths.push(segment);
 return <article className="deploy-trend"><header><strong>{label}</strong><span>{valid.length?valid.at(-1)[field]+(field==='ready'?'':'%'):'—'}</span></header>
 {!valid.length?<p className="muted">No samples in this interval.</p>:<svg viewBox="0 0 344 136" role="img" aria-label={label+' historical samples'}><title>{label+' trend'}</title>{[0,.5,1].map(n=><g key={n}><line x1="42" x2="332" y1={106-90*n} y2={106-90*n} stroke="currentColor" opacity=".14"/><text x="36" y={110-90*n} textAnchor="end" fill="currentColor" fontSize="10">{Math.round(max*n)}</text></g>)}{paths.map((points,i)=><g key={i}><polyline points={points.map(p=>x(p)+','+y(p)).join(' ')} fill="none" stroke={color} strokeWidth="2" vectorEffect="non-scaling-stroke"/>{points.length===1&&<circle cx={x(points[0])} cy={y(points[0])} r="3" fill={color}/>}</g>)}<text x="42" y="126" fontSize="9" fill="currentColor">{new Date(start*1000).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</text><text x="332" y="126" textAnchor="end" fontSize="9" fill="currentColor">{new Date(end*1000).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</text></svg>}
 <small>{valid.length} samples · {valid.length?'Peak '+Math.max(...valid.map(p=>p[field]))+(field==='ready'?'':'%'):'Not collected'}</small></article>
}
export function HistoricalAnalytics({data,generatedAt}){
 const [range,setRange]=useState('1h');
 const end=Math.floor(Date.parse(generatedAt)/1000);
 const start=end-ranges.find(([key])=>key===range)[1];
 const rows=(Array.isArray(data)?data:[]).filter(p=>p.ts>=start&&p.ts<=end).sort((a,b)=>a.ts-b.ts);
 return <section className="card deploy-panel"><div className="deploy-toolbar"><h2><Activity size={20}/> Historical analytics</h2><div role="group" aria-label="Time range">{ranges.map(([key])=><button type="button" className="secondary" key={key} aria-pressed={range===key} onClick={()=>setRange(key)}>{key}</button>)}</div></div><p className="muted">Five-minute snapshots; gaps are not interpolated. CPU is a brief sample, not a five-minute average.</p><div className="deploy-trend-grid">{metrics.map(([field,label,color])=><Trend key={field} {...{rows,field,label,color,start,end}}/>)}</div></section>
}
export function MonitoringAlerts({data,legacy,matches}){
 const [severity,setSeverity]=useState('all');
 const rows=Array.isArray(data)?data:(legacy||[]).map(a=>({severity:a.oom||a.health==='unhealthy'?'critical':'warning',source:'container',subject:a.service,message:a.status+' / '+a.health}));
 const visible=rows.filter(a=>(severity==='all'||a.severity===severity)&&(matches(a.subject)||matches(a.message)||matches(a.source)));
 return <section className="deploy-alert-center"><div className="deploy-toolbar"><h3>Monitoring alerts</h3><div role="group" aria-label="Severity">{['all','critical','warning','info'].map(k=><button type="button" key={k} className="secondary" aria-pressed={severity===k} onClick={()=>setSeverity(k)}>{k} ({k==='all'?rows.length:rows.filter(a=>a.severity===k).length})</button>)}</div></div>{!visible.length&&<p>No matching alerts in this snapshot.</p>}{visible.map((a,i)=>{const Icon=a.severity==='critical'?ShieldAlert:a.severity==='warning'?AlertTriangle:Info;return <article className="deploy-alert" data-severity={a.severity} key={a.subject+a.source+i}><Icon size={20}/><div><strong>{a.subject}</strong><small>{a.source} · {a.message}</small></div><span>{a.severity}</span></article>})}</section>
}
