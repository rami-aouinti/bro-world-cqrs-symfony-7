import {useLocale} from '../locale';
import React from 'react';
import {StatusBadge,EmptyState} from '../ui';
const colors=['#2563eb','#0d9488','#d97706','#dc2626','#9333ea','#64748b'];
export function StatusChart({rows,title='Répartition des statuts',description='Données de la page actuelle'}){const {t}=useLocale();
 const counts=Object.entries(rows.reduce((acc,row)=>{const s=String(row.status||'unknown');acc[s]=(acc[s]||0)+1;return acc},Object.create(null))).sort((a,b)=>b[1]-a[1]);
 let offset=0;
 return <section className="card bw-status-chart"><div><h2>{t(title)}</h2><p className="muted">{t(description)}</p></div>{!rows.length?<EmptyState title="Aucune donnée"/>:<div className="bw-status-chart-body"><div className="bw-donut"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="44" fill="none" stroke="var(--line)" strokeWidth="15"/>{counts.map(([status,n],i)=>{const length=n/rows.length*100,start=offset;offset+=length;return <circle key={status} cx="60" cy="60" r="44" pathLength="100" fill="none" stroke={colors[i%colors.length]} strokeWidth="15" strokeDasharray={length+' '+(100-length)} strokeDashoffset={-start} transform="rotate(-90 60 60)"/>})}</svg><div><small>{t('chart.transactions',{count:rows.length})}</small></div></div><div className="bw-chart-legend">{counts.map(([status,n],i)=><div key={status}><span className="bw-chart-dot" style={{background:colors[i%colors.length]}}/><StatusBadge status={status}/><strong>{n}</strong><small>{Math.round(n/rows.length*100)} %</small></div>)}</div></div>}</section>;
}
