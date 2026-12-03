import React from 'react';
import {ArrowDown,ArrowUp,ArrowUpDown,RefreshCw} from 'lucide-react';
import {useLocale} from '../locale';
import {EmptyState,Button} from '../ui';
import {Pagination} from './Pagination';
import './DataTable.css';

export function DataTable({columns,rows=[],rowKey,caption='Résultats',sort,onSort,loading=false,error='',onRefresh,toolbar,page,total,pageSize,onPageChange,onPageSizeChange,maxPage}){
 const {t,locale}=useLocale();
 const number=new Intl.NumberFormat(locale);
 const count=total??rows.length;
 const pages=pageSize?Math.max(1,Math.min(maxPage??Infinity,Math.ceil(count/pageSize))):1;
 const sortable=c=>Boolean(onSort&&c.sortKey);
 return <section className="bw-data-table" aria-busy={loading}>
  {(toolbar||onRefresh)&&<div className="bw-dt-toolbar"><div className="bw-dt-filters">{toolbar}</div>{onRefresh&&<Button variant="secondary" onClick={onRefresh} disabled={loading} aria-label={t('Actualiser')} title={t('Actualiser')}><RefreshCw size={17} aria-hidden="true"/></Button>}</div>}
  {error&&<p role="alert" className="error">{t(error)}</p>}
  <div className="tablewrap bw-dt-scroll"><table><caption className="bw-sr-only">{t(caption)}</caption>
   <thead><tr>{columns.map(c=>{const active=sort?.key===c.sortKey;const Icon=active?(sort.direction==='desc'?ArrowDown:ArrowUp):ArrowUpDown;return <th key={c.key} scope="col" aria-sort={sortable(c)?active?(sort.direction==='desc'?'descending':'ascending'):'none':undefined}>{sortable(c)?<button type="button" className="bw-dt-sort" onClick={()=>onSort({key:c.sortKey,direction:active&&sort.direction==='asc'?'desc':'asc'})}>{t(c.title)}<Icon size={14} aria-hidden="true"/></button>:t(c.title)}</th>})}</tr></thead>
   <tbody>{loading?Array.from({length:Math.min(pageSize||5,5)},(_,i)=><tr key={'loading-'+i} aria-hidden="true">{columns.map(c=><td key={c.key}><span className="bw-dt-skeleton"/></td>)}</tr>):rows.map(row=><tr key={rowKey(row)}>{columns.map(c=><td key={c.key}>{c.render?c.render(row):row[c.key]}</td>)}</tr>)}</tbody>
  </table>{!loading&&!error&&!rows.length&&<EmptyState title="Aucun résultat"/>}</div>
  {loading&&<span className="bw-sr-only" role="status">{t('Chargement des données…')}</span>}
  {pageSize&&<div className="bw-dt-footer"><span>{number.format(count)} · {t('Résultats')}</span>{onPageSizeChange&&<label>{t('Page')}<select aria-label={t('Résultats')+' / '+t('Page')} value={pageSize} onChange={e=>onPageSizeChange(Number(e.target.value))}>{[10,20,25,50,100].map(n=><option key={n} value={n}>{number.format(n)}</option>)}</select></label>}{onPageChange&&<Pagination page={page} totalPages={pages} onChange={onPageChange} disabled={loading}/>}</div>}
 </section>
}
export {Pagination} from './Pagination';
