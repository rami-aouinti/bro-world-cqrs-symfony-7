import React,{useState,useRef} from 'react';
import {useLocale} from '../shared/locale';
import {api} from '../shared/api';
export function NewsletterSignup(){
 const {t,locale}=useLocale(),[email,setEmail]=useState(''),[consent,setConsent]=useState(false),[busy,setBusy]=useState(false),[state,setState]=useState(''),lock=useRef(false);
 async function submit(e){e.preventDefault();if(lock.current||!consent)return;lock.current=true;setBusy(true);setState('');try{await api('/api/marketing/public/newsletter/subscribe',{method:'POST',body:{email,locale,consent:true,consent_version:'newsletter-v1'}});setState('accepted');setEmail('');setConsent(false)}catch{setState('error')}finally{lock.current=false;setBusy(false)}}
 // Until confirmation email delivery exists, never advertise a working newsletter.
 return <section className="bw-newsletter"><h3>{t('Newsletter')}</h3><p>{t('Newsletter registration is currently in preparation.')}</p></section>;
}
