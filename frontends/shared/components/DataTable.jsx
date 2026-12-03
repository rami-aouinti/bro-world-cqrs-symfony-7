import React,{useEffect,useState} from 'react';
import {ArrowDown,ArrowUp,ArrowUpDown,RefreshCw,Settings2,Download} from 'lucide-react';
import {useLocale} from '../locale';
import {EmptyState,Button} from '../ui';
import {Pagination} from './Pagination';
import './DataTable.css';
import {visibleColumns,moveColumn,tableCsv} from './data-table-model';

export function DataTable({columns,rows=[],rowKey,caption='Résultats',sort,onSort,loading=false,error='',onRefresh,toolbar,page,total,pageSize,onPageChange,onPageSizeChange,maxPage,hasNext,cursorPager,tableId,selectable=false,onSelectionChange,exportPage=false}){
 const {t,locale}=useLocale();
 const number=new Intl.NumberFormat(locale);
 const storageKey=tableId?'bw.table.v1.'+tableId:null;
 const [prefs,setPrefs]=useState(()=>{try{const p=JSON.parse(localStorage.getItem(storageKey)||'{}');return {hidden:Array.isArray(p?.hidden)?p.hidden:[],order:Array.isArray(p?.order)?p.order:[]}}catch{return {hidden:[],order:[]}}});
 const [selected,setSelected]=useState([]);
 const [settings,setSettings]=useState(false);
 const shown=visibleColumns(columns,prefs);
 const ids=rows.map(rowKey);
 const selectedHere=ids.filter(id=>selected.includes(id));
 const selection=selectable?selectedHere:[];
 useEffect(()=>{if(storageKey)try{localStorage.setItem(storageKey,JSON.stringify(prefs))}catch{}},[storageKey,prefs]);
 useEffect(()=>{setSelected([])},[page,sort?.key,sort?.direction,loading]);
 function choose(next){setSelected(next);onSelectionChange?.(next)}
 function toggleColumn(key){setPrefs(p=>({...p,hidden:p.hidden.includes(key)?p.hidden.filter(v=>v!==key):[...p.hidden,key]}))}
 function download(){
  const data=selection.length?rows.filter(row=>selection.includes(rowKey(row))):rows;
  const blob=new Blob(['\uFEFF',tableCsv(shown,data,t)],{type:'text/csv;charset=utf-8'});
  const url=URL.createObjectURL(blob),a=document.createElement('a');
  a.href=url;a.download=(tableId||'table')+'-page-'+(page||1)+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
 }
 const count=total??rows.length;
 const pages=pageSize?Math.max(1,Math.min(maxPage??Infinity,Math.ceil(count/pageSize))):1;
 const sortable=c=>Boolean(onSort&&c.sortKey);
 return <section className="bw-data-table" aria-busy={loading}>
  {(toolbar||onRefresh||tableId||exportPage)&&<div className="bw-dt-toolbar"><div className="bw-dt-filters">{toolbar}</div>{tableId&&<Button variant="secondary" onClick={()=>setSettings(v=>!v)} aria-expanded={settings} aria-label={t('Colonnes')} title={t('Colonnes')}><Settings2 size={17} aria-hidden="true"/></Button>}{exportPage&&<Button variant="secondary" disabled={loading||!rows.length||!shown.some(c=>c.exportValue)} onClick={download} title={t('Exporter la page CSV')} aria-label={t('Exporter la page CSV')}><Download size={17} aria-hidden="true"/></Button>}{onRefresh&&<Button variant="secondary" onClick={onRefresh} disabled={loading} aria-label={t('Actualiser')} title={t('Actualiser')}><RefreshCw size={17} aria-hidden="true"/></Button>}</div>}
  {tableId&&settings&&<div className="bw-dt-settings"><div className="bw-dt-settings-head"><strong>{t('Colonnes')}</strong><Button variant="secondary" onClick={()=>setPrefs({hidden:[],order:[]})}>{t('Réinitialiser')}</Button></div>{visibleColumns(columns,{...prefs,hidden:[]}).map((col,i,all)=><div className="bw-dt-column-option" key={col.key}><label><input type="checkbox" checked={shown.some(c=>c.key===col.key)} disabled={col.hideable===false||(shown.length===1&&shown[0].key===col.key)} onChange={()=>toggleColumn(col.key)}/>{t(col.title)}</label><Button variant="secondary" disabled={i===0} aria-label={t(col.title)+' ↑'} onClick={()=>setPrefs(p=>moveColumn(columns,p,col.key,-1))}><ArrowUp size={14}/></Button><Button variant="secondary" disabled={i===all.length-1} aria-label={t(col.title)+' ↓'} onClick={()=>setPrefs(p=>moveColumn(columns,p,col.key,1))}><ArrowDown size={14}/></Button></div>)}</div>}
  {selection.length>0&&<div className="bw-dt-selection" role="status">{number.format(selection.length)} · {t('Sélectionné')} <Button variant="secondary" onClick={()=>choose([])}>{t('Annuler')}</Button></div>}
  {error&&<p role="alert" className="error">{t(error)}</p>}
  <div className="tablewrap bw-dt-scroll"><table><caption className="bw-sr-only">{t(caption)}</caption>
   <thead><tr>{selectable&&<th className="bw-dt-check"><input type="checkbox" aria-label={t('Sélectionner la page')} disabled={loading||!ids.length} checked={ids.length>0&&selection.length===ids.length} onChange={e=>choose(e.target.checked?ids:[])}/></th>}{shown.map(c=>{const active=sortable(c)&&sort?.key===c.sortKey;const Icon=active?(sort.direction==='desc'?ArrowDown:ArrowUp):ArrowUpDown;return <th key={c.key} scope="col" aria-sort={sortable(c)?active?(sort.direction==='desc'?'descending':'ascending'):'none':undefined}>{sortable(c)?<button type="button" className="bw-dt-sort" onClick={()=>onSort({key:c.sortKey,direction:active&&sort.direction==='asc'?'desc':'asc'})}>{t(c.title)}<Icon size={14} aria-hidden="true"/></button>:t(c.title)}</th>})}</tr></thead>
   <tbody>{loading?Array.from({length:Math.min(pageSize||5,5)},(_,i)=><tr key={'loading-'+i} aria-hidden="true">{selectable&&<td/>}{shown.map(c=><td key={c.key}><span className="bw-dt-skeleton"/></td>)}</tr>):rows.map(row=><tr key={rowKey(row)} data-selected={selection.includes(rowKey(row))}>{selectable&&<td className="bw-dt-check"><input type="checkbox" aria-label={t('Sélectionner')+' '+rowKey(row)} checked={selection.includes(rowKey(row))} onChange={e=>choose(e.target.checked?[...selection,rowKey(row)]:selection.filter(id=>id!==rowKey(row)))}/></td>}{shown.map(c=><td key={c.key}>{c.render?c.render(row):row[c.key]}</td>)}</tr>)}</tbody>
  </table>{!loading&&!error&&!rows.length&&<EmptyState title="Aucun résultat"/>}</div>
  {loading&&<span className="bw-sr-only" role="status">{t('Chargement des données…')}</span>}
  {(pageSize||cursorPager)&&<div className="bw-dt-footer"><span>{number.format(count)} · {t('Résultats')}</span>{onPageSizeChange&&<label>{t('Page')}<select aria-label={t('Résultats')+' / '+t('Page')} value={pageSize} onChange={e=>onPageSizeChange(Number(e.target.value))}>{[10,20,25,50,100].map(n=><option key={n} value={n}>{number.format(n)}</option>)}</select></label>}{onPageChange&&<Pagination page={page} totalPages={total==null&&hasNext!==undefined?undefined:pages} hasNext={hasNext} onChange={onPageChange} disabled={loading}/>} {cursorPager}</div>}
 </section>
}
export {Pagination} from './Pagination';
