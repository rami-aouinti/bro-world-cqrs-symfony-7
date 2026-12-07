import React,{useEffect,useRef,useState} from 'react';
import {Pencil,KeyRound,Trash2,X,Check} from 'lucide-react';
import {callForAccount} from './commerce';
import {lifecyclePath,lifecycleRequest} from './connect-lifecycle-model.js';
export function ConnectorLifecycleActions({account,id,draft,disabled,onChanged}){
 const [action,setAction]=useState(''),[name,setName]=useState(draft.name),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const lock=useRef(false),controller=useRef(null),clientId=useRef(null),clientSecret=useRef(null);
 useEffect(()=>()=>controller.current?.abort(),[]);
 function choose(value){setName(draft.name);setAction(value);setError('')}
 async function submit(e){
  e.preventDefault();if(disabled||lock.current||!action)return;
  let request;try{request=lifecycleRequest(action,{name,clientId:clientId.current?.value,clientSecret:clientSecret.current?.value})}catch(err){setError(err.message);return}
  lock.current=true;setBusy(true);setError('');
  if(clientId.current)clientId.current.value='';if(clientSecret.current)clientSecret.current.value='';
  const abort=new AbortController();controller.current=abort;
  try{
   const result=await callForAccount(account,lifecyclePath(id,draft.id),{...request,signal:abort.signal});
   if(result?.changed!==true)throw new Error('Unexpected response');
   if(!abort.signal.aborted){setAction('');await onChanged()}
  }catch(err){if(!abort.signal.aborted)setError(err.status===409?'A diagnostic is running. Wait before modifying this connector.':'Modification not confirmed. Refresh before retrying.')}
  finally{request=null;lock.current=false;if(!abort.signal.aborted)setBusy(false)}
 }
 return <div className="connect-lifecycle"><div className="connect-draft-actions"><button type="button" className="secondary" disabled={disabled||busy} title="Rename" aria-label="Rename connector" onClick={()=>choose('rename')}><Pencil size={16}/></button><button type="button" className="secondary" disabled={disabled||busy} title="Rotate credentials" aria-label="Rotate credentials" onClick={()=>choose('rotate')}><KeyRound size={16}/></button><button type="button" className="danger" disabled={disabled||busy} title="Delete connector" aria-label="Delete connector" onClick={()=>choose('delete')}><Trash2 size={16}/></button></div>{action&&<form className="connect-setup-form connect-member-confirm" onSubmit={submit} autoComplete="off">{action==='rename'?<label>New name<input required value={name} onChange={e=>setName(e.target.value)} maxLength={160} disabled={busy}/></label>:action==='rotate'?<><p>Replace credentials. Previous diagnostics no longer verify the new credentials.</p><label>New client ID<input type="password" ref={clientId} required autoComplete="off" disabled={busy}/></label><label>New client secret<input type="password" ref={clientSecret} required autoComplete="new-password" disabled={busy}/></label></>:<p>Delete this connector and clear its current encrypted credentials? Diagnostic history is retained internally.</p>}<div className="connect-draft-actions"><button type="submit" className={action==='delete'?'danger':'secondary'} disabled={disabled||busy}><Check size={16}/>{busy?'Saving…':'Confirm'}</button><button type="button" className="secondary" disabled={busy} onClick={()=>choose('')}><X size={16}/> Cancel</button></div>{error&&<p role="alert">{error}</p>}</form>}</div>
}
