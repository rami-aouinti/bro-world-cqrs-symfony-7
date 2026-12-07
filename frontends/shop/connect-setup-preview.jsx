import React,{useEffect,useRef,useState} from 'react';
import {ArrowLeft,ArrowRight,ShieldCheck,X} from 'lucide-react';
import {credentialRequirements,setupSteps,validatePreview} from './connect-setup-model.js';
import './connect-setup-preview.css';

export function ConnectorSetupPreview({item,onClose}){
 const [step,setStep]=useState(0),[name,setName]=useState(item.name+' preview'),[origin,setOrigin]=useState('https://example.com'),[draft,setDraft]=useState(null),[error,setError]=useState('');
 const heading=useRef(null);
 useEffect(()=>heading.current?.focus(),[step]);
 function next(event){
  event.preventDefault();setError('');
  if(step===0){try{setDraft(validatePreview(name,origin,item.id))}catch(err){setError(err.message);return}}
  setStep(s=>Math.min(setupSteps.length-1,s+1));
 }
 return <section className="connect-setup-preview" aria-label="Connector setup preview"><header><div><h3 ref={heading} tabIndex={-1}>{item.name} setup preview</h3><p>Local demonstration only. Use example data, never real credentials.</p></div><button type="button" className="secondary" aria-label="Close setup preview" onClick={onClose}><X size={18}/></button></header><ol className="connect-stepper">{setupSteps.map((label,i)=><li key={label} aria-current={i===step?'step':undefined} data-done={i<step}><span>{i+1}</span><small>{label}</small></li>)}</ol><form onSubmit={next} className="connect-setup-form">
 {step===0&&<><label htmlFor="preview-name">Example connection name</label><input id="preview-name" value={name} onChange={e=>setName(e.target.value)} required maxLength={160}/><label htmlFor="preview-origin">Example HTTPS origin</label><input id="preview-origin" type="url" required maxLength={253} value={origin} onChange={e=>setOrigin(e.target.value)}/><small>Syntax validation only. The address is not contacted or saved.</small></>}
 {step===1&&<><strong>Required authentication fields</strong><ul>{credentialRequirements(item.id).map(field=><li key={field}>{field}</li>)}</ul><p>Credential entry is intentionally unavailable. Real secrets will only be accepted through the secured backend after activation.</p></>}
 {step===2&&<><strong><ShieldCheck size={18}/> Validation preview</strong><p>The example name and HTTPS origin passed local format validation. DNS, allowlist, permissions and remote connectivity have not been tested.</p><p>No network request has been made to your example endpoint.</p></>}
 {step===3&&<><dl className="connect-review"><dt>Connector</dt><dd>{item.name}</dd><dt>Name</dt><dd>{draft?.name}</dd><dt>Origin</dt><dd>{draft?.origin}</dd><dt>Credentials</dt><dd>Not collected</dd><dt>Connection</dt><dd>Not tested</dd><dt>Activation</dt><dd>Unavailable</dd></dl><p>No configuration has been saved. Close to discard this preview.</p></>}
 {error&&<p role="alert">{error}</p>}
 <div className="connect-wizard-actions"><button type="button" className="secondary" disabled={step===0} onClick={()=>{setError('');setStep(s=>s-1)}}><ArrowLeft size={16}/> Back</button>{step<setupSteps.length-1?<button type="submit">Continue <ArrowRight size={16}/></button>:<button type="button" onClick={onClose}>Close preview</button>}</div>
 </form></section>
}
