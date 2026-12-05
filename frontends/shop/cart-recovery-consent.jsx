import React,{useEffect,useState} from 'react';
import {useLocale} from '../shared/locale';
export function CartRecoveryConsent({account,call}){
 const {t,locale}=useLocale(),[state,setState]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const path='/api/cart/me/recovery-consent';
 useEffect(()=>{const c=new AbortController();setState(null);call(account,path,{signal:c.signal}).then(r=>{if(!c.signal.aborted)setState(r)}).catch(e=>{if(!c.signal.aborted)setError(e.message)});return()=>c.abort()},[account,call]);
 async function change(enabled){setBusy(true);setError('');try{setState(await call(account,path,{method:'PUT',body:{enabled,locale:String(locale).slice(0,2)}}))}catch(e){setError(e.message)}finally{setBusy(false)}}
 return <section className="card" style={{marginBlock:'16px'}}><h3>{t('Cart email reminders')}</h3><p className="muted">{t('Optional: receive an email if you leave items in your cart. You can turn reminders off here at any time.')}</p>{state&&<label style={{display:'flex',gap:10,alignItems:'center'}}><input type="checkbox" checked={state.enabled} disabled={busy} onChange={e=>change(e.target.checked)}/>{t('I agree to receive cart reminder emails')}</label>}{error&&<p role="alert" className="error">{error}</p>}</section>
}
