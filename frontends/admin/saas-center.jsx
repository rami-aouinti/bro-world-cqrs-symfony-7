import React,{useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {Building2,Wallet,TrendingUp,Users,Plug,RefreshCw,ChevronLeft,ChevronRight,ShieldCheck,CreditCard} from 'lucide-react';
import {PageHeader,Button} from '../shared/ui';
import {MetricCard} from '../shared/components/AdminPrimitives.jsx';
import {TableSkeleton,Feedback} from '../shared/components/Feedback.jsx';
import {formatSaasMoney,saasTotal,saasPageBounds} from './saas-metrics.js';
import './saas-center.css';

const endpoint='/api/integration/admin/saas';
const pageSize=25;
const statusLabel=value=>String(value??'Unknown').replaceAll('_',' ');
function Status({value}){return <span className="saas-status" data-status={value}>{statusLabel(value)}</span>}
function StatusBreakdown({title,rows=[]}){
 const total=saasTotal(rows);
 return <section className="card saas-panel"><h2>{title}</h2>{total===0?<p className="muted">No records yet.</p>:rows.map(row=><div className="saas-breakdown" key={row.status}><div><Status value={row.status}/><strong>{Number(row.total)}</strong></div><div className="saas-meter" aria-hidden="true"><span style={{width:(Number(row.total)/total*100)+'%'}}/></div></div>)}</section>
}
function Overview({data}){
 const active=data.plans.reduce((sum,p)=>sum+Number(p.active_count),0);
 return <><div className="saas-notice"><ShieldCheck size={18}/><span>Estimated recurring revenue from eligible local subscriptions. Sandbox subscriptions are excluded. Collected revenue and churn are not yet measured.</span></div>
 <div className="dashboard-kpis">
 <MetricCard label="Estimated MRR" value={formatSaasMoney(data.estimated_mrr_cents)} icon={<Wallet size={20}/>}/>
 <MetricCard label="Estimated ARR" value={formatSaasMoney(data.estimated_arr_cents)} icon={<TrendingUp size={20}/>}/>
 <MetricCard label="Active paid-plan records" value={active} icon={<Users size={20}/>}/>
 <MetricCard label="Organizations" value={saasTotal(data.organizations)} icon={<Building2 size={20}/>}/>
 <MetricCard label="Tenant connections" value={data.owned_connections} icon={<Plug size={20}/>}/>
 <MetricCard label="Collected revenue" value={formatSaasMoney(data.collected_revenue_cents)} icon={<CreditCard size={20}/>}/>
 </div>
 <section className="card saas-panel"><h2>Commercial plans</h2><p className="muted">Configured list prices, not realized revenue.</p><div className="saas-plan-grid">{data.plans.map(plan=><article className="saas-plan" key={plan.plan}><h3>{plan.plan}</h3><strong>{formatSaasMoney(plan.monthly_price_cents)} <small>/ month</small></strong><dl><div><dt>Active records</dt><dd>{plan.active_count}</dd></div><div><dt>Connections</dt><dd>{plan.connector_limit}</dd></div><div><dt>Products</dt><dd>{plan.product_limit}</dd></div><div><dt>Estimated MRR</dt><dd>{formatSaasMoney(plan.active_count*plan.monthly_price_cents)}</dd></div></dl></article>)}</div></section>
 <div className="saas-breakdown-grid"><StatusBreakdown title="Organizations" rows={data.organizations}/><StatusBreakdown title="Subscriptions" rows={data.subscriptions}/><StatusBreakdown title="Sandbox only" rows={data.sandbox_subscriptions}/></div></>
}
function Organizations({call,enabled}){
 const [page,setPage]=useState(0);
 const query=useQuery({queryKey:['saas-admin','organizations',page],queryFn:({signal})=>call(endpoint+'/organizations?limit='+pageSize+'&offset='+page*pageSize,{signal}),enabled,retry:1});
 const data=query.data;
 const bounds=saasPageBounds(data?.total??0,page,pageSize);
 return <section className="card saas-panel"><header className="saas-section-header"><div><h2>Organizations</h2><p className="muted">Read-only directory of SaaS organizations and memberships.</p></div><Button variant="secondary" disabled={query.isFetching} onClick={()=>query.refetch()} aria-label="Refresh organizations"><RefreshCw size={16}/></Button></header>
 {query.isPending?<TableSkeleton rows={5} columns={6}/>:query.isError?<Feedback title="Organizations unavailable" description="Verify the integration service and migrations." onRetry={()=>query.refetch()}/>:data?.items?.length?<div className="saas-table-wrap"><table><thead><tr><th>Company</th><th>Status</th><th>Plan</th><th>Subscription</th><th>Members</th><th>Connections</th></tr></thead><tbody>{data.items.map(row=><tr key={row.id}><td><strong>{row.name}</strong><small>{row.slug}</small></td><td><Status value={row.status}/></td><td>{row.plan||'—'}</td><td><Status value={row.subscription_status}/></td><td>{row.members}</td><td>{row.connections}</td></tr>)}</tbody></table></div>:<Feedback kind="empty" title="No organizations found" description="Organizations will appear after onboarding."/>}
 {data&&<div className="saas-pagination"><small>{bounds.start}–{bounds.end} / {data.total}</small><div><Button variant="secondary" disabled={page===0||query.isFetching} onClick={()=>setPage(p=>Math.max(0,p-1))} aria-label="Previous page"><ChevronLeft size={18}/></Button><Button variant="secondary" disabled={!bounds.hasNext||query.isFetching} onClick={()=>setPage(p=>p+1)} aria-label="Next page"><ChevronRight size={18}/></Button></div></div>}</section>
}
export function SaasCenter({call}){
 const [tab,setTab]=useState('overview');
 const query=useQuery({queryKey:['saas-admin','overview'],queryFn:({signal})=>call(endpoint+'/overview',{signal}),enabled:tab==='overview',retry:1});
 return <section className="saas-center"><PageHeader eyebrow="BRO WORLD CONNECT / BUSINESS" title="SaaS Management" description="Organizations, subscriptions, commercial plans and recurring revenue." actions={tab==='overview'?<Button variant="secondary" disabled={query.isFetching} onClick={()=>query.refetch()} aria-label="Refresh dashboard"><RefreshCw size={16}/></Button>:null}/>
 <div className="saas-tabs" role="group" aria-label="SaaS views">{[['overview','Business overview'],['organizations','Organizations']].map(([key,label])=><button type="button" className="secondary" key={key} aria-pressed={tab===key} onClick={()=>setTab(key)}>{label}</button>)}</div>
 {tab==='overview'&&(query.isPending?<TableSkeleton rows={4} columns={3}/>:query.isError?<Feedback title="SaaS overview unavailable" description="Verify the integration service and migrations." onRetry={()=>query.refetch()}/>:query.data?<Overview data={query.data}/>:null)}
 {tab==='organizations'&&<Organizations call={call} enabled/>}</section>
}
