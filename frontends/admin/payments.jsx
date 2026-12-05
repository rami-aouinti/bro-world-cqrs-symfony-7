import {Download as TableActionDownload} from 'lucide-react';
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
import {StatusBadge,Button,LoadingState,PageHeader} from '../shared/ui';
import {RefreshCw,Download,CreditCard} from 'lucide-react';
import {paymentBalances} from './commerce-workspace-model';
const statuses=['authorized','declined','captured','cancelled','partially_refunded','refunded'];
export function Payments({call}){
 const {t,locale}=useLocale();
 const [status,setStatus]=useState(''),[page,setPage]=useState(0),[selected,setSelected]=useState(null);
 const {data,error,refresh}=useResource(call,'/api/payments/admin?'+new URLSearchParams({limit:21,offset:page*20,...(status?{status}:{})}));
 useEffect(()=>setSelected(null),[status,page,data]);
 const rows=(data?.items||[]).slice(0,20);
 const detail=useResource(call,selected?'/api/payments/admin/'+encodeURIComponent(selected.order_id):null);
 const date=value=>{const parsed=new Date(value);return value&&!Number.isNaN(parsed.getTime())?new Intl.DateTimeFormat(locale,{dateStyle:'medium',timeStyle:'short'}).format(parsed):'—'};
 const balances=paymentBalances(detail.data||selected||{});
 return <>
 <div className="grid">{[['Opérations sur cette page',rows.length],['Captures sur cette page',rows.filter(x=>['captured','partially_refunded','refunded'].includes(x.status)).length],['Refus sur cette page',rows.filter(x=>x.status==='declined').length]].map(([label,value])=><MetricCard key={label} label={t(label)} value={data?value:null}/>)}</div>
 <section className="card bw-payment-table-card"><PageHeader eyebrow="FINANCE / PAYMENT OPERATIONS" title="Paiements" description="Suivi des autorisations, captures et remboursements simulés." actions={<Button variant="secondary" onClick={refresh} disabled={!data&&!error}><RefreshCw size={16} aria-hidden="true"/>{t("Actualiser")}</Button>}/><div className="commerce-toolbar bw-payment-admin-toolbar"><label><T>{"Statut"}</T><select value={status} onChange={e=>{setStatus(e.target.value);setPage(0)}}><option value=""><T>{"Tous"}</T></option>{statuses.map(s=><option key={s} value={s}>{t(s)}</option>)}</select></label><Button variant="secondary" disabled={!rows.length} onClick={()=>downloadCsv("payments-page-"+(page+1)+".csv",["order_id","cents","currency","status","captured_cents","refunded_cents","created_at"].map(key=>({title:key,value:r=>r[key]})),rows)} title={t("Exporter cette page CSV")} aria-label={t("Exporter cette page CSV")} className="bw-admin-action"><TableActionDownload size={17} aria-hidden="true"/></Button></div>
 {error&&<p role="alert" className="error">{t(error)}</p>}{!data&&!error&&<LoadingState/>}
 {data&&<><StatusChart rows={rows} title={t("Répartition des paiements")}/><DataTable tableId="admin-payments" selectable exportPage caption="Transactions de paiement" rows={rows} rowKey={x=>x.order_id} columns={[{key:'order_id',exportValue:x=>x.order_id,title:t('Commande'),render:x=><OrderReference call={call} row={x}/>},{key:'customer',title:t('Client'),render:x=><CustomerReference call={call} row={x}/>},{key:'amount',exportValue:x=>Number(x.cents)/100+' '+x.currency,title:t('Montant'),render:money},{key:'captured',exportValue:x=>Number(x.captured_cents||0)/100+' '+x.currency,title:t('Capturé'),render:x=>money({...x,cents:x.captured_cents||0})},{key:'refunded',exportValue:x=>Number(x.refunded_cents||0)/100+' '+x.currency,title:t('Remboursé'),render:x=>money({...x,cents:x.refunded_cents||0})},{key:'status',exportValue:x=>x.status,title:t('Statut'),render:x=><StatusBadge status={x.status}/>},{key:'created_at',exportValue:x=>x.created_at,title:t('Date'),render:x=>date(x.created_at)},{key:'details',hideable:false,title:t('Détail'),render:x=><Button variant="secondary" onClick={()=>setSelected(x)}><T>{"Consulter"}</T></Button>}]}/><Pagination page={page+1} onChange={p=>setPage(p-1)} hasNext={(data?.items?.length||0)>20&&page<5000}/></>}
 </section>
 <Modal open={!!selected} onClose={()=>setSelected(null)} title={t("Détail du paiement")}>{selected&&<><div className="bw-payment-detail-head"><CreditCard size={24} aria-hidden="true"/><div><strong><OrderReference call={call} row={selected} kind="payment"/></strong><small>{date(selected.created_at)}</small></div><StatusBadge status={detail.data?.status||selected.status}/></div><div className="bw-payment-balance-grid">{[['Montant',selected.cents],['Capturé',balances.captured],['Remboursé',balances.refunded],['admin.payments.remaining',balances.remaining]].map(([label,cents])=><div key={label}><small>{t(label)}</small><strong>{money({...selected,cents})}</strong></div>)}</div><h3>{t('Journal du paiement')}</h3>{detail.error?<p className="error" role="alert">{t(detail.error)}</p>:!detail.data?<LoadingState/>:detail.data.history?.length?<ol className="commerce-history bw-payment-timeline">{detail.data.history.map(event=><li key={event.version}><StatusBadge status={event.status}/><small>{date(event.occurred_at)} · {t('version')} {event.version}</small>{event.cents>0&&<strong>{money({...selected,cents:event.cents})}</strong>}</li>)}</ol>:<p className="muted">{t('Aucun événement de paiement enregistré.')}</p>}<TechnicalReference id={selected.order_id}/><div className="bw-catalog-form-actions"><Button variant="secondary" onClick={()=>setSelected(null)}>{t('Fermer')}</Button></div></>}</Modal></>
}
