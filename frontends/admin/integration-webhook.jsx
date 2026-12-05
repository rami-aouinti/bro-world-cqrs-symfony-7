import React,{useEffect,useState} from 'react';
import {Button,StatusBadge} from '../shared/ui';
import {DataTable} from '../shared/components/DataTable';
import {useLocale} from '../shared/locale';
import {Copy,RefreshCw,KeyRound,Eye,EyeOff} from 'lucide-react';
export function IntegrationWebhook({record,call,action,busy,onChanged}){
 const {t}=useLocale(),path='/api/integration/admin/connections/'+record.id+'/webhook';
 const [settings,setSettings]=useState(record),[enabled,setEnabled]=useState(Boolean(record.enabled)),[secret,setSecret]=useState(''),[visible,setVisible]=useState(false),[copied,setCopied]=useState(''),[copyError,setCopyError]=useState(''),[page,setPage]=useState(1),[revision,setRevision]=useState(0),[state,setState]=useState({loading:true,items:[],error:''});
 const endpoint=window.location.origin+'/api/integration/webhooks/'+record.id;
 useEffect(()=>{const ctrl=new AbortController();setState(s=>({...s,loading:true,error:''}));call(path+'/receipts?page='+page,{signal:ctrl.signal}).then(d=>{if(!ctrl.signal.aborted)setState({loading:false,items:d.items||[],error:''})}).catch(e=>{if(!ctrl.signal.aborted)setState({loading:false,items:[],error:e.message})});return()=>ctrl.abort()},[call,path,page,revision]);
 async function copy(value,kind){setCopyError('');try{await navigator.clipboard.writeText(value);setCopied(kind)}catch{setCopyError(t('Clipboard unavailable; select and copy manually.'))}}
 function save(rotate=false){if(rotate&&settings.configured&&!window.confirm(t('Rotate secret? Existing senders must be updated.')))return;action(async()=>{const result=await call(path,{method:'PUT',body:{enabled,rotate}});setSettings({configured:result.configured,enabled:result.enabled,updated_at:result.updated_at});setSecret(result.secret||'');setVisible(false);setCopied('');onChanged();setRevision(n=>n+1)})}
 return <div className="bw-integration-form">
 <p className="muted">{t('Signed catalog.changed events trigger staging only. Both the connection and webhook must be enabled.')}</p>
 <div className="row"><StatusBadge status={settings.enabled?'active':'inactive'}/><span>{t(settings.configured?'Configured':'Not configured')}</span></div>
 <label>{t('Webhook endpoint')}<div className="row"><input readOnly value={endpoint}/><Button variant="secondary" title={t('Copy endpoint')} aria-label={t('Copy endpoint')} onClick={()=>copy(endpoint,'endpoint')}><Copy size={16}/></Button></div></label>
 <label><input type="checkbox" checked={enabled} onChange={e=>setEnabled(e.target.checked)}/>{t('Enabled')}</label>
 <div className="row"><Button loading={busy} onClick={()=>save(false)}>{t('Save')}</Button>{settings.configured&&<Button variant="secondary" disabled={busy} onClick={()=>save(true)}><KeyRound size={16}/>{t('Rotate secret')}</Button>}</div>
 {secret&&<section className="bw-integration-secret"><strong>{t('Copy this secret now. It cannot be retrieved again.')}</strong><div className="row"><input type={visible?'text':'password'} readOnly value={secret} autoComplete="off"/><Button variant="secondary" title={t('Show or hide secret')} aria-label={t('Show or hide secret')} onClick={()=>setVisible(v=>!v)}>{visible?<EyeOff size={16}/>:<Eye size={16}/>}</Button><Button variant="secondary" title={t('Copy secret')} aria-label={t('Copy secret')} onClick={()=>copy(secret,'secret')}><Copy size={16}/></Button></div><Button variant="secondary" onClick={()=>{setSecret('');setVisible(false);setCopied('')}}>{t('Hide permanently')}</Button></section>}
 {copied&&<p role="status">{t('Copied')}</p>}{copyError&&<p role="alert">{copyError}</p>}
 <details><summary>{t('Signing protocol')}</summary><p>X-Webhook-Timestamp: Unix seconds (±300s)</p><p>X-Webhook-Signature: sha256=HMAC-SHA256(secret, timestamp + "." + raw body)</p><pre className="bw-integration-json">{JSON.stringify({event_id:'unique-event-id',type:'catalog.changed'},null,2)}</pre></details>
 <h3>{t('Webhook receipts')}</h3>
 <DataTable tableId="integration-webhook-receipts" caption={t('Webhook receipts')} columns={[{key:'event_id',title:t('Event ID')},{key:'received_at',title:t('Received at (UTC)')},{key:'status',title:t('Receipt status'),render:r=><StatusBadge status={r.status}/>},{key:'job_status',title:t('Job status'),render:r=>r.job_status?<StatusBadge status={r.job_status}/>: '—'},{key:'job_id',title:t('Job ID'),render:r=>r.job_id?<span title={r.job_id}>{r.job_id.slice(0,8)}…</span>:'—'}]} rows={state.items} rowKey={r=>r.event_id} loading={state.loading} error={state.error} onRefresh={()=>setRevision(n=>n+1)} page={page} pageSize={50} hasNext={state.items.length===50} onPageChange={setPage}/>
 </div>
}
