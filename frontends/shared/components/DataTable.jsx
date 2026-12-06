import {BulkActionBar} from './AdminPrimitives.jsx';
import React,{useEffect,useState,useRef,useMemo} from 'react';
import {DndContext,PointerSensor,KeyboardSensor,useSensor,useSensors,closestCenter} from '@dnd-kit/core';
import {SortableContext,useSortable,sortableKeyboardCoordinates,verticalListSortingStrategy} from '@dnd-kit/sortable';
import {CSS} from '@dnd-kit/utilities';
import {useVirtualizer} from '@tanstack/react-virtual';
import {useReactTable,getCoreRowModel,flexRender} from '@tanstack/react-table';
import {ArrowDown,ArrowUp,ArrowUpDown,RefreshCw,Settings2,Download,GripVertical,FileSpreadsheet} from 'lucide-react';
import {useLocale} from '../locale';
import {EmptyState,Button} from '../ui';
import {Pagination} from './Pagination';
import './DataTable.css';
import {densities,normalizeDensity,normalizeViews,normalizeLayout,saveView} from './table-views.js';
import {visibleColumns,moveColumn,tableCsv,normalizeTablePreferences,clampColumnWidth,reorderColumn} from './data-table-model';

function SortableColumnOption({col,children,label}){
 const {attributes,listeners,setNodeRef,setActivatorNodeRef,transform,transition,isDragging}=useSortable({id:col.key});
 return <div ref={setNodeRef} className="bw-dt-column-option" style={{transform:CSS.Transform.toString(transform),transition,opacity:isDragging ? 0.65 : 1}}>
 <button type="button" ref={setActivatorNodeRef} className="bw-dt-grip bw-dt-sortable-handle" {...attributes} {...listeners} aria-label={label} title={label}><GripVertical size={16} aria-hidden="true"/></button>{children}</div>;
}

export function DataTable({columns,rows=[],rowKey,caption='Résultats',sort,onSort,loading=false,error='',onRefresh,toolbar,page,total,pageSize,onPageChange,onPageSizeChange,maxPage,hasNext,cursorPager,tableId,selectable=false,onSelectionChange,exportPage=false,virtualize=true,toolbarActions,bulkActions}){
 const {t,locale}=useLocale();
 const number=new Intl.NumberFormat(locale);
 const storageKey=tableId?'bw.table.v1.'+tableId:null;
 const [prefs,setPrefs]=useState(()=>{try{return normalizeTablePreferences(storageKey?JSON.parse(localStorage.getItem(storageKey)||'{}'):{},columns)}catch{return normalizeTablePreferences({},columns)}});
 const [pinning,setPinning]=useState(()=>{try{const p=JSON.parse(storageKey?localStorage.getItem(storageKey+'.pins')||'{}':'{}');const keys=new Set(columns.map(c=>c.key));return {left:[...new Set(Array.isArray(p.left)?p.left.filter(k=>keys.has(k)):[])].slice(0,2),right:[]}}catch{return {left:[],right:[]}}});
 const [density,setDensity]=useState(()=>{try{return normalizeDensity(storageKey&&localStorage.getItem(storageKey+'.density'))}catch{return 'standard'}});
 const [views,setViews]=useState(()=>{try{return normalizeViews(storageKey?JSON.parse(localStorage.getItem(storageKey+'.views')||'[]'):[],columns)}catch{return []}});
 const [viewName,setViewName]=useState('');
 useEffect(()=>{if(storageKey)try{localStorage.setItem(storageKey+'.density',density);localStorage.setItem(storageKey+'.views',JSON.stringify(views))}catch{}},[storageKey,density,views]);
 function applyView(name){const view=views.find(v=>v.name===name);if(!view)return;const layout=normalizeLayout(view.layout,columns);setPrefs(layout.prefs);setPinning(layout.pinning);setDensity(layout.density);setViewName(name);}
 const [selected,setSelected]=useState([]);
 const [settings,setSettings]=useState(false);
 const settingsRef=useRef(null),settingsAnchor=useRef(null);
 useEffect(()=>{
  if(!settings)return;
  function outside(e){if(!settingsRef.current?.contains(e.target)&&!settingsAnchor.current?.contains(e.target))setSettings(false)}
  function escape(e){if(e.key==='Escape'&&!e.defaultPrevented){setSettings(false);settingsAnchor.current?.querySelector('button')?.focus()}}
  document.addEventListener('pointerdown',outside);document.addEventListener('keydown',escape);
  return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',escape)};
 },[settings]);
 const [exportBusy,setExportBusy]=useState(false),[exportError,setExportError]=useState('');
 const sensors=useSensors(useSensor(PointerSensor,{activationConstraint:{distance:6}}),useSensor(KeyboardSensor,{coordinateGetter:sortableKeyboardCoordinates}));
 const drag=useRef(null),resize=useRef(null),selectAll=useRef(null);
 const definitions=useMemo(()=>columns.map(c=>({id:c.key,accessorFn:row=>row[c.key],header:c.title,cell:ctx=>c.render?c.render(ctx.row.original):ctx.getValue(),meta:{source:c},enableHiding:c.hideable!==false,enableSorting:!!c.sortKey,size:160,minSize:90,maxSize:720})),[columns]);
 const visibility=Object.fromEntries(columns.map(c=>[c.key,c.hideable===false||!prefs.hidden.includes(c.key)]));
 const table=useReactTable({data:rows,columns:definitions,getRowId:row=>String(rowKey(row)),getCoreRowModel:getCoreRowModel(),manualPagination:true,manualSorting:true,manualFiltering:true,enableMultiSort:false,autoResetPageIndex:false,state:{columnPinning:pinning,columnOrder:prefs.order,columnVisibility:visibility,columnSizing:prefs.widths||{},rowSelection:Object.fromEntries(selected.map(id=>[String(id),true]))}});
 const shown=[...table.getLeftVisibleLeafColumns(),...table.getCenterVisibleLeafColumns(),...table.getRightVisibleLeafColumns()].map(c=>c.columnDef.meta.source);
 const scrollRef=useRef(null);
 const [availableWidth,setAvailableWidth]=useState(0);
 useEffect(()=>{
  const el=scrollRef.current;if(!el)return;
  const measure=()=>setAvailableWidth(el.clientWidth);
  measure();const observer=new ResizeObserver(measure);observer.observe(el);
  return()=>observer.disconnect();
 },[]);
 const baseWidth=shown.reduce((sum,c)=>sum+(prefs.widths?.[c.key]||160),selectable?44:0);
 const extra=Math.max(0,availableWidth-baseWidth);
 const columnWidth=key=>(prefs.widths?.[key]||160)+(shown.length?extra/shown.length:0);
 const pinned=shown.filter(c=>pinning.left.includes(c.key));
 function pinStyle(key,header=false){
  const index=pinned.findIndex(c=>c.key===key);
  if(index<0)return undefined;
  return {position:'sticky',insetInlineStart:(selectable?44:0)+pinned.slice(0,index).reduce((sum,c)=>sum+columnWidth(c.key),0),zIndex:header?4:2,background:'var(--surface2)'};
 }
 useEffect(()=>{if(storageKey)try{localStorage.setItem(storageKey+'.pins',JSON.stringify(pinning))}catch{}},[storageKey,pinning]);
 const modelRows=table.getRowModel().rows;
 const virtualEnabled=virtualize&&!loading&&modelRows.length>60;
 const virtualizer=useVirtualizer({count:modelRows.length,getScrollElement:()=>scrollRef.current,estimateSize:()=>density==='compact'?44:density==='comfortable'?80:64,overscan:8,enabled:virtualEnabled,getItemKey:index=>modelRows[index]?.id??index});
 const virtualItems=virtualEnabled?virtualizer.getVirtualItems():[];
 const renderedRows=virtualEnabled&&virtualItems.length?virtualItems.map(v=>({row:modelRows[v.index],index:v.index})):modelRows.map((row,index)=>({row,index}));
 const topSpace=virtualEnabled&&virtualItems.length?virtualItems[0].start:0;
 const bottomSpace=virtualEnabled&&virtualItems.length?Math.max(0,virtualizer.getTotalSize()-virtualItems.at(-1).end):0;
 useEffect(()=>{if(scrollRef.current)scrollRef.current.scrollTop=0},[page,sort?.key,sort?.direction]);
 useEffect(()=>{if(virtualEnabled)virtualizer.measure()},[virtualEnabled,prefs.widths,prefs.hidden,density]);
 const ids=modelRows.map(r=>rowKey(r.original));
 const selectedHere=ids.filter(id=>selected.includes(id));
 const selection=selectable?selectedHere:[];
 const selectionKey=JSON.stringify(ids);
 useEffect(()=>{if(storageKey)try{localStorage.setItem(storageKey,JSON.stringify(prefs))}catch{}},[storageKey,prefs]);
 useEffect(()=>{setSelected([]);onSelectionChange?.([])},[page,sort?.key,sort?.direction,loading,selectionKey,tableId]);
 useEffect(()=>{if(selectAll.current)selectAll.current.indeterminate=selection.length>0&&selection.length<ids.length},[selection.length,ids.length]);
 function setWidth(key,width){setPrefs(p=>({...p,widths:{...p.widths,[key]:clampColumnWidth(width)}}))}
 function startResize(e,key){
  if(e.button!==0)return;
  e.preventDefault();e.stopPropagation();
  const rtl=getComputedStyle(e.currentTarget).direction==='rtl';
  resize.current={key,x:e.clientX,width:prefs.widths?.[key]||160,sign:rtl?-1:1};
  e.currentTarget.setPointerCapture(e.pointerId);
 }
 function moveResize(e){const r=resize.current;if(r)setWidth(r.key,r.width+(e.clientX-r.x)*r.sign)}
 function endResize(){resize.current=null}
 function startDrag(e,key){drag.current=key;e.dataTransfer.setData('text/plain',key);e.dataTransfer.effectAllowed='move'}
 function dropColumn(e,key){e.preventDefault();const from=drag.current;drag.current=null;if(from)setPrefs(p=>reorderColumn(columns,p,from,key))}
 function choose(next){setSelected(next);onSelectionChange?.(next)}
 function toggleColumn(key){setPrefs(p=>({...p,hidden:p.hidden.includes(key)?p.hidden.filter(v=>v!==key):[...p.hidden,key]}))}
 function download(){
  const data=selection.length?rows.filter(row=>selection.includes(rowKey(row))):rows;
  const blob=new Blob(['\uFEFF',tableCsv(shown,data,t)],{type:'text/csv;charset=utf-8'});
  const url=URL.createObjectURL(blob),a=document.createElement('a');
  a.href=url;a.download=(tableId||'table')+'-page-'+(page||1)+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
 }
 async function downloadExcel(){
  if(exportBusy)return;
  setExportBusy(true);setExportError('');
  try{
   const {tableXlsx}=await import('./table-xlsx.js');
   const data=selection.length?rows.filter(row=>selection.includes(rowKey(row))):rows;
   const buffer=await tableXlsx(shown,data,t);
   const url=URL.createObjectURL(new Blob([buffer],{type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'}));
   const a=document.createElement('a');a.href=url;a.download=(tableId||'table')+'-page-'+(page||1)+'.xlsx';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
  }catch(e){setExportError(e.message||'Export failed')}finally{setExportBusy(false)}
 }
 const count=total??rows.length;
 const pages=pageSize?Math.max(1,Math.min(maxPage??Infinity,Math.ceil(count/pageSize))):1;
 const sortable=c=>Boolean(onSort&&c.sortKey);
 return <section className="bw-data-table" data-density={density} aria-busy={loading}>
  {(toolbar||toolbarActions||onRefresh||tableId||exportPage)&&<div className="bw-dt-toolbar">{toolbar&&<div className="bw-dt-filters">{toolbar}</div>}<div className="bw-dt-actions"><div className="bw-dt-context-actions">{toolbarActions}</div><div className="bw-dt-tools">{tableId&&<div className="bw-dt-settings-anchor" ref={settingsAnchor}><Button variant="secondary" onClick={()=>setSettings(v=>!v)} aria-expanded={settings} aria-label={t('Colonnes')} title={t('Colonnes')}><Settings2 size={17} aria-hidden="true"/></Button>{settings&&<div ref={settingsRef} className="bw-dt-settings" role="region" aria-label={t("Colonnes")}><div className="bw-dt-settings-head"><strong>{t('Colonnes')}</strong><Button variant="secondary" onClick={()=>{setPrefs(normalizeTablePreferences({},columns));setPinning({left:[],right:[]});setDensity('standard')}}>{t('Réinitialiser')}</Button></div><div className="bw-dt-view-controls"><label>{t('Density')}<select value={density} onChange={e=>setDensity(normalizeDensity(e.target.value))}>{densities.map(v=><option key={v} value={v}>{t(v==='compact'?'Compact':v==='comfortable'?'Comfortable':'Standard')}</option>)}</select></label><label>{t('Saved layouts')}<select value="" onChange={e=>applyView(e.target.value)}><option value="">{t('Choisir')}</option>{views.map(v=><option key={v.name} value={v.name}>{v.name}</option>)}</select></label><label>{t('Nom')}<input maxLength={60} value={viewName} onChange={e=>setViewName(e.target.value)}/></label><div className="bw-dt-view-actions"><Button variant="secondary" disabled={!viewName.trim()} onClick={()=>setViews(v=>saveView(v,viewName,{prefs,pinning,density},columns))}>{t('Enregistrer')}</Button><Button variant="ghost" disabled={!views.some(v=>v.name===viewName.trim())} onClick={()=>{setViews(v=>v.filter(x=>x.name!==viewName.trim()));setViewName('')}}>{t('Supprimer')}</Button></div></div><DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={({active,over})=>{if(over&&active.id!==over.id)setPrefs(p=>reorderColumn(columns,p,active.id,over.id))}}><SortableContext items={visibleColumns(columns,{...prefs,hidden:[]}).map(c=>c.key)} strategy={verticalListSortingStrategy}>{visibleColumns(columns,{...prefs,hidden:[]}).map((col,i,all)=><SortableColumnOption key={col.key} col={col} label={t("Déplacer")+" · "+t(col.title)}><label><input type="checkbox" checked={shown.some(c=>c.key===col.key)} disabled={col.hideable===false||(shown.length===1&&shown[0].key===col.key)} onChange={()=>toggleColumn(col.key)}/>{t(col.title)}</label><Button variant="secondary" disabled={!pinning.left.includes(col.key)&&pinning.left.length>=2} aria-pressed={pinning.left.includes(col.key)} aria-label={t('Épingler')+' · '+t(col.title)} onClick={()=>setPinning(p=>({left:p.left.includes(col.key)?p.left.filter(k=>k!==col.key):[...p.left,col.key],right:[]}))}>{pinning.left.includes(col.key)?'📌':'＋'}</Button><Button variant="secondary" disabled={i===0} aria-label={t(col.title)+' ↑'} onClick={()=>setPrefs(p=>moveColumn(columns,p,col.key,-1))}><ArrowUp size={14}/></Button><Button variant="secondary" disabled={i===all.length-1} aria-label={t(col.title)+' ↓'} onClick={()=>setPrefs(p=>moveColumn(columns,p,col.key,1))}><ArrowDown size={14}/></Button></SortableColumnOption>)}</SortableContext></DndContext></div>}</div>}{exportPage&&<Button variant="secondary" disabled={loading||!rows.length||!shown.some(c=>c.exportValue)} onClick={download} title={t('Exporter la page CSV')} aria-label={t('Exporter la page CSV')}><Download size={17} aria-hidden="true"/></Button>}{exportPage&&<Button variant="secondary" disabled={exportBusy||loading||!rows.length||!shown.some(c=>c.exportValue)} onClick={downloadExcel} title="XLSX" aria-label="XLSX"><FileSpreadsheet size={17} aria-hidden="true"/></Button>}{onRefresh&&<Button variant="secondary" onClick={onRefresh} disabled={loading} aria-label={t('Actualiser')} title={t('Actualiser')}><RefreshCw size={17} aria-hidden="true"/></Button>}</div></div></div>}

  <BulkActionBar count={selection.length} onClear={()=>choose([])}>{selection.length>0&&(typeof bulkActions==='function'?bulkActions(selection):bulkActions)}</BulkActionBar>
  {exportError&&<p role="alert" className="error">{t(exportError)}</p>}{error&&<p role="alert" className="error">{t(error)}</p>}
  <div ref={scrollRef} className="tablewrap bw-dt-scroll" style={virtualEnabled?{maxHeight:640}:undefined}><table style={tableId?{tableLayout:"fixed",width:Math.max(baseWidth,availableWidth),minWidth:"100%"}:undefined}><caption className="bw-sr-only">{t(caption)}</caption><colgroup>{selectable&&<col style={{width:44}}/>}{shown.map(c=><col key={c.key} style={tableId?{width:columnWidth(c.key)}:undefined}/>)}</colgroup>
   <thead><tr>{selectable&&<th className="bw-dt-check" style={{position:"sticky",insetInlineStart:0,zIndex:5}}><input ref={selectAll} type="checkbox" aria-label={t('Sélectionner la page')} disabled={loading||!ids.length} checked={ids.length>0&&selection.length===ids.length} onChange={e=>choose(e.target.checked?ids:[])}/></th>}{shown.map(c=>{const active=sortable(c)&&sort?.key===c.sortKey;const Icon=active?(sort.direction==='desc'?ArrowDown:ArrowUp):ArrowUpDown;return <th key={c.key} scope="col" style={pinStyle(c.key,true)} onDragOver={tableId?e=>{if(drag.current)e.preventDefault()}:undefined} onDrop={tableId?e=>dropColumn(e,c.key):undefined} aria-sort={sortable(c)?active?(sort.direction==='desc'?'descending':'ascending'):'none':undefined}><div className="bw-dt-heading">{tableId&&<span className="bw-dt-grip" draggable onDragStart={e=>startDrag(e,c.key)} onDragEnd={()=>{drag.current=null}} title={t("Déplacer")}><GripVertical size={14} aria-hidden="true"/></span>}{sortable(c)?<button type="button" className="bw-dt-sort" onClick={()=>onSort({key:c.sortKey,direction:active&&sort.direction==='asc'?'desc':'asc'})}>{t(c.title)}<Icon size={14} aria-hidden="true"/></button>:t(c.title)}</div>{tableId&&<span className="bw-dt-resize" role="separator" aria-orientation="vertical" aria-label={t('Colonnes')+' · '+t(c.title)} aria-valuemin={90} aria-valuemax={720} aria-valuenow={prefs.widths?.[c.key]||160} tabIndex={0} onPointerDown={e=>startResize(e,c.key)} onPointerMove={moveResize} onPointerUp={endResize} onLostPointerCapture={endResize} onDoubleClick={()=>setWidth(c.key,160)} onKeyDown={e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();const sign=getComputedStyle(e.currentTarget).direction==='rtl'?-1:1;setWidth(c.key,(prefs.widths?.[c.key]||160)+(e.key==='ArrowRight'?10:-10)*sign)}}}/>}</th>})}</tr></thead>
   <tbody>{loading?Array.from({length:Math.min(pageSize||5,5)},(_,i)=><tr key={'loading-'+i} aria-hidden="true">{selectable&&<td/>}{shown.map(c=><td key={c.key}><span className="bw-dt-skeleton"/></td>)}</tr>): <>{topSpace>0&&<tr aria-hidden="true"><td colSpan={shown.length+(selectable?1:0)} style={{height:topSpace,padding:0,border:0}}/></tr>}{renderedRows.map(({row:modelRow,index})=>{const row=modelRow.original;return <tr ref={virtualEnabled?virtualizer.measureElement:undefined} data-index={index} key={modelRow.id} data-selected={selection.includes(rowKey(row))}>{selectable&&<td className="bw-dt-check" style={{position:"sticky",insetInlineStart:0,zIndex:3,background:"var(--surface2)"}}><input type="checkbox" aria-label={t('Sélectionner')+' '+rowKey(row)} checked={selection.includes(rowKey(row))} onChange={e=>choose(e.target.checked?[...selection,rowKey(row)]:selection.filter(id=>id!==rowKey(row)))}/></td>}{[...modelRow.getLeftVisibleCells(),...modelRow.getCenterVisibleCells(),...modelRow.getRightVisibleCells()].map(cell=><td key={cell.id} data-action-cell={cell.column.id==='actions'?true:undefined} style={pinStyle(cell.column.id)}>{flexRender(cell.column.columnDef.cell,cell.getContext())}</td>)}</tr>})}{bottomSpace>0&&<tr aria-hidden="true"><td colSpan={shown.length+(selectable?1:0)} style={{height:bottomSpace,padding:0,border:0}}/></tr>}</>}</tbody>
  </table>{!loading&&!error&&!rows.length&&<EmptyState title="Aucun résultat"/>}</div>
  {loading&&<span className="bw-sr-only" role="status">{t('Chargement des données…')}</span>}
  {(pageSize||cursorPager)&&<div className="bw-dt-footer"><span>{number.format(count)} · {t('Résultats')}</span>{onPageSizeChange&&<label>{t('Page')}<select aria-label={t('Résultats')+' / '+t('Page')} value={pageSize} onChange={e=>onPageSizeChange(Number(e.target.value))}>{[10,20,25,50,100].map(n=><option key={n} value={n}>{number.format(n)}</option>)}</select></label>}{onPageChange&&<Pagination page={page} totalPages={total==null&&hasNext!==undefined?undefined:pages} hasNext={hasNext} onChange={onPageChange} disabled={loading}/>} {cursorPager}</div>}
 </section>
}
export {Pagination} from './Pagination';
