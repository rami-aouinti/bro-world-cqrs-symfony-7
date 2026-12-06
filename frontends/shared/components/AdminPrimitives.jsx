import React from 'react';
import {Search,RotateCcw,X,Layers} from 'lucide-react';
import {useLocale} from '../locale';
import {Button} from '../ui';
import {IconButton} from './IconButton';
import './AdminPrimitives.css';

export function SearchFilter({value,onChange,onReset,maxLength=100}){
 const {t}=useLocale();
 return <div className="bw-search-filter"><label><span>{t('Recherche')}</span><span className="bw-search-input"><Search size={16} aria-hidden="true"/><input type="search" maxLength={maxLength} value={value} onChange={e=>onChange(e.target.value)} placeholder={t('Recherche')}/></span></label><IconButton icon={RotateCcw} label={t('Réinitialiser')} onClick={onReset}/></div>;
}
export function BulkActionBar({count,onClear,children}){
 const {t,locale}=useLocale();
 if(!count)return null;
 return <div className="bw-dt-selection bw-bulk-bar"><span role="status"><Layers size={16} aria-hidden="true"/>{new Intl.NumberFormat(locale).format(count)} · {t('Sélectionné')}</span><div className="bw-bulk-actions">{children}<IconButton icon={X} label={t('Annuler')} size="sm" onClick={onClear}/></div></div>;
}
export function MetricCard({label,value,description,icon,action}){
 const {t}=useLocale();
 return <article className="dashboard-kpi"><div className="dashboard-kpi__top"><span>{t(label)}</span>{icon&&<span className="dashboard-kpi__icon">{icon}</span>}</div><strong>{value??'—'}</strong>{description&&<p>{t(description)}</p>}{action}</article>;
}
export function ActivityItem({icon,title,description,status,value,variant}){
 return <div className="dashboard-activity"><div className={'dashboard-activity__mark'+(variant==='payment'?' dashboard-activity__mark--payment':'')}>{icon}</div><div className="dashboard-activity__main"><strong>{title}</strong>{description&&<small>{description}</small>}</div><div className="dashboard-activity__end">{status}{value!=null&&<strong>{value}</strong>}</div></div>;
}
