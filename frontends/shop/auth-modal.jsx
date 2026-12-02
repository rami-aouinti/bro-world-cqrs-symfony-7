import React,{useEffect,useRef,useState} from 'react';
import {LogIn,UserRoundPlus,ShieldCheck,X,ArrowRight} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {useShopConfig} from '../shared/shop-config';

export function AuthModal({mode,onMode,onClose,auth}){
 const {t}=useLocale(),settings=useShopConfig();
 const dialog=useRef(null),lock=useRef(false);
 const [busy,setBusy]=useState(false),[failed,setFailed]=useState(false);
 const open=mode==='login'||mode==='register',register=mode==='register';
 useEffect(()=>{const el=dialog.current;if(open&&!el.open)el.showModal();else if(!open&&el.open)el.close()},[open]);
 useEffect(()=>{setFailed(false)},[mode]);
 const close=()=>{if(!lock.current)onClose()};
 const submit=async()=>{if(lock.current)return;lock.current=true;setBusy(true);setFailed(false);try{const ok=await auth.action(mode);if(!ok)setFailed(true)}catch{setFailed(true)}finally{lock.current=false;setBusy(false)}};
 return <dialog ref={dialog} className="shop-auth-modal" aria-labelledby="shop-auth-title" onCancel={e=>{e.preventDefault();close()}} onClick={e=>{if(e.target===dialog.current)close()}}>
 <div className="shop-auth-content">
 <button className="shop-auth-close secondary" type="button" disabled={busy} aria-label={t('auth.modal.close')} onClick={close}><X size={20}/></button>
 <div className="shop-auth-mark">{register?<UserRoundPlus size={30}/>:<LogIn size={30}/>}</div>
 <span className="shop-auth-brand">{settings.shopTitle}</span>
 <h2 id="shop-auth-title">{t(register?'auth.modal.registerTitle':'auth.modal.loginTitle')}</h2>
 <p className="shop-auth-description">{t(register?'auth.modal.registerDescription':'auth.modal.loginDescription')}</p>
 <div className="shop-auth-tabs" role="group" aria-label={t('account')}><button type="button" disabled={busy} aria-pressed={!register} onClick={()=>onMode('login')}>{t('Login')}</button><button type="button" disabled={busy} aria-pressed={register} onClick={()=>onMode('register')}>{t('Register')}</button></div>
 <div className="shop-auth-security"><ShieldCheck size={23} aria-hidden="true"/><span>{t('auth.modal.secure')}</span></div>
 {failed&&<p role="alert" className="error">{t('Connexion indisponible. Réessayez.')}</p>}
 <button type="button" className="shop-auth-submit" disabled={busy||!auth.ready} onClick={submit}>{busy?t('auth.modal.redirecting'):t(register?'auth.modal.continueRegister':'auth.modal.continueLogin')}<ArrowRight size={18} aria-hidden="true"/></button>
 <p className="shop-auth-switch">{t(register?'auth.modal.haveAccount':'auth.modal.noAccount')} <button type="button" disabled={busy} onClick={()=>onMode(register?'login':'register')}>{t(register?'Login':'Register')}</button></p>
 </div></dialog>
}
