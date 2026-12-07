import {Eye as TableActionEye,Pencil as TableActionPencil,Copy as TableActionCopy,ChartNoAxesCombined as TableActionChartNoAxesCombined} from 'lucide-react';
import React,{useEffect,useState} from 'react';
import {useParams} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {PageHeader,Button,StatusBadge} from '../shared/ui';
import {DataTable} from '../shared/components/DataTable';
import {ProductReference,EntityReference,TechnicalReference} from './References';
import {formatDate,formatMinor,isTechnical} from './business-display.js';
import './enterprise.css';
import {NewsletterSummary} from './newsletter-summary';
import {WorkflowBuilder} from './workflow-builder';
import {CartRecovery} from './cart-recovery';
import {CustomerSegments} from './customer-segments';
import {CampaignEditor} from './campaign-editor';
import {CampaignCalendar} from './campaign-calendar';
import {CampaignAnalytics} from './campaign-analytics';
import {MarketingIntelligence} from './marketing-intelligence';
import {Plus,Pencil,Copy,ChartNoAxesCombined,CalendarDays} from 'lucide-react';
import {modules,transitions,endpoint} from './enterprise-model.js';

export function EnterpriseAdmin({call}){
 const {service}=useParams();
 return modules[service]?<EnterprisePage key={service} service={service} call={call}/>:<p>Unknown module</p>;
}
function EnterprisePage({service,call}){
 const {t,locale}=useLocale();
 const [page,setPage]=useState(1),[revision,setRevision]=useState(0),[state,setState]=useState({loading:true,data:null,error:''});
 const [selected,setSelected]=useState(null),[next,setNext]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const [editor,setEditor]=useState(null),[analytics,setAnalytics]=useState(null),[calendar,setCalendar]=useState(false),[newsletter,setNewsletter]=useState(false),[segments,setSegments]=useState(false),[recovery,setRecovery]=useState(false),[workflow,setWorkflow]=useState(false),[intelligence,setIntelligence]=useState(false);
 const path=endpoint(service);
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true,data:null,error:''});
  call(path+'?page='+page,{signal:controller.signal}).then(data=>{if(!controller.signal.aborted)setState({loading:false,data,error:''})}).catch(e=>{if(!controller.signal.aborted)setState({loading:false,data:null,error:e.message})});
  return ()=>controller.abort();
 },[call,path,page,revision]);
 async function change(){
  if(!selected||!next||busy)return;
  setBusy(true);setError('');
  try{const row=await call(path+'/'+selected.id+'/status',{method:'PATCH',body:{version:selected.version,status:next}});setSelected(row);setNext('');setRevision(v=>v+1)}
  catch(e){setError(e.message)}
  finally{setBusy(false)}
 }
 const number=new Intl.NumberFormat(locale);
 const ref=(kind,id)=>kind==='product'?<ProductReference call={call} id={id}/>:<EntityReference call={call} kind={kind} id={id}/>;
 const value=(k,v,d)=>{if(v==null)return '—';if(k==='product_id'||k==='related_product_id')return ref('product',v);if(k==='customer_id')return ref('customer',v);if(k==='supplier_id')return ref('supplier',v);if(k==='order_id')return ref('order',v);if(isTechnical(v)||k.endsWith('_id'))return <TechnicalReference id={v}/>;if(k==='discount_basis_points')return new Intl.NumberFormat(locale,{style:'percent',maximumFractionDigits:2}).format(v/10000);if(k==='unit_minor')return formatMinor(v,d.currency,locale);if(k.endsWith('_at'))return formatDate(v,locale);if(typeof v==='number')return number.format(v);if(typeof v==='boolean')return t(v?'Yes':'No');if(typeof v==='object')return '—';return String(v)};
 const cell=(title,key)=>({key,title:t(title),render:r=>value(key,r.data?.[key],r.data||{})});
 const items=r=>{const lines=r.data?.items||[];return <span className="bw-entity-label"><strong>{number.format(lines.length)} {t('enterprise.lines')}</strong><small>{number.format(lines.reduce((sum,l)=>sum+(Number(l.quantity)||0),0))} {t('enterprise.units')}</small></span>};
 const specific={
 cart:[cell('enterprise.customer','customer_id'),{key:'items',title:t('enterprise.items'),render:items}],
 marketing:[cell('enterprise.name','name'),{key:'discount',title:t('enterprise.discount'),render:r=>r.data?.discount_kind==='fixed'?formatMinor(r.data.fixed_minor,r.data.currency,locale):value('discount_basis_points',r.data?.discount_basis_points,r.data||{})},cell('Starts at','starts_at'),cell('Ends at','ends_at')],
 procurement:[cell('enterprise.supplier','supplier_id'),{key:'items',title:t('enterprise.items'),render:items},cell('reporting.currency','currency')],
 loyalty:[cell('enterprise.name','name'),cell('enterprise.customer','customer_id'),cell('enterprise.points','points')],
 support:[cell('enterprise.subject','subject'),cell('enterprise.customer','customer_id'),cell('enterprise.priority','priority')],
 fraud:[cell('enterprise.reason','reason'),cell('enterprise.order','order_id'),cell('enterprise.score','score')],
 recommendation:[cell('enterprise.product','product_id'),cell('enterprise.relatedProduct','related_product_id'),cell('enterprise.score','score')]
 };
 const cols=[...specific[service],
  {key:'status',title:t('Statut'),render:r=><StatusBadge status={r.status}/>},
  {key:'created_at',title:t('enterprise.created'),render:r=>formatDate(r.created_at,locale)},
  {key:'updated_at',title:t('enterprise.updated'),render:r=>formatDate(r.updated_at,locale)},
  {key:'action',title:t('Actions'),render:r=><div className="row"><Button variant="secondary" disabled={busy} onClick={()=>{setSelected(r);setNext('');setError('')}} title={t("Details")} aria-label={t("Details")} className="bw-admin-action"><TableActionEye size={17} aria-hidden="true"/></Button>{service==='marketing'&&['draft','active','paused'].includes(r.status)&&<Button variant="secondary" onClick={()=>setEditor(r)} title={t("Modifier")} aria-label={t("Modifier")} className="bw-admin-action"><TableActionPencil size={17} aria-hidden="true"/></Button>}{service==='marketing'&&<Button variant="secondary" onClick={()=>setEditor({data:{...r.data,name:r.data.name+' — Copy',starts_at:null,ends_at:null}})} title={t("Duplicate")} aria-label={t("Duplicate")} className="bw-admin-action"><TableActionCopy size={17} aria-hidden="true"/></Button>}{service==='marketing'&&<Button variant="secondary" onClick={()=>setAnalytics(r)} title={t("Analytics")} aria-label={t("Analytics")} className="bw-admin-action"><TableActionChartNoAxesCombined size={17} aria-hidden="true"/></Button>}</div>}
 ];
 return <>
 <section className="card">
<PageHeader eyebrow="ENTERPRISE" title={t(modules[service].label)} description={t('Administrative records and status workflows')} actions={service==='marketing'?<><Button variant="secondary" onClick={()=>setIntelligence(true)}><ChartNoAxesCombined size={16}/>{t('Marketing intelligence')}</Button><Button variant="secondary" onClick={()=>setWorkflow(true)}>{t('Workflow builder')}</Button><Button variant="secondary" onClick={()=>setRecovery(true)}>{t('Cart recovery')}</Button><Button variant="secondary" onClick={()=>setSegments(true)}>{t('Customer segments')}</Button><Button variant="secondary" onClick={()=>setNewsletter(true)}>{t('Newsletter')}</Button><Button variant="secondary" onClick={()=>setCalendar(true)}><CalendarDays size={16}/>{t('Campaign calendar')}</Button><Button onClick={()=>setEditor({})}><Plus size={16}/>{t('Add Campaign')}</Button></>:undefined}/>
<DataTable tableId={'enterprise-v2-'+service} caption={modules[service].label} columns={cols} rows={state.data?.items||[]} rowKey={r=>r.id} loading={state.loading} error={state.error} onRefresh={()=>setRevision(v=>v+1)} page={page} total={state.data?.total||0} pageSize={50} onPageChange={setPage}/></section>
 {workflow&&<WorkflowBuilder call={call} onClose={()=>setWorkflow(false)}/>}
 {recovery&&<CartRecovery call={call} onClose={()=>setRecovery(false)}/>}
 {intelligence&&<MarketingIntelligence call={call} onClose={()=>setIntelligence(false)}/>}
 {segments&&<CustomerSegments call={call} onClose={()=>setSegments(false)}/>}
 {newsletter&&<NewsletterSummary call={call} onClose={()=>setNewsletter(false)}/>}
 {calendar&&<CampaignCalendar call={call} onClose={()=>setCalendar(false)} onSelect={row=>{setCalendar(false);setSelected(row);setNext('');setError('');if(['draft','active','paused'].includes(row.status))setEditor(row)}}/>}
 {analytics&&<CampaignAnalytics key={analytics.id} call={call} campaign={analytics} onClose={()=>setAnalytics(null)}/>}
 {editor&&<CampaignEditor call={call} record={editor} onClose={()=>setEditor(null)} onSaved={row=>{setEditor(null);setSelected(current=>current?.id===row.id?row:current);setRevision(v=>v+1)}}/>}
 {selected&&<section className="card"><div className="bw-enterprise-detail"><h2>{t('Details')}</h2><p><StatusBadge status={selected.status}/></p><dl className="bw-enterprise-fields">{Object.entries(selected.data||{}).filter(([k])=>k!=='items').map(([k,v])=><React.Fragment key={k}><dt>{t(({customer_id:'enterprise.customer',supplier_id:'enterprise.supplier',product_id:'enterprise.product',related_product_id:'enterprise.relatedProduct',order_id:'enterprise.order',discount_basis_points:'enterprise.discount'})[k]||'enterprise.'+k,{defaultValue:k.replaceAll('_',' ')})}</dt><dd>{value(k,v,selected.data)}</dd></React.Fragment>)}<dt>{t('enterprise.created')}</dt><dd>{formatDate(selected.created_at,locale)}</dd><dt>{t('enterprise.updated')}</dt><dd>{formatDate(selected.updated_at,locale)}</dd></dl>{Array.isArray(selected.data?.items)&&<div className="tablewrap"><table><thead><tr><th>{t('enterprise.product')}</th><th>{t('enterprise.units')}</th>{service==='procurement'&&<th>{t('enterprise.unitPrice')}</th>}</tr></thead><tbody>{selected.data.items.map((line,i)=><tr key={i}><td>{ref('product',line.product_id)}</td><td>{number.format(line.quantity)}</td>{service==='procurement'&&<td>{formatMinor(line.unit_minor,selected.data.currency,locale)}</td>}</tr>)}</tbody></table></div>}<TechnicalReference id={selected.id}/></div>
 <div className="row"><select aria-label={t('Statut')} value={next} disabled={busy} onChange={e=>setNext(e.target.value)}><option value="">{t('Statut')}</option>{(transitions[service][selected.status]||[]).map(s=><option key={s} value={s}>{t(s)}</option>)}</select><Button disabled={!next||busy} onClick={change}>{t('Enregistrer')}</Button><Button variant="secondary" disabled={busy} onClick={()=>setSelected(null)}>{t('Fermer')}</Button></div>{error&&<p role="alert" className="error">{error}</p>}</section>}
 </>;
}
