import React,{useEffect,useState} from 'react';
import {useParams} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {PageHeader,Button,StatusBadge} from '../shared/ui';
import {DataTable} from '../shared/components/DataTable';
import {modules,transitions,endpoint} from './enterprise-model.js';

export function EnterpriseAdmin({call}){
 const {service}=useParams();
 return modules[service]?<EnterprisePage key={service} service={service} call={call}/>:<p>Unknown module</p>;
}
function EnterprisePage({service,call}){
 const {t}=useLocale();
 const [page,setPage]=useState(1),[revision,setRevision]=useState(0),[state,setState]=useState({loading:true,data:null,error:''});
 const [selected,setSelected]=useState(null),[next,setNext]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const path=endpoint(service);
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true,data:null,error:''});
  call(path+'?page='+page,{signal:controller.signal}).then(data=>{if(!controller.signal.aborted)setState({loading:false,data,error:''})}).catch(e=>{if(!controller.signal.aborted)setState({loading:false,data:null,error:e.message})});
  return ()=>controller.abort();
 },[call,path,page,revision]);
 async function change(){
  if(!selected||!next||busy)return;
  setBusy(true);setError('');
  try{const row=await call(path+'/'+selected.id+'/status',{method:'PATCH',body:{version:selected.version,status:next}});setSelected(row);setNext('');setRevision(v=>v+1)}
  catch(e){setError(e.message)}
  finally{setBusy(false)}
 }
 const cols=[
  {key:'id',title:t('ID'),render:r=><code>{r.id}</code>},
  {key:'summary',title:t('Details'),render:r=>r.data?.name||r.data?.subject||r.data?.reason||r.data?.customer_id||r.data?.supplier_id||r.data?.product_id||'—'},
  {key:'status',title:t('Statut'),render:r=><StatusBadge status={r.status}/>},
  {key:'version',title:t('version')},
  {key:'updated_at',title:t('Date')},
  {key:'action',title:t('Actions'),render:r=><Button variant="secondary" disabled={busy} onClick={()=>{setSelected(r);setNext('');setError('')}}>{t('Details')}</Button>}
 ];
 return <><PageHeader eyebrow="ENTERPRISE" title={t(modules[service].label)} description={t('Administrative records and status workflows')}/>
 <section className="card"><DataTable tableId={'enterprise-'+service} caption={modules[service].label} columns={cols} rows={state.data?.items||[]} rowKey={r=>r.id} loading={state.loading} error={state.error} onRefresh={()=>setRevision(v=>v+1)} page={page} total={state.data?.total||0} pageSize={50} onPageChange={setPage}/></section>
 {selected&&<section className="card"><h2>{t('Details')}</h2><code>{selected.id}</code><p><StatusBadge status={selected.status}/> · {t('version')} {selected.version}</p><dl>{Object.entries(selected.data||{}).map(([k,v])=><React.Fragment key={k}><dt>{t(k)}</dt><dd>{typeof v==='object'?<pre>{JSON.stringify(v,null,2)}</pre>:String(v)}</dd></React.Fragment>)}</dl>
 <div className="row"><select aria-label={t('Statut')} value={next} disabled={busy} onChange={e=>setNext(e.target.value)}><option value="">{t('Statut')}</option>{(transitions[service][selected.status]||[]).map(s=><option key={s} value={s}>{t(s)}</option>)}</select><Button disabled={!next||busy} onClick={change}>{t('Enregistrer')}</Button><Button variant="secondary" disabled={busy} onClick={()=>setSelected(null)}>{t('Fermer')}</Button></div>{error&&<p role="alert" className="error">{error}</p>}</section>}
 </>;
}
