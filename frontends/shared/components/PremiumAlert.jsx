import React,{createContext,useCallback,useContext,useEffect,useId,useRef,useState} from 'react';
import {AlertTriangle,CheckCircle2,Info,XCircle} from 'lucide-react';
import {useLocale} from '../locale';
import {DialogSurface} from './DialogSurface';
import './PremiumAlert.css';
const AlertContext=createContext(null);
const icons={warning:AlertTriangle,danger:XCircle,success:CheckCircle2,info:Info};
export function PremiumAlert({open,onClose,onConfirm,title='Confirmation',message,variant='warning',confirmLabel='Confirmer',cancelLabel='Annuler',notice=false}){
 const {t}=useLocale(),heading=useId(),description=useId(),Icon=icons[variant]||Info;
 return <DialogSurface open={open} onClose={onClose} className="bw-premium-alert" data-variant={variant} role="alertdialog" aria-labelledby={heading} aria-describedby={description}>
  <div className="bw-alert-content"><span className="bw-alert-icon"><Icon size={28} aria-hidden="true"/></span><h2 id={heading}>{t(title)}</h2><p id={description}>{t(message)}</p></div>
  <div className="bw-alert-actions">{!notice&&<button type="button" className="bw-alert-cancel" autoFocus onClick={onClose}>{t(cancelLabel)}</button>}<button type="button" className="bw-alert-confirm" autoFocus={notice} onClick={onConfirm}>{t(notice?'Fermer':confirmLabel)}</button></div>
 </DialogSurface>
}
export function PremiumAlertProvider({children}){
 const [active,setActive]=useState(null),pending=useRef(null);
 const ask=useCallback(options=>new Promise(resolve=>{
  if(pending.current){resolve(false);return}
  pending.current={resolve};setActive(typeof options==='string'?{message:options}:options);
 }),[]);
 const settle=useCallback(value=>{const current=pending.current;if(!current)return;pending.current=null;setActive(null);current.resolve(value)},[]);
 useEffect(()=>()=>{pending.current?.resolve(false);pending.current=null},[]);
 return <AlertContext.Provider value={ask}>{children}{active&&<PremiumAlert {...active} open onClose={()=>settle(false)} onConfirm={()=>settle(true)}/>}</AlertContext.Provider>
}
export function usePremiumAlert(){const ask=useContext(AlertContext);if(!ask)throw new Error('PremiumAlertProvider is required');return ask}
