import React,{useEffect,useState} from 'react';
import {Eye} from 'lucide-react';
import {SmsDetail} from './sms-detail.jsx';
import {DataTable} from '../shared/components/DataTable.jsx';
import {useLocale} from '../shared/locale';
import {attemptStates,inboxStates,formatMicros} from './sms-governance.js';
import {notificationDate} from './notification-jobs.js';
import {operationsUrl,operationsPage} from './sms-operations.js';
import './sms-governance.css';

export function SmsOperations({call}){
 const {t}=useLocale();
 const [kind,setKind]=useState('attempts');
 return <section className="bw-sms-center" aria-label={t('sms.governance.attempts')}>
  <div className="bw-sms-tabs" role="group" aria-label={t('sms.governance.title')}>
   {['attempts','inbox'].map(key=><button type="button" className="secondary" key={key} aria-pressed={kind===key} onClick={()=>setKind(key)}>{t('sms.governance.'+key)}</button>)}
  </div>
  <OperationsTable key={kind} kind={kind} call={call}/>
 </section>;
}
function OperationsTable({kind,call}){
 const {t,locale}=useLocale();
 const [query,setQuery]=useState({page:1,status:'',provider:''});
 const [revision,setRevision]=useState(0);
 const [detail,setDetail]=useState(null);
 const [state,setState]=useState({loading:true,rows:[],hasNext:false,error:''});
 const {page,status,provider}=query;
 const filter=(key,value)=>{setState({loading:true,rows:[],hasNext:false,error:''});setQuery(q=>({...q,[key]:value,page:1}))};
 const navigate=value=>{if(value===page||value<1||value>1000)return;setState({loading:true,rows:[],hasNext:false,error:''});setQuery(q=>({...q,page:value}))};
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true,rows:[],hasNext:false,error:''});
  Promise.resolve().then(()=>call(operationsUrl(kind,page,status,provider),{signal:controller.signal})).then(data=>operationsPage(data,kind,page)).then(result=>{
   if(!controller.signal.aborted)setState({...result,loading:false,error:''});
  }).catch(()=>{if(!controller.signal.aborted)setState({loading:false,rows:[],hasNext:false,error:'sms.governance.error'})});
  return()=>controller.abort();
 },[call,kind,page,status,provider,revision]);
 const badge=value=><span className="bw-sms-status" data-status={value}>{t('sms.state.'+value)}</span>;
 const date=(key,title)=>({key,title,render:row=>notificationDate(row[key],locale)});
 const columns=kind==='attempts'?[
  {key:'notification_id',title:'notification.id',render:row=><code title={row.notification_id}>{row.notification_id}</code>},
  {key:'provider',title:'Fournisseur'},
  {key:'attempt',title:'Tentatives'},
  {key:'status',title:'Statut',render:row=>badge(row.status)},
  {key:'reserved_micros',title:'sms.governance.budget',render:row=>formatMicros(row.reserved_micros,locale)},
  date('created_at','notification.created'),date('updated_at','sms.operations.updated'),
  {key:'actions',title:'Actions',hideable:false,render:row=><button type="button" className="secondary bw-sms-eye" title={t('Détails')} aria-label={t('Détails')+' · '+row.notification_id+' / '+row.attempt} onClick={()=>setDetail(row)}><Eye size={17} aria-hidden="true"/></button>}
 ]:[
  {key:'id',title:'notification.id'},
  {key:'provider',title:'Fournisseur'},
  {key:'state',title:'Statut',render:row=>badge(row.state)},
  {key:'outcome',title:'sms.operations.outcome',render:row=>badge(row.outcome)},
  date('received_at','sms.operations.received'),date('next_attempt_at','sms.operations.next'),date('processed_at','sms.operations.processed')
 ];
 const toolbar=<><label>{t('Fournisseur')}<select value={provider} onChange={e=>filter('provider',e.target.value)}><option value="">{t('Tous')}</option><option value="twilio">Twilio</option><option value="vonage">Vonage</option></select></label><label>{t('Statut')}<select value={status} onChange={e=>filter('status',e.target.value)}><option value="">{t('Tous les statuts')}</option>{(kind==='attempts'?attemptStates:inboxStates).map(key=><option key={key} value={key}>{t('sms.state.'+key)}</option>)}</select></label></>;
 return <><DataTable tableId={'sms-'+kind} columns={columns} rows={state.rows} rowKey={row=>row.id} caption={kind==='attempts'?'sms.governance.attempts':'sms.governance.inbox'} loading={state.loading} error={state.error} toolbar={toolbar} onRefresh={()=>setRevision(n=>n+1)} page={page} pageSize={25} hasNext={state.hasNext} onPageChange={navigate} virtualize={false}/>{detail&&<SmsDetail key={detail.id} row={detail} call={call} onClose={()=>setDetail(null)}/>}</>;
}
