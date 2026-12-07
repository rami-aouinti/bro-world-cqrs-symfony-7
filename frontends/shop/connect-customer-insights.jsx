import React from 'react';
import {useQuery} from '@tanstack/react-query';
import {Users,Activity} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {connectionUsage,teamRoles} from './connect-customer-insights-model.js';
export function CustomerUsage({data}){
 const usage=connectionUsage(data);
 return <section className="connect-insights" aria-label="Usage and quotas"><h3><Activity size={18}/> Usage &amp; quotas</h3>{usage?<><div className="connect-insight-row"><span>Assigned connections</span><strong>{usage.used} / {usage.limit}</strong></div><progress aria-label="Connection quota usage" max={usage.limit} value={Math.min(usage.used,usage.limit)}/><p>{usage.remaining} additional connections available.{usage.overLimit?' Your current usage exceeds the plan limit.':''}</p></>:<p>Connection usage is unavailable until an eligible subscription is active.</p>}<div className="connect-insight-row"><span>Product plan limit</span><strong>{data.limits?.products?.toLocaleString()??'—'}</strong></div><small>Product usage is not measured yet.</small></section>
}
export function CustomerTeam({account,id}){
 const query=useQuery({queryKey:['connect-customer',account,id,'team'],queryFn:({signal})=>callForAccount(account,'/api/integration/saas/customer/organizations/'+encodeURIComponent(id)+'/team',{signal}),retry:false,staleTime:0,gcTime:0});
 return <section className="connect-insights" aria-label="Team overview"><h3><Users size={18}/> Team overview</h3>{query.isPending?<TableSkeleton rows={2} columns={2}/>:query.isError?<Feedback title="Team unavailable" description="Your current permissions may not allow team access." onRetry={()=>query.refetch()}/>:<><p>{query.data.total} members · read-only statistics</p><div className="connect-role-grid">{teamRoles(query.data).map(({role,count})=><article key={role}><small>{role}</small><strong>{count??'—'}</strong></article>)}</div><small>Member administration is available to authorized owners when enabled.</small></>}</section>
}
