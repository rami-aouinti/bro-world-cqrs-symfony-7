import React,{useEffect,useRef,useState} from 'react';
import {callForAccount} from './commerce';
import {invitationError} from './connect-invitation-model.js';
export function InvitationIssue({account,org,onIssued}){
 const [email,setEmail]=useState(''),[role,setRole]=useState('member'),[busy,setBusy]=useState(false),[error,setError]=useState(''),[issued,setIssued]=useState(null);
 const lock=useRef(false),controller=useRef(null);
 useEffect(()=>()=>controller.current?.abort(),[]);
 async function submit(e){
  e.preventDefault();if(lock.current||issued)return;
  lock.current=true;setBusy(true);setError('');const request=new AbortController();controller.current=request;
  try{const response=await callForAccount(account,'/api/integration/saas/customer/organizations/'+encodeURIComponent(org)+'/invitations/issue',{method:'POST',body:{email:email.trim(),role},signal:request.signal});if(!/^[a-f0-9]{64}$/.test(response?.token||'')||response.delivery!=='manual')throw new Error('Unexpected response');if(!request.signal.aborted){setIssued(response);setEmail('');await onIssued()}}
  catch(err){if(!request.signal.aborted)setError(invitationError(err.status))}
  finally{lock.current=false;if(!request.signal.aborted)setBusy(false)}
 }
 return <form className="connect-wizard-body" onSubmit={submit} autoComplete="off"><h3>Invite a team member</h3>{issued?<><p role="status">Invitation created. No email was sent. Share the following code and organization ID privately with the verified recipient. The code is shown only here.</p><label>Organization ID<input readOnly value={org}/></label><label>One-time invitation code<input readOnly value={issued.token} spellCheck={false}/></label><p>Expires at {issued.expires_at} UTC.</p><button type="button" className="secondary" onClick={()=>setIssued(null)}>Clear code</button></>:<fieldset disabled={busy}><label htmlFor="connect-issue-email">Verified Keycloak email</label><input id="connect-issue-email" type="email" maxLength={254} required value={email} onChange={e=>setEmail(e.target.value)}/><label htmlFor="connect-issue-role">Role</label><select id="connect-issue-role" value={role} onChange={e=>setRole(e.target.value)}><option value="member">Member</option><option value="viewer">Viewer</option><option value="admin">Admin</option></select><button type="submit">{busy?'Creating…':'Create invitation'}</button></fieldset>}{error&&<p role="alert" className="error">{error}</p>}</form>
}
