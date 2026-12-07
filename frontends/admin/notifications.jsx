import {SmsConsent} from './sms-consent.jsx';
import {SmsOperations} from './sms-operations.jsx';
import {SmsGovernance} from './sms-governance.jsx';
import {EmailPreviewStudio} from './email-preview-studio';
import {PageHeader} from '../shared/ui';
import React,{useEffect,useState} from 'react';
import {useLocale} from '../shared/locale';
import {notificationRows,notificationDate,notificationPage,PAGE_SIZE} from './notification-jobs.js';
export function Notifications({call}){
 const {t,locale}=useLocale();
 const [preview,setPreview]=useState(false);
 const [page,setPage]=useState(1),[revision,setRevision]=useState(0),[state,setState]=useState({loading:true,rows:[],error:null});
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true,rows:[],error:null});
  call('/api/notifications?page='+page,{signal:controller.signal}).then(response=>{
   if(!controller.signal.aborted)setState({loading:false,rows:notificationRows(response),error:null});
  }).catch(error=>{if(!controller.signal.aborted)setState({loading:false,rows:[],error})});
  return()=>controller.abort();
 },[call,page,revision]);
 return <section className="card"><PageHeader title="notification.title" description="notification.scope" actions={<><button type="button" className="secondary" onClick={()=>setPreview(true)}>{t('Email preview studio')}</button><button type="button" className="secondary" disabled={state.loading} onClick={()=>setRevision(x=>x+1)}>{t('Actualiser')}</button></>}/>
 <SmsGovernance call={call}/>
 <SmsOperations call={call}/>
 <SmsConsent call={call}/>
 {preview&&<EmailPreviewStudio call={call} onClose={()=>setPreview(false)}/>}
 {state.loading&&<p role="status">{t('Chargement…')}</p>}
 {state.error&&<p role="alert" className="error">{t(state.error.message)}{state.error.correlationId&&<small> · {state.error.correlationId}</small>}</p>}
 {!state.loading&&!state.error&&<><div className="tablewrap"><table><thead><tr>{['notification.id','notification.channel','Statut','Tentatives','notification.created','notification.completed'].map(key=><th key={key} scope="col">{t(key)}</th>)}</tr></thead><tbody>{state.rows.map(row=><tr key={row.id}><td><code>{row.id}</code></td><td>{t('notification.'+row.channel)}</td><td>{t('notification.'+row.status)}</td><td>{row.attempts}</td><td>{notificationDate(row.created_at,locale)}</td><td>{notificationDate(row.completed_at,locale)}</td></tr>)}</tbody></table></div>{!state.rows.length&&<p>{t('notification.empty')}</p>}</>}
 <div className="row"><button type="button" disabled={page===1||state.loading} onClick={()=>setPage(p=>notificationPage(p-1))}>{t('Précédent')}</button><span>{new Intl.NumberFormat(locale).format(page)}</span><button type="button" disabled={page===1000||state.loading||state.rows.length<PAGE_SIZE} onClick={()=>setPage(p=>notificationPage(p+1))}>{t('Suivant')}</button></div></section>;
}
