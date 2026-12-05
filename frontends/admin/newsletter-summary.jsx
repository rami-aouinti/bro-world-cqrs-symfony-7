import React,{useEffect,useState} from 'react';
import {Modal} from '../shared/components/Modal';
import {Button,LoadingState} from '../shared/ui';
import {useLocale} from '../shared/locale';
export function NewsletterSummary({call,onClose}){
 const {t,locale}=useLocale(),[state,setState]=useState(null),[error,setError]=useState('');
 useEffect(()=>{const controller=new AbortController();call('/api/marketing/admin/newsletter/summary',{signal:controller.signal}).then(data=>{if(!controller.signal.aborted)setState(data)}).catch(e=>{if(!controller.signal.aborted)setError(e.message)});return()=>controller.abort()},[call]);
 return <Modal open wide title={t('Newsletter management')} onClose={onClose}><p className="muted">{t('Confirmation and email delivery are not enabled. Pending subscriptions are not mailing recipients.')}</p>{error?<p role="alert" className="error">{t(error)}</p>:!state?<LoadingState/>:<div className="bw-campaign-kpis">{[['pending','Pending confirmation'],['confirmed','Confirmed'],['unsubscribed','Unsubscribed']].map(([key,label])=><article key={key} className="card"><small>{t(label)}</small><strong>{new Intl.NumberFormat(locale).format(state[key]||0)}</strong></article>)}</div>}<div className="bw-catalog-form-actions"><Button variant="secondary" onClick={onClose}>{t('Fermer')}</Button></div></Modal>
}
