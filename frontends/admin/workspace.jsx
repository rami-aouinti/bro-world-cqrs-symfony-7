import {createExtensionRegistry} from '../shared/platform/extensions.js';
import {ArrowUp,ArrowDown,GripVertical,ChevronRight,UserRound} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useState,useRef,useEffect} from 'react';
import {Button,Card,PageHeader,LoadingState,StatusBadge} from '../shared/ui';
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
 const recent=(rows,kind)=>rows.length?<div className="bw-recent-list">{rows.slice(0,6).map(x=><RecentActivity key={x.id||x.order_id} call={call} row={x}/>)}</div>:<p className="muted">{t('Aucun résultat')}</p>;
 const content={orders:()=>state(orders,rows=>recent(rows,'order')),payments:()=>state(payments,rows=>recent(rows,'payment')),status:()=>state(orders,rows=><StatusChart embedded rows={rows} title={t("Commandes")} description={t("Échantillon renvoyé par l’API")}/>),finance:()=>state(payments,rows=><>{totalsByCurrency(rows).map(x=><div key={x.currency} className="bw-finance-line"><strong>{x.currency}</strong><span>{t('Capturé')} {money({currency:x.currency,cents:x.captured})}</span><span>{t('Remboursé')} {money({currency:x.currency,cents:x.refunded})}</span></div>)}<p className="muted">{t('20 paiements maximum · pas de conversion ni de chiffre d’affaires global.')}</p></>),modules:()=> <div className="grid">{['products','orders','payments','calendar','configuration','blog'].map(x=><Link className="btn secondary" key={x} to={'/'+x}>{t(x)}</Link>)}</div>};
 const registry=createExtensionRegistry();
 widgets.forEach((id,order)=>registry.register('workspace',{id,order,label:labels[id],render:content[id]}));
 const registered=new Map(registry.list('workspace').map(widget=>[widget.id,widget]));
 return <><PageHeader title="Mon espace de travail" description="Réorganisez les widgets par glisser-déposer ou avec les boutons. Préférences locales." actions={<><Button variant="secondary" onClick={()=>change([...widgets])}><T>{"Réinitialiser"}</T></Button><Button onClick={()=>{orders.refresh();payments.refresh()}}><T>{"Actualiser"}</T></Button></>}/><div className="bw-workspace-grid">{layout.map((id,i)=><Card key={id} className="bw-workspace-widget" onDragOver={e=>e.preventDefault()} onDrop={e=>{e.preventDefault();if(drag.current)change(moveWidget(layout,drag.current,id));drag.current=null}}><div className="bw-widget-head"><span draggable onDragStart={e=>{drag.current=id;e.dataTransfer.setData('text/plain',id);e.dataTransfer.effectAllowed='move'}} onDragEnd={()=>{drag.current=null}} className="bw-grip" title={t("Déplacer")}><GripVertical size={18} aria-hidden="true"/></span><h2>{t(registered.get(id).label)}</h2><Button variant="secondary" size="sm" disabled={i===0} aria-label={t("Déplacer avant")} onClick={()=>change(moveWidget(layout,id,layout[i-1]))}><ArrowUp size={16} aria-hidden="true"/></Button><Button variant="secondary" size="sm" disabled={i===layout.length-1} aria-label={t("Déplacer après")} onClick={()=>change(moveWidget(layout,id,layout[i+1]))}><ArrowDown size={16} aria-hidden="true"/></Button></div>{registered.get(id).render()}</Card>)}</div></>
}

function RecentActivity({call,row}){
 const {t}=useLocale(),orderId=row.order_id||row.id;
 const [identity,setIdentity]=useState(null);
 useEffect(()=>{
  let active=true;
  if(!orderId)return;
  call('/api/orders/admin/references?'+new URLSearchParams({ids:orderId})).then(async response=>{
   const order=response.items?.find(x=>x.id===orderId);
   if(!order)return;
   if(active)setIdentity({orderId,name:order.customer_name});
   if(!order.owner_hash)return;
   const result=await call('/api/users/admin/profiles/by-owner?'+new URLSearchParams({owner:order.owner_hash}));
   if(active)setIdentity({orderId,name:result.display_name||order.customer_name,id:result.id});
  }).catch(()=>{});
  return()=>{active=false};
 },[call,orderId]);
 const customer=identity?.orderId===orderId?identity:null;
 const name=customer?.name||row.customer_name||t('Non renseigné');
 const initials=name.trim().split(/\s+/).slice(0,2).map(x=>x[0]?.toUpperCase()).join('');
 const date=new Date(row.created_at);
 const body=<><span className="bw-recent-avatar" aria-hidden="true">{customer?.name||row.customer_name?initials:<UserRound size={16}/>}</span><span className="bw-recent-name">{name}</span>{customer?.id&&<ChevronRight size={14} aria-hidden="true"/>}</>;
 return <div className="bw-recent-row"><div className="bw-recent-amount"><strong>{money(row)}</strong>{row.created_at&&!Number.isNaN(date.getTime())&&<small>{date.toLocaleDateString()}</small>}</div>{customer?.id?<Link className="bw-recent-customer" to={'/users/'+encodeURIComponent(customer.id)}>{body}</Link>:<span className="bw-recent-customer">{body}</span>}<StatusBadge status={row.status}/></div>;
}
