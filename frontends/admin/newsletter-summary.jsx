import {NewsletterAutomations} from './newsletter-automations';
import React,{useEffect,useState} from 'react';
import {Modal} from '../shared/components/Modal';
import {Button,LoadingState} from '../shared/ui';
import {NewsletterSubscribers,NewsletterTemplates} from './newsletter-workspace';
import {useLocale} from '../shared/locale';
export function NewsletterSummary({call,onClose}){
 const {t,locale}=useLocale(),[state,setState]=useState(null),[error,setError]=useState(''),[tab,setTab]=useState('overview');
 useEffect(()=>{const controller=new AbortController();call('/api/marketing/admin/newsletter/summary',{signal:controller.signal}).then(data=>{if(!controller.signal.aborted)setState(data)}).catch(e=>{if(!controller.signal.aborted)setError(e.message)});return()=>controller.abort()},[call]);
 return <Modal open wide title={t('Newsletter management')} onClose={onClose}><div className="row">{[['overview','Overview'],['subscribers','Subscribers'],['templates','Email templates'],['automations','Automations']].map(([key,label])=><Button key={key} variant={tab===key?'primary':'secondary'} onClick={()=>setTab(key)}>{t(label)}</Button>)}</div>{tab==='automations'?<NewsletterAutomations call={call}/>:tab==='subscribers'?<NewsletterSubscribers call={call}/>:tab==='templates'?<NewsletterTemplates call={call}/>:<><p className="muted">{t('Only confirmed subscriptions may receive promotional mail.')}</p>{error?<p role="alert" className="error">{t(error)}</p>:!state?<LoadingState/>:<div className="bw-campaign-kpis">{[['pending','Pending confirmation'],['confirmed','Confirmed'],['unsubscribed','Unsubscribed']].map(([key,label])=><article key={key} className="card"><small>{t(label)}</small><strong>{new Intl.NumberFormat(locale).format(state[key]||0)}</strong></article>)}</div>}</>}<div className="bw-catalog-form-actions"><Button variant="secondary" onClick={onClose}>{t('Fermer')}</Button></div></Modal>
}
