import React,{useState,useRef,useEffect} from 'react';
import {callForAccount} from './commerce';
import {connectPlans,connectPrice} from './connect-plans.js';
import {registrationPayload,registrationError} from './connect-registration-model.js';
export function RegistrationForm({account,onCreated}){
 const [name,setName]=useState(''),[slug,setSlug]=useState(''),[plan,setPlan]=useState('professional'),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const lock=useRef(false),controller=useRef(null);
 useEffect(()=>()=>controller.current?.abort(),[]);
 async function submit(e){
  e.preventDefault();if(lock.current)return;
  let body;try{body=registrationPayload(name,slug,plan)}catch(err){setError(err.message);return}
  lock.current=true;setBusy(true);setError('');const request=new AbortController();controller.current=request;
  try{const result=await callForAccount(account,'/api/integration/saas/customer/organizations',{method:'POST',body,signal:request.signal});if(!result?.id||result.status!=='pending')throw new Error('Unexpected response');if(!request.signal.aborted)await onCreated(result.id)}
  catch(err){if(!request.signal.aborted)setError(registrationError(err.status))}
  finally{lock.current=false;if(!request.signal.aborted)setBusy(false)}
 }
 return <form className="connect-wizard-body" onSubmit={submit}><h2>Create your organization</h2><p>Registration creates a pending organization only. No payment or subscription activation takes place.</p><fieldset disabled={busy}><label htmlFor="connect-register-name">Company name</label><input id="connect-register-name" required maxLength={160} value={name} onChange={e=>setName(e.target.value)}/><label htmlFor="connect-register-slug">Organization slug</label><input id="connect-register-slug" required maxLength={80} pattern="[a-z0-9](?:[a-z0-9\\-]{0,78}[a-z0-9])?" value={slug} onChange={e=>setSlug(e.target.value)}/><label htmlFor="connect-register-plan">Plan (indicative pricing)</label><select id="connect-register-plan" value={plan} onChange={e=>setPlan(e.target.value)}>{connectPlans.map(p=><option key={p.id} value={p.id}>{p.name} · {connectPrice(p.monthlyCents)}/month</option>)}</select><button type="submit" disabled={busy}>{busy?'Creating…':'Create pending organization'}</button></fieldset>{error&&<p role="alert" className="error">{error}</p>}</form>
}
