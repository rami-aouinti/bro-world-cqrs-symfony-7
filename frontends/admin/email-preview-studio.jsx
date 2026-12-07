import React,{useEffect,useState} from 'react';
import {Monitor,Smartphone,Mail,Code,FileText,Paperclip} from 'lucide-react';
import {Modal} from '../shared/components/Modal';
import {Button,LoadingState} from '../shared/ui';
import {useLocale} from '../shared/locale';
import './email-preview-studio.css';

const templates=[['payment','Payment successful'],['invoice','Invoice available'],['order','Order confirmation'],['shipping','Shipping confirmation'],['refund','Refund confirmation'],['welcome','Welcome email']];
const policy='<meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; style-src &#39;unsafe-inline&#39;; img-src data:; base-uri &#39;none&#39;; form-action &#39;none&#39;">';
function isolatedHtml(html){
 // Keep the preview inert, including links that could navigate the frame.
 const doc=new DOMParser().parseFromString(html,'text/html');
 doc.querySelectorAll('a,area').forEach(node=>node.removeAttribute('href'));
 doc.head.insertAdjacentHTML('afterbegin',policy);
 return '<!doctype html>'+doc.documentElement.outerHTML;
}
export function EmailPreviewStudio({call,onClose}){
 const {t}=useLocale();
 const [type,setType]=useState('invoice'),[locale,setLocale]=useState('en'),[device,setDevice]=useState('desktop'),[view,setView]=useState('preview'),[revision,setRevision]=useState(0);
 const [state,setState]=useState({loading:true});
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true});
  call('/api/notifications/templates/preview?'+new URLSearchParams({type,locale}),{signal:controller.signal}).then(data=>{
   if(!controller.signal.aborted)setState({data});
  }).catch(error=>{if(!controller.signal.aborted)setState({error:error.message||'Email preview unavailable'})});
  return()=>controller.abort();
 },[call,type,locale,revision]);
 return <Modal open wide title={t('Email preview studio')} onClose={onClose}>
  <div className="bw-email-studio">
   <p className="muted">{t('Preview only. No email will be sent.')}</p>
   <div className="bw-email-studio-filters"><label>{t('Email template')}<select value={type} onChange={e=>setType(e.target.value)}>{templates.map(([key,label])=><option key={key} value={key}>{t(label)}</option>)}</select></label><label>{t('Language')}<select value={locale} onChange={e=>setLocale(e.target.value)}>{[['en','English'],['de','Deutsch'],['fr','Français'],['ar','العربية']].map(([key,label])=><option key={key} value={key}>{label}</option>)}</select></label></div>
   {state.loading?<LoadingState/>:state.error?<div role="alert"><p className="error">{t(state.error)}</p><Button variant="secondary" onClick={()=>setRevision(v=>v+1)}>{t('Actualiser')}</Button></div>:<>
    <div className="bw-email-studio-envelope"><small>{t('Subject')}</small><strong>{state.data.subject}</strong>{state.data.reference&&<small>{t('Reference')}: {state.data.reference}</small>}{state.data.attachment_expected&&<span className="row"><Paperclip size={16}/>{t('PDF attachment expected (not generated in preview)')}</span>}</div>
    <div className="bw-email-studio-toolbar"><div className="row">{[[Mail,'preview','Preview'],[FileText,'text','Plain text'],[Code,'html','HTML source']].map(([Icon,key,label])=><Button key={key} variant="secondary" aria-pressed={view===key} onClick={()=>setView(key)}><Icon size={16}/>{t(label)}</Button>)}</div>{view==='preview'&&<div className="row">{[[Monitor,'desktop','Desktop'],[Smartphone,'mobile','Mobile']].map(([Icon,key,label])=><Button key={key} variant="secondary" aria-pressed={device===key} title={t(label)} aria-label={t(label)} onClick={()=>setDevice(key)}><Icon size={18}/></Button>)}</div>}</div>
    {view==='preview'?<div className="bw-email-studio-stage"><iframe title={t('Email preview')} sandbox="" referrerPolicy="no-referrer" className={device==='mobile'?'is-mobile':''} srcDoc={isolatedHtml(state.data.html)}/></div>:<pre className="bw-email-studio-source" dir={view==='text'&&locale==='ar'?'rtl':'ltr'}>{view==='html'?state.data.html:state.data.text}</pre>}
   </>}
  </div>
 </Modal>;
}
