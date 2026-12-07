import React from 'react';
import {useQuery} from '@tanstack/react-query';
import {History,Mail} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {InvitationIssue} from './connect-invitation-issue.jsx';
import {InvitationRevoke} from './connect-invitations.jsx';
import {useLocale} from '../shared/locale';
function Timestamp({value,locale}){
 const date=new Date(String(value).replace(' ','T')+'Z');
 return Number.isNaN(date.getTime())?<span>—</span>:<time dateTime={date.toISOString()}>{date.toLocaleString(locale)}</time>;
}
export function CustomerTeamActivity({account,id}){
 const {locale}=useLocale();
 const query=useQuery({queryKey:['connect-customer',account,id,'team-activity'],queryFn:({signal})=>callForAccount(account,'/api/integration/saas/customer/organizations/'+encodeURIComponent(id)+'/team/activity',{signal}),retry:false,staleTime:0,gcTime:0});
 return <section className="connect-insights" aria-label="Team activity"><h3><History size={18}/> Team activity</h3>{query.isPending?<TableSkeleton rows={3} columns={2}/>:query.isError?<Feedback title="Activity unavailable" description="Only authorized owners can read this history." onRetry={()=>query.refetch()}/>:<>{query.data.invitation_issue_enabled===true&&<InvitationIssue account={account} org={id} onIssued={()=>query.refetch()}/>}<h3><Mail size={18}/> Recent invitations</h3>{query.data.invitations.length?query.data.invitations.map(i=><article className="connect-insight-row" key={i.id}><div><strong>{i.role}</strong><br/><small>Expires <Timestamp value={i.expires_at} locale={locale}/></small></div><span>{i.status}</span>{query.data.invitation_writes_enabled===true&&i.status==='pending'&&<InvitationRevoke account={account} org={id} invitation={i.id} onRevoked={()=>query.refetch()}/>}</article>):<p>No invitations recorded.</p>}<h3>Membership changes</h3>{query.data.activity.length?query.data.activity.map(a=><article className="connect-insight-row" key={a.id}><div><strong>{a.action==='member.removed'?'Member removed':a.action==='member.role_changed'?'Role changed':'Membership activity'}</strong><br/><small>{a.previous_role??'—'} → {a.next_role??'—'}</small></div><Timestamp value={a.created_at} locale={locale}/></article>):<p>No membership changes recorded.</p>}<small>Latest 50 records per section. Identities and invitation secrets are not displayed.</small></>}</section>
}
