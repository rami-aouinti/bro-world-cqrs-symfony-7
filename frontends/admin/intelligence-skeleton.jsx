import React from 'react';
import {useLocale} from '../shared/locale';

export function IntelligenceSkeleton({cards=4,rows=3}){
 const {t}=useLocale();
 return <div className="bw-intelligence-skeleton" role="status" aria-busy="true">
  <span className="muted">{t('Chargement…')}</span>
  <div className="bw-campaign-kpis" aria-hidden="true">
   {Array.from({length:cards},(_,i)=><div className="card" key={i}><span className="bw-skeleton-block bw-skeleton-icon"/><span className="bw-skeleton-block bw-skeleton-label"/><span className="bw-skeleton-block bw-skeleton-value"/></div>)}
  </div>
  <div className="bw-skeleton-rows" aria-hidden="true">{Array.from({length:rows},(_,i)=><span className="bw-skeleton-block" key={i}/>)}</div>
 </div>;
}
