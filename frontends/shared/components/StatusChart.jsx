import React,{useId} from 'react';
import {useLocale} from '../locale';
import {EmptyState} from '../ui';
import {statusSegments} from './status-chart-model.js';
const labels={paid:'Payé',cancelled:'Annulé',pending:'En attente',failed:'Échoué',active:'Actif',unknown:'Unknown'};
export function StatusChart({rows=[],title='Répartition des statuts',description='Données de la page actuelle',embedded=false}){
 const {t,locale}=useLocale(),id=useId(),segments=statusSegments(rows);
 const number=new Intl.NumberFormat(locale),percent=new Intl.NumberFormat(locale,{style:'percent',maximumFractionDigits:1});
 return <section className={'bw-status-chart'+(embedded?' bw-status-chart--embedded':' card')} aria-labelledby={id}>
 <header className="bw-status-chart-header">{!embedded&&<h2 id={id}>{t(title)}</h2>}{embedded&&<span className="bw-sr-only" id={id}>{t(title)}</span>}<p className="muted">{t(description)}</p></header>
 {!rows.length?<EmptyState title="Aucune donnée"/>:<div className="bw-status-chart-body">
 <div className="bw-donut"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="48" fill="none" stroke="var(--line)" strokeWidth="12"/>{segments.map(s=><circle key={s.status} cx="60" cy="60" r="48" pathLength="100" fill="none" stroke={s.color} strokeWidth="12" strokeDasharray={s.percent+' '+(100-s.percent)} strokeDashoffset={-s.offset} transform="rotate(-90 60 60)"/>)}</svg><div><strong>{number.format(rows.length)}</strong><small>{t('chart.total')}</small></div></div>
 <ul className="bw-chart-legend">{segments.map(s=><li key={s.status}><span className="bw-chart-dot" style={{background:s.color}} aria-hidden="true"/><span className="bw-chart-label">{t(labels[s.status]||s.status)}</span><strong>{number.format(s.count)}</strong><small>{percent.format(s.percent/100)}</small></li>)}</ul></div>}</section>;
}
