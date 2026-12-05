import React,{useEffect,useState,useRef} from 'react';
import {useLocale} from '../shared/locale';
import {Mail,ArrowRight} from 'lucide-react';
import {api} from '../shared/api';
export function NewsletterSignup(){
 const {t,locale}=useLocale(),[enabled,setEnabled]=useState(false),[email,setEmail]=useState(''),[consent,setConsent]=useState(false),[busy,setBusy]=useState(false),[state,setState]=useState(''),[action,setAction]=useState(null),lock=useRef(false);
 useEffect(()=>{let alive=true;api('/api/marketing/public/newsletter/status').then(d=>{if(alive)setEnabled(d.enabled===true)}).catch(()=>{});const match=location.hash.match(/^#newsletter-(confirm|unsubscribe)=([a-f0-9.-]+)$/);if(match){setAction({purpose:match[1],token:match[2]});history.replaceState(history.state,'',location.pathname+location.search)}return()=>{alive=false}},[]);
 async function submit(e){e.preventDefault();if(lock.current||!consent)return;lock.current=true;setBusy(true);setState('');try{await api('/api/marketing/public/newsletter/subscribe',{method:'POST',body:{email,locale,consent:true,consent_version:'newsletter-v1'}});setState('Check your email if eligible for confirmation.');setEmail('');setConsent(false)}catch{setState('Newsletter request unavailable.')}finally{lock.current=false;setBusy(false)}}
 async function apply(){if(lock.current)return;lock.current=true;setBusy(true);try{await api('/api/marketing/public/newsletter/'+action.purpose,{method:'POST',body:{token:action.token}});setState(action.purpose==='confirm'?'Subscription confirmed.':'Unsubscribed.');setAction(null)}catch{setState('Invalid or expired newsletter link.')}finally{lock.current=false;setBusy(false)}}
 if(!enabled&&!action&&!state)return null;
 return <section className="bw-newsletter" aria-labelledby="bw-newsletter-title">
  <div className="bw-newsletter-intro">
   <span className="bw-newsletter-icon" aria-hidden="true"><Mail size={25} strokeWidth={1.6}/></span>
   <div><h3 id="bw-newsletter-title">{t('Newsletter')}</h3></div>
  </div>
  <div className="bw-newsletter-content">
   {action?<div className="bw-newsletter-action"><p>{t(action.purpose==='confirm'?'Confirm your newsletter subscription':'Confirm unsubscribe')}</p><button className="bw-newsletter-button" type="button" disabled={busy} onClick={apply}>{t('Confirm')}<ArrowRight size={17} aria-hidden="true"/></button></div>:enabled&&<form className="bw-newsletter-form" onSubmit={submit}>
    <div className="bw-newsletter-fields">
     <label className="bw-newsletter-email"><span className="bw-newsletter-sr">{t('Email')}</span><input type="email" autoComplete="email" placeholder={t('Email')} required maxLength={254} value={email} onChange={e=>setEmail(e.target.value)}/></label>
     <button className="bw-newsletter-button" type="submit" disabled={busy||!consent||!email.trim()}>{t('Subscribe')}<ArrowRight size={17} aria-hidden="true"/></button>
    </div>
    <label className="bw-newsletter-consent"><input type="checkbox" required checked={consent} onChange={e=>setConsent(e.target.checked)}/><span>{t('I agree to receive marketing emails. I can unsubscribe at any time.')}</span></label>
   </form>}
   {state&&<p className="bw-newsletter-status" role="status">{t(state)}</p>}
  </div>
 </section>;
}
