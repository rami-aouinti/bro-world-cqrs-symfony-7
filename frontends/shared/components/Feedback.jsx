import React from 'react';
import {AlertCircle,RefreshCw,SearchX} from 'lucide-react';
import {useLocale} from '../locale';
import {Button} from '../ui';
import './Feedback.css';

export function Feedback({kind='error',title,description,onRetry,children}){
 const {t}=useLocale();
 const Icon=kind==='empty'?SearchX:AlertCircle;
 return <section className="bw-feedback" data-kind={kind} role={kind==='error'?'alert':undefined}>
  <span className="bw-feedback-icon"><Icon size={25} aria-hidden="true"/></span>
  <h2>{t(title)}</h2>{description&&<p>{t(description)}</p>}
  {(onRetry||children)&&<div className="bw-feedback-actions">{onRetry&&<Button variant="secondary" onClick={onRetry}><RefreshCw size={16} aria-hidden="true"/>{t('Réessayer')}</Button>}{children}</div>}
 </section>;
}
export function TableSkeleton({rows=6,columns=4}){
 const {t}=useLocale();
 return <div className="bw-table-skeleton" role="status" aria-busy="true" aria-label={t('Chargement…')}>
  <div aria-hidden="true" className="bw-table-skeleton-toolbar"><span/><span/></div>
  {Array.from({length:rows+1},(_,row)=><div aria-hidden="true" key={row} className="bw-table-skeleton-row" style={{gridTemplateColumns:'repeat('+columns+',minmax(0,1fr))'}}>{Array.from({length:columns},(_,column)=><span key={column}/>)}</div>)}
 </div>;
}
