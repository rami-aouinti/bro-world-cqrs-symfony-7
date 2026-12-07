import React,{useEffect,useRef,useState} from 'react';
import {Search,ShieldCheck,ShieldOff,ChevronLeft,ChevronRight} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {Modal} from '../shared/components/Modal';
import {TableSkeleton} from '../shared/components/Feedback.jsx';
import {notificationDate} from './notification-jobs.js';
import {consentLookupBody,consentRevokeBody,consentSnapshot} from './sms-consent.js';
import './sms-governance.css';

export function SmsConsent({call}){
 const {t,locale}=useLocale();
 const [recipient,setRecipient]=useState(''),[active,setActive]=useState(null),[page,setPage]=useState(1),[revision,setRevision]=useState(0);
 const [state,setState]=useState({loading:false,data:null,error:false});
 const [confirm,setConfirm]=useState(null),[busy,setBusy]=useState(false),[notice,setNotice]=useState('');
 const mutation=useRef(null);
 useEffect(()=>()=>mutation.current?.abort(),[]);
 useEffect(()=>{
  if(!active)return;
  const controller=new AbortController();
  setState({loading:true,data:null,error:false});
  Promise.resolve().then(()=>call('/api/notifications/operations/sms/consents/lookup',{method:'POST',body:consentLookupBody(active,page),signal:controller.signal})).then(data=>consentSnapshot(data,page)).then(data=>{if(!controller.signal.aborted)setState({loading:false,data,error:false})}).catch(()=>{if(!controller.signal.aborted)setState({loading:false,data:null,error:true})});
  return()=>controller.abort();
 },[active,page,revision,call]);
 function lookup(e){
  e.preventDefault();if(busy||confirm)return;
  try{consentLookupBody(recipient.trim());setActive(recipient.trim());setPage(1);setRevision(n=>n+1);setNotice('');setState({loading:true,data:null,error:false})}catch{setState({loading:false,data:null,error:true});setActive(null)}
 }
 function clear(){if(busy||confirm)return;setRecipient('');setActive(null);setPage(1);setConfirm(null);setNotice('');setState({loading:false,data:null,error:false})}
 async function revoke(){
  if(!active||!confirm||mutation.current)return;
  const controller=new AbortController();mutation.current=controller;setBusy(true);setNotice('');
  try{
   const result=await call('/api/notifications/operations/sms/consents/revoke',{method:'POST',body:consentRevokeBody(active,confirm),signal:controller.signal});
   if(controller.signal.aborted)return;
   if(result?.revoked!==true||result.purpose!==confirm)throw new Error('Invalid revocation response');
   setNotice('sms.consent.revoked');setConfirm(null);
  }catch{if(!controller.signal.aborted){setNotice('sms.consent.uncertain');setConfirm(null)}}
  finally{if(!controller.signal.aborted){mutation.current=null;setBusy(false);setState({loading:true,data:null,error:false});setPage(1);setRevision(n=>n+1)}}
 }
 const status=granted=><span className="bw-sms-status" data-status={granted?'delivered':'rejected'}>{t(granted?'sms.consent.granted':'sms.consent.denied')}</span>;
 return <section className="bw-sms-center" aria-label={t('sms.consent.title')} aria-busy={state.loading||busy}>
  <header className="bw-sms-header"><div><h2><ShieldCheck size={22} aria-hidden="true"/>{t('sms.consent.title')}</h2><p>{t('sms.consent.description')}</p></div></header>
  <form className="bw-sms-consent-form" onSubmit={lookup}><label>{t('sms.consent.recipient')}<input type="tel" dir="ltr" autoComplete="off" maxLength={16} required value={recipient} disabled={busy||Boolean(confirm)} onChange={e=>{setRecipient(e.target.value);setActive(null);setNotice('');setState({loading:false,data:null,error:false})}}/></label><button type="submit" className="secondary" disabled={busy||state.loading||Boolean(confirm)} aria-label={t('sms.consent.lookup')} title={t('sms.consent.lookup')}><Search size={18} aria-hidden="true"/></button><button type="button" className="secondary" disabled={busy||Boolean(confirm)} onClick={clear}>{t('Réinitialiser')}</button></form>
  {notice&&<p role="status">{t(notice)}</p>}
  {state.loading&&<TableSkeleton rows={3} columns={3}/>}
  {state.error&&<p role="alert" className="error">{t('sms.consent.error')}</p>}
  {state.data&&active&&<>
   <div className="bw-sms-grid">{state.data.consents.map(item=><article className="bw-sms-panel" key={item.purpose}><h3>{t('sms.consent.'+item.purpose)}</h3>{status(item.granted)}<small>{notificationDate(item.updated_at,locale)}</small><button type="button" className="secondary" disabled={busy||!item.granted} title={t('sms.consent.revoke')} aria-label={t('sms.consent.revoke')+' · '+t('sms.consent.'+item.purpose)} onClick={()=>setConfirm(item.purpose)}><ShieldOff size={17} aria-hidden="true"/></button></article>)}</div>
   <h3>{t('sms.consent.history')}</h3>
   <div className="tablewrap"><table><thead><tr>{['sms.consent.purpose','Statut','sms.operations.updated'].map(key=><th key={key} scope="col">{t(key)}</th>)}</tr></thead><tbody>{state.data.history.items.map(item=><tr key={item.id}><td>{t('sms.consent.'+item.purpose)}</td><td>{status(item.granted)}</td><td>{notificationDate(item.occurred_at,locale)}</td></tr>)}</tbody></table></div>
   {!state.data.history.items.length&&<p>{t('Aucun résultat')}</p>}
   <div className="row"><button type="button" disabled={page===1||busy} title={t('Précédent')} aria-label={t('Précédent')} onClick={()=>setPage(p=>p-1)}><ChevronLeft size={16}/></button><span>{new Intl.NumberFormat(locale).format(page)}</span><button type="button" disabled={!state.data.history.has_more||busy} title={t('Suivant')} aria-label={t('Suivant')} onClick={()=>setPage(p=>p+1)}><ChevronRight size={16}/></button></div>
  </>}
  {confirm&&<Modal open closeDisabled={busy} title="sms.consent.revoke" onClose={()=>{if(!busy)setConfirm(null)}}><p>{t('sms.consent.confirm')} · {t('sms.consent.'+confirm)}</p><div className="bw-sms-consent-actions"><button type="button" className="secondary" disabled={busy} onClick={()=>setConfirm(null)}>{t('Annuler')}</button><button type="button" className="bw-sms-revoke" disabled={busy} onClick={revoke}><ShieldOff size={17} aria-hidden="true"/>{t('sms.consent.revoke')}</button></div></Modal>}
 </section>;
}
