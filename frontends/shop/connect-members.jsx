import React,{useEffect,useRef,useState} from 'react';
import {useQuery,useQueryClient} from '@tanstack/react-query';
import {Users,UserRound,Pencil,Trash2,Lock,ChevronLeft,ChevronRight,Check,X} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {canManageMember,editableRoles,memberMutation,memberPath} from './connect-members-model.js';

function MemberRow({member,account,id,writes,refresh}){
 const [role,setRole]=useState(member.role),[action,setAction]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const lock=useRef(false),controller=useRef(null);
 useEffect(()=>()=>controller.current?.abort(),[]);
 useEffect(()=>{setRole(member.role);setAction('')},[member.role]);
 const allowed=canManageMember(member,writes);
 async function submit(){
  if(lock.current||!allowed||!action||(action==='role'&&role===member.role))return;
  lock.current=true;setBusy(true);setError('');const request=new AbortController();controller.current=request;
  try{
   await callForAccount(account,memberPath(id,member.id),{...memberMutation(action,role),signal:request.signal});
   if(!request.signal.aborted){setAction('');await refresh()}
  }catch{if(!request.signal.aborted)setError('Update unavailable. Refresh before retrying.')}
  finally{lock.current=false;if(!request.signal.aborted)setBusy(false)}
 }
 return <tr><td><div className="connect-members-identity"><span className="connect-member-avatar"><UserRound size={17}/></span><strong>{member.role==='owner'?'Organization owner':'Member '+member.id.slice(0,8)}</strong></div></td><td><span className="connect-member-role">{member.role}</span></td><td><small>{member.created_at} UTC</small></td><td>{allowed?<>{action?<div className="connect-member-confirm"><p>{action==='remove'?'Remove this member from the organization?':'Select the new role'}</p>{action==='role'&&<select aria-label="New member role" value={role} disabled={busy} onChange={e=>setRole(e.target.value)}>{editableRoles.map(r=><option key={r} value={r}>{r}</option>)}</select>}<div className="connect-member-actions"><button type="button" className={action==='remove'?'danger':'secondary'} aria-label="Confirm change" title="Confirm" disabled={busy||(action==='role'&&role===member.role)} onClick={submit}><Check size={16}/></button><button type="button" className="secondary" aria-label="Cancel change" title="Cancel" disabled={busy} onClick={()=>setAction('')}><X size={16}/></button></div></div>:<div className="connect-member-actions"><button type="button" className="secondary" aria-label="Change member role" title="Change role" disabled={busy} onClick={()=>{setRole(member.role);setAction('role');setError('')}}><Pencil size={16}/></button><button type="button" className="danger" aria-label="Remove member" title="Remove member" disabled={busy} onClick={()=>{setAction('remove');setError('')}}><Trash2 size={16}/></button></div>}{error&&<p role="alert">{error}</p>}</>:<span title={member.role==='owner'?'Owner protected':'Read only'}><Lock size={16} aria-label="Protected or read only"/></span>}</td></tr>
}

export function CustomerMembers({account,id}){
 const [offset,setOffset]=useState(0),client=useQueryClient();
 const query=useQuery({queryKey:['connect-customer',account,id,'members',offset],queryFn:({signal})=>callForAccount(account,'/api/integration/saas/customer/organizations/'+encodeURIComponent(id)+'/members?offset='+offset,{signal}),retry:false,staleTime:0,gcTime:0});
 async function refresh(){await client.invalidateQueries({queryKey:['connect-customer',account,id]})}
 return <section className="connect-insights" aria-label="Team members"><header className="connect-members-header"><h3><Users size={20}/> Team members</h3>{query.isSuccess&&<small>{query.data.writes_enabled?'Management enabled':'Read only'}</small>}</header>{query.isPending?<TableSkeleton rows={4} columns={4}/>:query.isError?<Feedback title="Members unavailable" description="Only authorized owners can access the member directory." onRetry={()=>query.refetch()}/>:<><div className="connect-members-scroll"><table className="connect-members-table"><thead><tr><th>Member</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead><tbody>{query.data.items.map(member=><MemberRow key={member.id} member={member} account={account} id={id} writes={query.data.writes_enabled} refresh={refresh}/>)}</tbody></table></div>{!query.data.items.length&&<p>No members on this page.</p>}<nav className="connect-member-pagination" aria-label="Member pages"><button type="button" className="secondary" disabled={!offset} onClick={()=>setOffset(x=>Math.max(0,x-50))}><ChevronLeft size={16}/> Previous</button><small>Page {Math.floor(offset/50)+1}</small><button type="button" className="secondary" disabled={query.data.next_offset==null} onClick={()=>setOffset(query.data.next_offset)}>Next <ChevronRight size={16}/></button></nav><small className="connect-members-note">Member references protect identity-provider identifiers. Owner memberships cannot be changed here.</small></>}</section>
}
