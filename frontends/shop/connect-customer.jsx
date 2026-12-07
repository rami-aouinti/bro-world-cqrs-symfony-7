import React,{useState} from 'react';
import {Link} from 'react-router-dom';
import {useQuery} from '@tanstack/react-query';
import {Authenticated,callForAccount,useShopAuth} from './commerce';
import {TableSkeleton,Feedback} from '../shared/components/Feedback.jsx';
import {CustomerTeam,CustomerUsage} from './connect-customer-insights.jsx';
import {CustomerTeamActivity} from './connect-team-activity.jsx';
import {InvitationAcceptance} from './connect-invitations.jsx';
import {CustomerConnectors} from './connect-customer-connectors.jsx';
import {ConnectorMarketplace} from './connect-marketplace.jsx';
import {CustomerMembers} from './connect-members.jsx';
import {RegistrationForm} from './connect-registration.jsx';
import {ShieldCheck,Building2,Plug,Wallet} from 'lucide-react';
import './connect-landing.css';
import './connect-workspace.css';

const endpoint='/api/integration/saas/customer/organizations';
function Workspace({id,account}){
 const query=useQuery({queryKey:['connect-customer',account,id],queryFn:({signal})=>callForAccount(account,endpoint+'/'+encodeURIComponent(id)+'/workspace',{signal}),retry:false,staleTime:0,gcTime:0});
 if(query.isPending)return <TableSkeleton rows={4} columns={3}/>;
 if(query.isError)return <Feedback title="Workspace unavailable" description="Customer access may not be enabled." onRetry={()=>query.refetch()}/>;
 const data=query.data;
 return <section><h2>{data.organization.name}</h2><p>{data.organization.role} · {data.organization.status}</p><div className="connect-demo-metrics"><article><Wallet size={20}/><small>Plan</small><strong>{data.subscription.plan||'—'}</strong></article><article><Building2 size={20}/><small>Subscription</small><strong>{data.subscription.status||'—'}</strong></article><article><Plug size={20}/><small>Connection quota</small><strong>{data.limits.connections??'—'}</strong></article></div>
 {!data.subscription.eligible?<p role="status">Your subscription does not currently grant access to connectors.</p>:<><h3>Your connections</h3>{data.connections.length? <div className="connect-choice-grid">{data.connections.map(c=><article key={c.id}><Plug size={20}/><strong>{c.name}</strong><span>{c.connector}</span><small>{Number(c.enabled)?'Enabled':'Disabled'}</small></article>)}</div>:<p>No connections assigned to this organization.</p>}</>}<CustomerUsage data={data}/>{data.subscription.eligible&&data.organization.status==='active'&&['owner','admin'].includes(data.organization.role)&&<CustomerConnectors account={account} id={id}/> }{['active','pending'].includes(data.organization.status)&&<ConnectorMarketplace account={account} id={id}/>}{['owner','admin'].includes(data.organization.role)&&['active','pending'].includes(data.organization.status)&&<CustomerTeam account={account} id={id}/>}{data.organization.role==='owner'&&['active','pending'].includes(data.organization.status)&&<><CustomerMembers account={account} id={id}/><CustomerTeamActivity account={account} id={id}/></>}</section>
}
function Directory({account}){
 const [selected,setSelected]=useState(''),[register,setRegister]=useState(false),[accept,setAccept]=useState(false);
 const query=useQuery({queryKey:['connect-customer',account,'organizations'],queryFn:({signal})=>callForAccount(account,endpoint,{signal}),retry:false,staleTime:0,gcTime:0});
 if(query.isPending)return <TableSkeleton rows={4} columns={3}/>;
 if(query.isError)return <Feedback title="Customer portal unavailable" description="The customer API is disabled until release validation is complete." onRetry={()=>query.refetch()}/>;
 const items=query.data.items||[];
 const id=items.some(o=>o.id===selected)?selected:items[0]?.id;
 return <><div className="connect-wizard-actions"><button type="button" className="secondary" aria-expanded={accept} onClick={()=>setAccept(v=>!v)}>{accept?'Close invitation':'Accept invitation'}</button><button type="button" className="secondary" onClick={()=>setRegister(v=>!v)}>{register?'Close registration':'Create organization'}</button></div>{accept&&<InvitationAcceptance account={account} onAccepted={async org=>{setSelected(org);await query.refetch()}}/>}{register&&<RegistrationForm account={account} onCreated={async id=>{setSelected(id);setRegister(false);await query.refetch()}}/>}{items.length?<><label htmlFor="connect-organization">Your organization</label><select id="connect-organization" value={id} onChange={e=>setSelected(e.target.value)}>{items.map(o=><option key={o.id} value={o.id}>{o.name}</option>)}</select><Workspace key={id} id={id} account={account}/></>:<Feedback kind="empty" title="No organizations" description="Create an organization when registration is enabled."/>}</>
}
function CustomerContent(){
 const auth=useShopAuth();
 if(!auth.ready||!auth.authenticated||!auth.account)return null;
 return <Directory key={auth.account} account={auth.account}/>;
}
export function ConnectCustomer(){
 return <div className="bw-connect connect-workspace"><div className="connect-demo-banner"><ShieldCheck size={18}/><span>Authenticated customer portal · controlled pilot</span><Link to="/connect">Back to Connect</Link></div><div className="connect-demo-workspace"><h1>Customer workspace</h1><Authenticated><CustomerContent/></Authenticated></div></div>
}
