import React,{useEffect,useRef,useState} from 'react';
import {callForAccount} from './commerce';
import {invitationAcceptance,invitationRevokePath,invitationError} from './connect-invitation-model.js';
export function InvitationAcceptance({account,onAccepted}){
 const [org,setOrg]=useState(''),[token,setToken]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState(''),[done,setDone]=useState(false);
 const lock=useRef(false),controller=useRef(null);
 useEffect(()=>()=>controller.current?.abort(),[]);
 async function submit(e){
  e.preventDefault();if(lock.current)return;
  let input;try{input=invitationAcceptance(org,token)}catch(err){setError(err.message);return}
  lock.current=true;setBusy(true);setError('');setDone(false);setToken('');
  const request=new AbortController();controller.current=request;
  try{const response=await callForAccount(account,input.path,{method:'POST',body:input.body,signal:request.signal});if(response?.status!=='accepted')throw new Error('Unexpected response');if(!request.signal.aborted){setDone(true);await onAccepted(input.organization)}}
  catch(err){if(!request.signal.aborted)setError(invitationError(err.status))}
  finally{lock.current=false;if(!request.signal.aborted)setBusy(false)}
 }
 return <form className="connect-wizard-body" onSubmit={submit} autoComplete="off"><h2>Accept a team invitation</h2><p>Use the organization ID and invitation code supplied securely by your organization owner. Available only during an enabled pilot.</p><fieldset disabled={busy}><label htmlFor="connect-invite-org">Organization ID</label><input id="connect-invite-org" value={org} onChange={e=>setOrg(e.target.value)} required maxLength={36} spellCheck={false}/><label htmlFor="connect-invite-token">Invitation code</label><input id="connect-invite-token" type="password" autoComplete="off" value={token} onChange={e=>setToken(e.target.value)} required minLength={64} maxLength={64} spellCheck={false}/><button type="submit">{busy?'Accepting…':'Accept invitation'}</button></fieldset>{error&&<p className="error" role="alert">{error}</p>}{done&&<p role="status">Invitation accepted. Your organization list has been refreshed.</p>}</form>
}
export function InvitationRevoke({account,org,invitation,onRevoked}){
 const [confirm,setConfirm]=useState(false),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const lock=useRef(false),controller=useRef(null);
 useEffect(()=>()=>controller.current?.abort(),[]);
 async function revoke(){
  if(lock.current)return;lock.current=true;setBusy(true);setError('');
  const request=new AbortController();controller.current=request;
  try{await callForAccount(account,invitationRevokePath(org,invitation),{method:'POST',signal:request.signal});if(!request.signal.aborted){setConfirm(false);await onRevoked()}}
  catch(err){if(!request.signal.aborted)setError(invitationError(err.status))}
  finally{lock.current=false;if(!request.signal.aborted)setBusy(false)}
 }
 return <div>{confirm?<><span>Revoke this invitation?</span><button type="button" className="danger" disabled={busy} onClick={revoke}>{busy?'Revoking…':'Confirm revoke'}</button><button type="button" className="secondary" disabled={busy} onClick={()=>setConfirm(false)}>Cancel</button></>:<button type="button" className="secondary" onClick={()=>setConfirm(true)}>Revoke</button>}{error&&<p role="alert" className="error">{error}</p>}</div>
}
