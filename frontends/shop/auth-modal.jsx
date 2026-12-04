import React,{useEffect,useRef,useState} from 'react';
import {ShieldCheck,X,ExternalLink,RefreshCw} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {useShopConfig} from '../shared/shop-config';
import {createShopAuthFormUrl} from './commerce';
import {readAuthCallback} from './auth-frame-model';

const KEYCLOAK_ORIGIN=(import.meta.env.VITE_KEYCLOAK_URL || 'http://localhost:8081');
export function AuthModal({mode,onMode,onClose,auth}){
 const {t,locale}=useLocale(),settings=useShopConfig();
 const dialog=useRef(null),frame=useRef(null);
 const [url,setUrl]=useState(''),[status,setStatus]=useState('loading'),[attempt,setAttempt]=useState(0),[height,setHeight]=useState(null),[fallbackBusy,setFallbackBusy]=useState(false);
 const open=mode==='login'||mode==='register',register=mode==='register';
 useEffect(()=>{const el=dialog.current;if(open&&!el.open)el.showModal();else if(!open&&el.open)el.close()},[open]);
 useEffect(()=>{
  let active=true;setUrl('');setHeight(null);setStatus('loading');
  if(!open)return;
  createShopAuthFormUrl(mode,locale).then(value=>{if(active)setUrl(value)}).catch(()=>{if(active)setStatus('error')});
  return()=>{active=false};
 },[open,mode,locale,attempt]);
 useEffect(()=>{
  if(!open||!url)return;
  const expectedState=new URL(url).searchParams.get('state');
  const returnTo=window.location.pathname+window.location.search;
  const sendTheme=()=>frame.current?.contentWindow?.postMessage({type:'bro-world:theme',theme:document.documentElement.dataset.theme==='dark'?'dark':'light',mode},KEYCLOAK_ORIGIN);
  const receive=event=>{
   if(event.source!==frame.current?.contentWindow)return;
   if(event.origin===KEYCLOAK_ORIGIN){
    if(event.data?.type==='bro-world:auth-ready'){setStatus('ready');sendTheme()}
    if(event.data?.type==='bro-world:auth-height'&&Number.isFinite(event.data.height))setHeight(Math.max(100,Math.min(2400,Math.ceil(event.data.height))));
    return;
   }
   if(event.origin!==window.location.origin||event.data?.type!=='bro-world:auth-callback')return;
   const result=readAuthCallback(event.data.hash,expectedState);
   if(!result)return;
   if(result.error){setStatus('error');setUrl('');return}
   // The adapter stored state and the PKCE verifier when creating the URL.
   // Reload the current Shop route so the existing adapter exchanges the code.
   window.history.replaceState(null,'',returnTo+result.hash);
   window.location.reload();
  };
  window.addEventListener('message',receive);
  const observer=new MutationObserver(sendTheme);
  observer.observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
  const timer=window.setTimeout(()=>setStatus(old=>old==='loading'?'slow':old),12000);
  return()=>{window.removeEventListener('message',receive);observer.disconnect();window.clearTimeout(timer)};
 },[open,url,mode]);
 const retry=()=>setAttempt(x=>x+1);
 const fallback=async()=>{if(fallbackBusy)return;setFallbackBusy(true);try{const ok=await auth.action(mode);if(!ok)setStatus('error')}finally{setFallbackBusy(false)}};
 return <dialog ref={dialog} className="shop-auth-modal shop-auth-embedded" aria-labelledby="shop-auth-title" onCancel={e=>{e.preventDefault();onClose()}} onClick={e=>{if(e.target===dialog.current)onClose()}}>
 <div className="shop-auth-content">
 <button className="shop-auth-close secondary" type="button" aria-label={t('auth.modal.close')} onClick={onClose}><X size={20}/></button>
 <div className="shop-auth-heading"><span className="shop-auth-brand">{settings.shopTitle}</span><h2 id="shop-auth-title">{t(register?'auth.modal.registerTitle':'auth.modal.loginTitle')}</h2><p className="shop-auth-description">{t(register?'auth.modal.registerDescription':'auth.modal.loginDescription')}</p></div>
 <div className="shop-auth-tabs" role="group" aria-label={t('account')}><button type="button" aria-pressed={!register} onClick={()=>onMode('login')}>{t('Login')}</button><button type="button" aria-pressed={register} onClick={()=>onMode('register')}>{t('Register')}</button></div>
 {status==='loading'&&<p className="shop-auth-frame-status" role="status">{t('auth.modal.redirecting')}</p>}
 {status==='error'&&<p className="error" role="alert">{t('auth.modal.formUnavailable')}</p>}
 {status==='slow'&&<p className="shop-auth-frame-status" role="status">{t('auth.modal.formUnavailable')}</p>}
 {open&&url&&<iframe key={url} ref={frame} className={'shop-auth-frame '+(register?'is-register ':'')+(status==='loading'?'is-loading':'')} title={t(register?'auth.modal.frameRegister':'auth.modal.frameLogin')} src={url} style={height?{height:height+'px'}:undefined} sandbox="allow-forms allow-scripts allow-same-origin allow-storage-access-by-user-activation" referrerPolicy="no-referrer"/>}
 <div className="shop-auth-security"><ShieldCheck size={19} aria-hidden="true"/><span>{t('auth.modal.secure')}</span></div>
 {(status==='error'||status==='slow')&&<div className="shop-auth-recovery"><button type="button" className="secondary" onClick={retry}><RefreshCw size={14}/>{t('auth.modal.retry')}</button><button type="button" className="secondary" disabled={fallbackBusy} onClick={fallback}><ExternalLink size={14}/>{t('auth.modal.openProvider')}</button></div>}
 </div></dialog>
}
