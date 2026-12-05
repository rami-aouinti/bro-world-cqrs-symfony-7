import React,{useEffect,useState,useRef} from 'react';
import {useSearchParams} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {PageHeader,Button,StatusBadge,LoadingState} from '../shared/ui';
import {DataTable} from '../shared/components/DataTable';
import {RefreshCw,Plus,Plug,Package,Activity,Clock,Eye,Play,Pencil,Settings2,RotateCcw,ArrowDownToLine,Network,Layers,CheckCircle,KeyRound,Webhook} from 'lucide-react';
import './integration-center.css';
import {IntegrationMapping} from './integration-mapping';
import {IntegrationWebhook} from './integration-webhook';
const base='/api/integration/admin';
const fields=['name','description','price','stock','categories','images','attributes','promotions'];
const operations=['connection.probe','products.preview','products.stage','products.delta'];
const tabs=['overview','connectors','connections','jobs','imports','reconciliation','schedules'];
const supported=['shopware','sylius','akeneo','odoo','sap'];
const rows=x=>x?.items||[];
const sum=(items,key,value)=>(items||[]).filter(r=>value===undefined||String(r[key])===String(value)).reduce((n,r)=>n+Number(r.total||0),0);
const short=id=>id?String(id).slice(0,8)+'…':'—';
const date=v=>v?String(v).replace('T',' ').slice(0,19):'—';
const fresh=()=>crypto.randomUUID();
function Action({icon:Icon,label,onClick,disabled}){return <Button variant="secondary" className="bw-admin-action" title={label} aria-label={label} onClick={onClick} disabled={disabled}><Icon size={17} aria-hidden="true"/></Button>}
function Dialog({title,onClose,children}){
 const ref=useRef(null);
 useEffect(()=>{const el=ref.current;el.showModal();return()=>{if(el.open)el.close()}},[]);
 return <dialog ref={ref} className="bw-integration-dialog" onCancel={e=>{e.preventDefault();onClose()}}><header><h2>{title}</h2><Button variant="secondary" onClick={onClose} aria-label="Close">×</Button></header>{children}</dialog>;
}
export function IntegrationCenter({call}){
 const {t}=useLocale();
 const [params,setParams]=useSearchParams();
 const tab=tabs.includes(params.get('tab'))?params.get('tab'):'overview';
 const [page,setPage]=useState(1),[revision,refresh]=useState(0),[state,setState]=useState({loading:true,data:null,error:''});
 const [dialog,setDialog]=useState(null),[busy,setBusy]=useState(false),[notice,setNotice]=useState(''),[error,setError]=useState('');
 const lock=useRef(false);
 const reload=()=>refresh(n=>n+1);
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true,data:null,error:''});
  const path=tab==='overview'?'/overview':tab==='connectors'?'/connectors':tab==='connections'?'/connections':tab==='jobs'?'/jobs':tab==='schedules'?'/schedules':tab==='imports'?'/imports?page='+page:'/reconciliation?page='+page;
  call(base+path,{signal:controller.signal}).then(data=>{if(!controller.signal.aborted)setState({loading:false,data,error:''})}).catch(e=>{if(!controller.signal.aborted)setState({loading:false,data:null,error:e.message})});
  return()=>controller.abort();
 },[call,tab,page,revision]);
 function navigate(next){setPage(1);setParams({tab:next});setNotice('');setError('')}
 async function action(fn){if(lock.current)return;lock.current=true;setBusy(true);setError('');setNotice('');try{await fn()}catch(e){setError(e.message)}finally{lock.current=false;setBusy(false)}}
 function open(type,record={}){setError('');setNotice('');setDialog({type,record})}
 const connectionName=r=>r.name||short(r.connection_id);
 const col=(key,title,render)=>({key,title:t(title),render:render|| (r=>r[key]??'—')});
 const status=col('status','Status',r=><StatusBadge status={r.status}/>);
 const idcol=(key,title)=>col(key,title,r=><span title={r[key]}>{short(r[key])}</span>);
 const actions=render=>({key:'actions',title:t('Actions'),hideable:false,render});
 const cols=tab==='connections'?[col('name','Name'),col('connector','Connector'),col('endpoint','Endpoint'),col('enabled','Status',r=><StatusBadge status={Number(r.enabled)?'active':'inactive'}/>),actions(r=><div className="row"><Action icon={Plug} label={t('Test connection')} disabled={busy} onClick={()=>action(async()=>{await call(base+'/connections/'+r.id+'/test',{method:'POST'});setNotice(t('Connection successful'))})}/><Action icon={Pencil} label={t('Edit connection')} disabled={busy} onClick={()=>open('settings',r)}/><Action icon={KeyRound} label={t('Rotate credentials')} disabled={busy} onClick={()=>open('credentials',r)}/><Action icon={Settings2} label={t('Ownership policy')} disabled={busy} onClick={()=>action(async()=>{const p=await call(base+'/connections/'+r.id+'/policy');open('policy',{...p,id:r.id})})}/><Action icon={Play} label={t('Run synchronization')} disabled={busy} onClick={()=>open('run',r)}/><Action icon={Network} label={t('Visual mapping')} disabled={busy} onClick={()=>action(async()=>open('mapping',{...await call(base+'/connections/'+r.id+'/mapping'),id:r.id}))}/><Action icon={Webhook} label={t('Webhook manager')} disabled={busy} onClick={()=>action(async()=>open('webhook',{...await call(base+'/connections/'+r.id+'/webhook'),id:r.id}))}/><Action icon={Clock} label={t('Schedule')} disabled={busy} onClick={()=>action(async()=>{const result=await call(base+'/schedules');const schedule=rows(result).find(v=>v.connection_id===r.id);open('schedule',{...r,...schedule,id:r.id,connection_enabled:r.enabled,enabled:schedule?.enabled??0})})}/></div>)]:
 tab==='jobs'?[col('operation','Operation'),idcol('connection_id','Connection'),status,col('attempts','Attempts'),col('created_at','Created at',r=>date(r.created_at)),actions(r=><div className="row"><Action icon={Eye} label={t('Details')} disabled={busy} onClick={()=>action(async()=>open('job',await call(base+'/jobs/'+r.id)))}/>{r.status==='failed'&&<Action icon={RotateCcw} label={t('Replay job')} disabled={busy} onClick={()=>action(async()=>{await call(base+'/jobs/'+r.id+'/replay',{method:'POST'});reload();setNotice(t('Job queued'))})}/>}</div>)]:
 tab==='schedules'?[col('name','Name'),col('operation','Operation'),col('interval_minutes','Interval (minutes)'),col('enabled','Status',r=><StatusBadge status={Number(r.enabled)?'active':'inactive'}/>),col('next_run_at','Next run (UTC)',r=>date(r.next_run_at)),col('last_error','Last error'),actions(r=><Action icon={Pencil} label={t('Schedule')} disabled={busy} onClick={()=>open('schedule',{...r,id:r.connection_id})}/>)]:
 tab==='imports'?[idcol('event_id','Request'),idcol('external_id','External ID'),status,idcol('product_id','Product'),col('rejection_reason','Reason'),col('confirmed_at','Confirmed at',r=>date(r.confirmed_at)),actions(r=><Action icon={Eye} label={t('Details')} onClick={()=>open('record',r)}/>)]:
 [idcol('event_id','Request'),idcol('external_id','External ID'),col('published_at','Published at',r=>date(r.published_at)),col('age_seconds','Age (seconds)'),actions(r=><Action icon={Eye} label={t('Details')} onClick={()=>open('record',r)}/>)] ;
 const data=state.data;
 const metrics=[['Active connections',sum(data?.connections,'enabled',1),Plug],['Running jobs',sum(data?.jobs,'status','running'),Activity],['Imported products',sum(data?.imports,'status','imported'),Package],['Overdue confirmations',data?.overdue_imports??0,Clock],['Pending webhook receipts',data?.webhook_pending??0,Webhook],['Linked webhook receipts',data?.webhook_queued??0,CheckCircle]];
 return <section className="card bw-integration">
  <PageHeader eyebrow="ENTERPRISE" title="Integration Center" description="Connect external systems, synchronize catalogs and monitor imports." actions={<><Action icon={RefreshCw} label={t('Refresh')} onClick={reload}/><Button onClick={()=>open('create')}><Plus size={16}/>{t('Add connection')}</Button></>}/>
  <nav className="bw-integration-tabs" aria-label={t('Integration Center')}>{tabs.map(v=><button type="button" className="secondary" key={v} aria-current={tab===v?'page':undefined} onClick={()=>navigate(v)}>{t(v[0].toUpperCase()+v.slice(1))}</button>)}</nav>
  {notice&&<p role="status" className="bw-integration-notice">{notice}</p>}{error&&<p role="alert" className="error">{error}</p>}
  {tab==='overview'||tab==='connectors'?(state.loading?<LoadingState/>:state.error?<p role="alert" className="error">{state.error}</p>:tab==='overview'?<><div className="bw-integration-metrics">{metrics.map(([label,value,Icon])=><article key={label}><Icon size={22}/><span>{t(label)}</span><strong>{value}</strong></article>)}</div><div className="bw-integration-overview"><article><h2>{t('Synchronization jobs')}</h2>{(data?.jobs||[]).map(r=><p key={r.status}><StatusBadge status={r.status}/><strong>{r.total}</strong></p>)}</article><article><h2>{t('Import pipeline')}</h2>{(data?.imports||[]).map(r=><p key={r.status}><StatusBadge status={r.status}/><strong>{r.total}</strong></p>)}<p>{t('Pending events')} <strong>{data?.pending_events??0}</strong></p></article></div></>:<div className="bw-integration-market">{rows(data).map(r=><article key={r.id}><Network size={26}/><h2>{r.name}</h2><span>{r.category.toUpperCase()}</span><StatusBadge status={r.status==='available'?'active':'planned'} label={r.status==='available'?'Read adapter available':'Planned'}/>{r.status==='available'&&supported.includes(r.id)&&<Button onClick={()=>open('create',{connector:r.id})}><Plus size={16}/>{t('Connect')}</Button>}</article>)}</div>):
  <DataTable key={tab} tableId={'integration-'+tab} caption={t(tab)} columns={cols} rows={rows(data)} rowKey={r=>r.id||r.event_id||r.connection_id} loading={state.loading} error={state.error} onRefresh={reload} {...(['imports','reconciliation'].includes(tab)?{page,pageSize:50,hasNext:rows(data).length===50,onPageChange:setPage}:{})}/>}
  {dialog&&<IntegrationDialog key={dialog.type+String(dialog.record.id||'')} dialog={dialog} call={call} busy={busy} error={error} action={action} onClose={()=>{if(!busy)setDialog(null)}} onSaved={message=>{setDialog(null);reload();setNotice(message)}}/>}
 </section>
}
function IntegrationDialog({dialog,call,busy,error,action,onClose,onSaved}){
 const {t}=useLocale();const {type,record:r}=dialog;
 const [form,setForm]=useState(()=>type==='create'?{connector:r.connector||'shopware',name:'',endpoint:'',client_id:'',client_secret:'',access_token:'',database:''}:type==='credentials'?{client_id:'',client_secret:'',access_token:''}:type==='settings'?{name:r.name,enabled:Boolean(Number(r.enabled))}:type==='policy'?{...r.policy}:type==='run'?{operation:'connection.probe'}:type==='schedule'?{operation:r.operation||'products.stage',interval_minutes:String(r.interval_minutes||360),enabled:Boolean(Number(r.enabled))}:{});
 const [key]=useState(fresh);
 const [batch,setBatch]=useState([]),[batchValues,setBatchValues]=useState({}),[batchResults,setBatchResults]=useState(null);
 const [products,setProducts]=useState(null),[page,setPage]=useState(1),[baseline,setBaseline]=useState(''),[comparison,setComparison]=useState(null),[selected,setSelected]=useState(null),[price,setPrice]=useState(''),[currency,setCurrency]=useState('EUR'),[description,setDescription]=useState(''),[local,setLocal]=useState('');
 const update=(k,v)=>setForm(s=>({...s,[k]:v}));
 const input=(k,label,kind='text')=><label>{t(label)}<input required type={kind} value={form[k]??''} autoComplete={kind==='password'?'new-password':'off'} onChange={e=>update(k,e.target.value)}/></label>;
 function submit(e){e.preventDefault();action(async()=>{
  if(type==='create')await call(base+'/connections',{method:'POST',body:{name:form.name,endpoint:form.endpoint,connector:form.connector,credentials:form.connector==='shopware'?{client_id:form.client_id,client_secret:form.client_secret}:{access_token:form.access_token,...(form.connector==='odoo'?{database:form.database}:{})}}});
  if(type==='credentials')await call(base+'/connections/'+r.id+'/credentials',{method:'PUT',body:r.connector==='shopware'?{client_id:form.client_id,client_secret:form.client_secret}:{access_token:form.access_token}});
  if(type==='settings')await call(base+'/connections/'+r.id+'/settings',{method:'PATCH',body:form});
  if(type==='policy')await call(base+'/connections/'+r.id+'/policy',{method:'PUT',body:{policy:form,version:r.version}});
  if(type==='run')await call(base+'/jobs',{method:'POST',headers:{'Idempotency-Key':key},body:{connection_id:r.id,operation:form.operation}});
  if(type==='schedule')await call(base+'/connections/'+r.id+'/schedule',{method:'PUT',body:{...form,interval_minutes:Number(form.interval_minutes)}});
  setForm({});onSaved(t(type==='run'?'Job queued':'Saved'));
 })}
 const loadProducts=n=>action(async()=>{setProducts(await call(base+'/jobs/'+r.id+'/staged-products?page='+n));setPage(n);setSelected(null);setBatch([]);setBatchValues({});setBatchResults(null);setLocal('')});
 const compare=()=>action(async()=>{setComparison(await call(base+'/jobs/'+r.id+'/comparison?baseline='+encodeURIComponent(baseline)+'&page=1'))});
 function importProduct(e){e.preventDefault();action(async()=>{if(!/^\d+$/.test(price)||!Number.isSafeInteger(Number(price))||Number(price)<=0)throw new Error('Positive integer minor units required');const result=await call(base+'/jobs/'+r.id+'/staged-products/'+selected.external_id+'/import',{method:'POST',body:{cents:Number(price),currency,description}});setLocal(t('Import status')+': '+result.status);setSelected(null)})}
 function submitBatch(e){e.preventDefault();action(async()=>{const items=batch.map(id=>{const v=batchValues[id]||{};if(!/^\\d+$/.test(v.cents||'')||!Number.isSafeInteger(Number(v.cents))||Number(v.cents)<=0||!v.description?.trim())throw new Error('Each product needs a positive price and description');return {external_id:id,cents:Number(v.cents),currency:v.currency||'EUR',description:v.description}});setBatchResults(await call(base+'/jobs/'+r.id+'/imports',{method:'POST',body:{items}}))})}
 function batchField(id,key,value){setBatchValues(prev=>({...prev,[id]:{...prev[id],[key]:value}}))}
 return <Dialog title={t(({webhook:'Webhook manager',mapping:'Visual mapping',create:'Add connection',credentials:'Rotate credentials',settings:'Edit connection',policy:'Ownership policy',run:'Run synchronization',schedule:'Schedule',job:'Job details',record:'Details'})[type])} onClose={onClose}>
 {error&&<p role="alert" className="error">{error}</p>}
 {type==='webhook'?<IntegrationWebhook record={r} call={call} action={action} busy={busy} onChanged={()=>{}}/>:type==='mapping'?<IntegrationMapping record={r} call={call} action={action} busy={busy} onSaved={onSaved}/>:['create','credentials','settings','policy','run','schedule'].includes(type)?<form className="bw-integration-form" onSubmit={submit}>
 {type==='create'&&<><label>{t('Connector')}<select value={form.connector} onChange={e=>setForm(f=>({...f,connector:e.target.value,client_id:'',client_secret:'',access_token:'',database:''}))}>{supported.map(v=><option key={v}>{v}</option>)}</select></label>{input('name','Name')}{input('endpoint','HTTPS endpoint','url')}{form.connector==='shopware'?<>{input('client_id','Client ID')}{input('client_secret','Client secret','password')}</>:input('access_token','Access token','password')}{form.connector==='odoo'&&input('database','Database')}<p className="muted">{t('Host must be allowed on the server. Access tokens must be renewed externally.')}</p></>}
 {type==='credentials'&&<>{r.connector==='shopware'?<>{input('client_id','Client ID')}{input('client_secret','Client secret','password')}</>:input('access_token','Access token','password')}<p className="muted">{t('New credentials are tested before replacing existing credentials. No active jobs allowed.')}</p></>}
 {type==='settings'&&<>{input('name','Name')}<label className="row"><input type="checkbox" checked={form.enabled} onChange={e=>update('enabled',e.target.checked)}/>{t('Enabled')}</label></>}
 {type==='policy'&&<><p className="muted">{t('Advisory settings; automatic updates are not enabled.')}</p>{fields.map(k=><label key={k}>{t(k)}<select value={form[k]} onChange={e=>update(k,e.target.value)}>{['manual','internal','external'].map(v=><option key={v} value={v}>{t(v)}</option>)}</select></label>)}</>}
 {type==='run'&&<label>{t('Operation')}<select value={form.operation} onChange={e=>update('operation',e.target.value)}>{operations.filter(v=>v!=='products.delta'||r.connector==='shopware').map(v=><option key={v} value={v}>{v}</option>)}</select></label>}
 {type==='schedule'&&<><label>{t('Operation')}<select value={form.operation} onChange={e=>update('operation',e.target.value)}>{['products.stage',...(r.connector==='shopware'?['products.delta']:[])].map(v=><option key={v}>{v}</option>)}</select></label><label>{t('Interval (minutes)')}<input type="number" required min={15} max={10080} step={1} value={form.interval_minutes} onChange={e=>update('interval_minutes',e.target.value)}/></label><label><input type="checkbox" checked={form.enabled} onChange={e=>update('enabled',e.target.checked)}/>{t('Enabled')}</label><p className="muted">{t('Automatic staging only. Import requires manual approval.')}</p></>}
 <Button type="submit" loading={busy}>{t('Save')}</Button></form>:<>
 <dl className="bw-integration-details">{Object.entries(r).filter(([k,v])=>v===null||typeof v!=='object').map(([k,v])=><React.Fragment key={k}><dt>{t(k.replaceAll('_',' '))}</dt><dd>{v==null?'—':String(v)}</dd></React.Fragment>)}</dl>
 {type==='job'&&r.result&&<pre className="bw-integration-json">{JSON.stringify(r.result,null,2)}</pre>}
 {type==='job'&&['products.stage','products.delta'].includes(r.operation)&&<><Button variant="secondary" disabled={busy} onClick={()=>loadProducts(1)}><Layers size={16}/>{t('Staged products')}</Button>
 {products&&<><p>{t('Valid')}: {products.summary?.valid??0} · {t('Invalid')}: {products.summary?.invalid??0}</p><DataTable tableId="integration-staged" caption={t('Staged products')} columns={[{key:'sku',title:'SKU'},{key:'name',title:t('Name')},{key:'stock',title:t('Stock')},{key:'actions',title:t('Actions'),render:p=><Action icon={ArrowDownToLine} label={t('Import draft')} disabled={busy||r.status!=='succeeded'} onClick={()=>{setSelected(p);setPrice('');setDescription('');setLocal('')}}/>}]} rows={rows(products)} rowKey={p=>p.external_id} selectable={r.status==='succeeded'} onSelectionChange={setBatch} page={page} pageSize={50} total={products.summary?.valid??0} onPageChange={loadProducts}/></>}
 {batch.length>0&&<form className="bw-integration-form" onSubmit={submitBatch}><h3>{t('Bulk draft import')} ({batch.length})</h3>{batch.map(id=>{const product=rows(products).find(p=>p.external_id===id);const v=batchValues[id]||{};return <fieldset key={id}><legend>{product?.name||product?.sku||id}</legend><label>{t('Price in minor units')}<input required inputMode="numeric" pattern="[0-9]+" value={v.cents||''} onChange={e=>batchField(id,'cents',e.target.value)}/></label><label>{t('Currency')}<select value={v.currency||'EUR'} onChange={e=>batchField(id,'currency',e.target.value)}>{['EUR','USD','GBP'].map(c=><option key={c}>{c}</option>)}</select></label><label>{t('Description')}<textarea required maxLength={4000} value={v.description||''} onChange={e=>batchField(id,'description',e.target.value)}/></label></fieldset>})}<Button type="submit" loading={busy}>{t('Submit batch')}</Button></form>}{batchResults&&<div role="status">{rows(batchResults).map((v,index)=><p key={index}>{rows(products).find(p=>p.external_id===v.external_id)?.sku||short(v.external_id)} — <StatusBadge status={v.status}/> {v.error||''}</p>)}</div>}
 {selected&&<form className="bw-integration-form" onSubmit={importProduct}><h3>{selected.name||selected.sku}</h3><label>{t('Price in minor units')}<input required inputMode="numeric" pattern="[0-9]+" value={price} onChange={e=>setPrice(e.target.value)}/></label><label>{t('Currency')}<select value={currency} onChange={e=>setCurrency(e.target.value)}>{['EUR','USD','GBP'].map(v=><option key={v}>{v}</option>)}</select></label><label>{t('Description')}<textarea required maxLength={4000} value={description} onChange={e=>setDescription(e.target.value)}/></label><Button type="submit" loading={busy}>{t('Import draft')}</Button></form>}{local&&<p role="status">{local}</p>}
 {r.operation==='products.stage'&&r.status==='succeeded'&&<div className="bw-integration-form"><label>{t('Baseline job ID')}<input value={baseline} onChange={e=>setBaseline(e.target.value)}/></label><Button variant="secondary" disabled={busy||!baseline} onClick={compare}>{t('Compare snapshots')}</Button>{comparison&&<pre className="bw-integration-json">{JSON.stringify(comparison,null,2)}</pre>}</div>}</>}
 </>}
 </Dialog>
}
