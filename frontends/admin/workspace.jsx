import {OrderReference} from './References';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useState,useRef} from 'react';
import {Button,Card,PageHeader,LoadingState} from '../shared/ui';
import {StatusChart} from '../shared/components/StatusChart';
import {useResource} from '../shared/use-resource';
import {money} from '../shared/api';
import {normalizeLayout,moveWidget,totalsByCurrency,widgets} from '../shared/workspace';
import {Link} from 'react-router-dom';
const key='bro-world-admin-layout-v1';
function read(){try{return normalizeLayout(JSON.parse(localStorage.getItem(key)))}catch{return widgets}}
const labels={orders:'Commandes récentes',payments:'Paiements récents',status:'Statuts des commandes',modules:'Accès rapide',finance:'Montants par devise'};
export function Workspace({call}){
 const {t}=useLocale();
 const [layout,setLayout]=useState(read),drag=useRef(null);
 const orders=useResource(call,'/api/orders/admin'),payments=useResource(call,'/api/payments/admin?limit=20&offset=0');
 const change=next=>{setLayout(next);try{localStorage.setItem(key,JSON.stringify(next))}catch{}};
 const state=(resource,render)=>resource.error?<p role="alert" className="error">{t(resource.error)}</p>:!resource.data?<LoadingState/>:render(resource.data.items||[]);
 const recent=(rows,kind)=>rows.slice(0,6).map(x=><div className="dashboard-activity" key={x.id||x.order_id}><span>{t(x.status)}</span><OrderReference call={call} row={x} kind={kind}/><strong>{money(x)}</strong></div>);
 const content={orders:()=>state(orders,rows=>recent(rows,'order')),payments:()=>state(payments,rows=>recent(rows,'payment')),status:()=>state(orders,rows=><StatusChart embedded rows={rows} title={t("Commandes")} description={t("Échantillon renvoyé par l’API")}/>),finance:()=>state(payments,rows=><>{totalsByCurrency(rows).map(x=><div key={x.currency} className="bw-finance-line"><strong>{x.currency}</strong><span>{t('Capturé')} {money({currency:x.currency,cents:x.captured})}</span><span>{t('Remboursé')} {money({currency:x.currency,cents:x.refunded})}</span></div>)}<p className="muted">{t('20 paiements maximum · pas de conversion ni de chiffre d’affaires global.')}</p></>),modules:()=> <div className="grid">{['products','orders','payments','calendar','configuration','blog'].map(x=><Link className="btn secondary" key={x} to={'/'+x}>{t(x)}</Link>)}</div>};
 return <><PageHeader title="Mon espace de travail" description="Réorganisez les widgets par glisser-déposer ou avec les boutons. Préférences locales." actions={<><Button variant="secondary" onClick={()=>change([...widgets])}><T>{"Réinitialiser"}</T></Button><Button onClick={()=>{orders.refresh();payments.refresh()}}><T>{"Actualiser"}</T></Button></>}/><div className="bw-workspace-grid">{layout.map((id,i)=><Card key={id} className="bw-workspace-widget" onDragOver={e=>e.preventDefault()} onDrop={e=>{e.preventDefault();if(drag.current)change(moveWidget(layout,drag.current,id));drag.current=null}}><div className="bw-widget-head"><span draggable onDragStart={e=>{drag.current=id;e.dataTransfer.setData('text/plain',id);e.dataTransfer.effectAllowed='move'}} onDragEnd={()=>{drag.current=null}} className="bw-grip" title={t("Déplacer")}>⠿</span><h2>{t(labels[id])}</h2><Button variant="secondary" size="sm" disabled={i===0} aria-label={t("Déplacer avant")} onClick={()=>change(moveWidget(layout,id,layout[i-1]))}>↑</Button><Button variant="secondary" size="sm" disabled={i===layout.length-1} aria-label={t("Déplacer après")} onClick={()=>change(moveWidget(layout,id,layout[i+1]))}>↓</Button></div>{content[id]()}</Card>)}</div></>
}
