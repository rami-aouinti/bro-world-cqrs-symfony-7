import {OrderReference,CustomerReference,TechnicalReference} from './References';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import {downloadCsv} from '../shared/csv';
import {StatusChart} from '../shared/components/StatusChart';
import {Modal} from '../shared/components/Modal';
import React,{useEffect,useState} from 'react';
import {money} from '../shared/api';
import {MetricCard} from '../shared/components/MetricCard';
import {useResource} from '../shared/use-resource';
import {DataTable} from '../shared/components/DataTable';
import {Pagination} from '../shared/components/Pagination';
import {StatusBadge,Button,LoadingState} from '../shared/ui';
const statuses=['authorized','declined','captured','cancelled','partially_refunded','refunded'];
export function Payments({call}){
 const {t}=useLocale();
 const [status,setStatus]=useState(''),[page,setPage]=useState(0),[selected,setSelected]=useState(null);
 const {data,error,refresh}=useResource(call,'/api/payments/admin?'+new URLSearchParams({limit:21,offset:page*20,...(status?{status}:{})}));
 useEffect(()=>setSelected(null),[status,page,data]);
 const rows=(data?.items||[]).slice(0,20);
 return <><section className="admin-welcome"><p className="eyebrow"><T>{"FINANCE / PAYMENT OPERATIONS"}</T></p><h1><T>{"Paiements"}</T></h1><p><T>{"Suivi des autorisations, captures et remboursements simulés."}</T></p></section>
 <div className="grid">{[['Opérations sur cette page',rows.length],['Captures sur cette page',rows.filter(x=>['captured','partially_refunded','refunded'].includes(x.status)).length],['Refus sur cette page',rows.filter(x=>x.status==='declined').length]].map(([label,value])=><MetricCard key={label} label={t(label)} value={data?value:null}/>)}</div>
 <div className="row"><label><T>{"Statut"}</T><select value={status} onChange={e=>{setStatus(e.target.value);setPage(0)}}><option value=""><T>{"Tous"}</T></option>{statuses.map(s=><option key={s} value={s}>{t(s)}</option>)}</select></label><button className="secondary" onClick={refresh}><T>{"Actualiser"}</T></button><Button variant="secondary" disabled={!rows.length} onClick={()=>downloadCsv("payments-page-"+(page+1)+".csv",["order_id","cents","currency","status","captured_cents","refunded_cents","created_at"].map(key=>({title:key,value:r=>r[key]})),rows)}><T>{"Exporter cette page CSV"}</T></Button></div>
 {error&&<p role="alert" className="error">{t(error)}</p>}{!data&&!error&&<LoadingState/>}
 {data&&<><StatusChart rows={rows} title={t("Répartition des paiements")}/><DataTable caption="Transactions de paiement" rows={rows} rowKey={x=>x.order_id} columns={[{key:'order_id',title:t('Commande'),render:x=><OrderReference call={call} row={x}/>},{key:'customer',title:t('Client'),render:x=><CustomerReference call={call} row={x}/>},{key:'amount',title:t('Montant'),render:money},{key:'captured',title:t('Capturé'),render:x=>money({...x,cents:x.captured_cents||0})},{key:'refunded',title:t('Remboursé'),render:x=>money({...x,cents:x.refunded_cents||0})},{key:'status',title:t('Statut'),render:x=><StatusBadge status={x.status}/>},{key:'created_at',title:t('Date UTC')},{key:'details',title:t('Détail'),render:x=><Button variant="secondary" onClick={()=>setSelected(x)}><T>{"Consulter"}</T></Button>}]}/><Pagination page={page+1} onChange={p=>setPage(p-1)} hasNext={(data?.items?.length||0)>20&&page<5000}/></>}
 <Modal open={!!selected} onClose={()=>setSelected(null)} title={t("Détail du paiement")}>{selected&&<><p><OrderReference call={call} row={selected} kind='payment'/></p><TechnicalReference id={selected.order_id}/><p>{t('Version')}: {selected.version} · {t('Statut')}: {t(selected.status)}</p><p>{t('Montant')}: {money(selected)}</p><p>{t('Capturé')}: {money({...selected,cents:selected.captured_cents||0})} · {t('Remboursé')}: {money({...selected,cents:selected.refunded_cents||0})}</p><button className="secondary" onClick={()=>setSelected(null)}><T>{"Fermer"}</T></button></>}</Modal></>
}
