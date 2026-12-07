import React,{useEffect,useRef,useState} from 'react';
import {ArrowLeft,ArrowRight,Lock,ShieldCheck,X} from 'lucide-react';
import {callForAccount} from './commerce';
import {draftPath} from './connect-diagnostics-model.js';
import {validatePreview} from './connect-setup-model.js';
import {shopwareDraftPayload,draftCreationError} from './connect-real-setup-model.js';
import './connect-setup-preview.css';

export function RealConnectorSetup({account,id,onClose,onCreated}){
 const [step,setStep]=useState(0),[name,setName]=useState(''),[endpoint,setEndpoint]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState(''),[uncertain,setUncertain]=useState(false);
 const clientId=useRef(null),clientSecret=useRef(null),lock=useRef(false),controller=useRef(null),heading=useRef(null);
 useEffect(()=>()=>{controller.current?.abort();if(clientId.current)clientId.current.value='';if(clientSecret.current)clientSecret.current.value=''},[]);
 useEffect(()=>heading.current?.focus(),[step]);
 function next(e){
  e.preventDefault();setError('');
  try{const draft=validatePreview(name,endpoint,'shopware');setName(draft.name);setEndpoint(draft.origin);setStep(1)}
  catch(err){setError(err.message)}
 }
 async function create(e){
  e.preventDefault();if(lock.current||uncertain)return;
  let body;
  try{body=shopwareDraftPayload(name,endpoint,clientId.current?.value,clientSecret.current?.value)}
  catch(err){setError(err.message);return}
  lock.current=true;setBusy(true);setError('');
  clientId.current.value='';clientSecret.current.value='';
  const request=new AbortController();controller.current=request;
  try{
   const response=await callForAccount(account,draftPath(id),{method:'POST',body,signal:request.signal});
   if(!response?.id||response.status!=='draft')throw new Error('Unexpected creation response');
   if(!request.signal.aborted)await onCreated();
  }catch(err){
   if(!request.signal.aborted){setError(draftCreationError(err.status));if(![400,403,404,409,429].includes(err.status))setUncertain(true)}
  }finally{body=null;lock.current=false;if(!request.signal.aborted)setBusy(false)}
 }
 return <section className="connect-setup-preview" aria-label="Create Shopware connector"><header><div><h3 ref={heading} tabIndex={-1}>Create Shopware connector</h3><p>Save an isolated draft. No connection test or synchronization is started automatically.</p></div><button type="button" className="secondary" disabled={busy} aria-label="Close connector setup" onClick={onClose}><X size={18}/></button></header><ol className="connect-stepper">{['Connection','Credentials & confirmation'].map((label,i)=><li key={label} aria-current={i===step?'step':undefined} data-done={i<step}><span>{i+1}</span><small>{label}</small></li>)}</ol>
 {step===0?<form className="connect-setup-form" onSubmit={next}><label htmlFor="real-connector-name">Connection name</label><input id="real-connector-name" required maxLength={160} value={name} onChange={e=>setName(e.target.value)}/><label htmlFor="real-connector-endpoint">Approved HTTPS origin</label><input id="real-connector-endpoint" type="url" required maxLength={253} placeholder="https://shop.example.com" value={endpoint} onChange={e=>setEndpoint(e.target.value)}/><small>The server independently checks its host allowlist.</small>{error&&<p role="alert">{error}</p>}<div className="connect-wizard-actions"><button type="submit">Continue <ArrowRight size={16}/></button></div></form>:<form className="connect-setup-form" onSubmit={create} autoComplete="off"><dl className="connect-review"><dt>Name</dt><dd>{name}</dd><dt>Endpoint</dt><dd>{endpoint}</dd><dt>Connector</dt><dd>Shopware 6</dd></dl><fieldset disabled={busy||uncertain}><label htmlFor="real-connector-client">Client ID</label><input id="real-connector-client" ref={clientId} type="password" autoComplete="off" required maxLength={4096}/><label htmlFor="real-connector-secret">Client secret</label><input id="real-connector-secret" ref={clientSecret} type="password" autoComplete="new-password" required maxLength={4096}/></fieldset><small><Lock size={14}/> Credentials are submitted once to the authenticated API and encrypted on the server. They are not saved to browser storage.</small><small><ShieldCheck size={14}/> The connector remains inactive. Use a separate diagnostic after saving.</small>{error&&<p role="alert">{error}</p>}<div className="connect-wizard-actions"><button type="button" className="secondary" disabled={busy||uncertain} onClick={()=>{setError('');setStep(0)}}><ArrowLeft size={16}/> Back</button><button type="submit" disabled={busy||uncertain}>{busy?'Saving…':'Save connector draft'}</button>{uncertain&&<button type="button" className="secondary" onClick={onCreated}>Close and refresh list</button>}</div></form>}</section>
}
