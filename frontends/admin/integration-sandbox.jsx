import React,{useEffect,useState} from 'react';
import {Button,LoadingState} from '../shared/ui';
import {DataTable} from '../shared/components/DataTable';
import {useLocale} from '../shared/locale';
const base='/api/integration/admin/sandbox';
const kinds=['shopware','sylius','akeneo','pimcore','odoo','sap'];
export function SandboxManager({call,action,busy,revision}){
 const {t}=useLocale();
 const [data,setData]=useState(null),[faults,setFaults]=useState([]),[error,setError]=useState(''),[selected,setSelected]=useState(null),[kind,setKind]=useState('shopware'),[scenario,setScenario]=useState('401'),[count,setCount]=useState(1),[local,setLocal]=useState(0);
 useEffect(()=>{const ctrl=new AbortController();setError('');Promise.all([call(base+'/products',{signal:ctrl.signal}),call(base+'/faults',{signal:ctrl.signal})]).then(([p,f])=>{if(!ctrl.signal.aborted){setData(p.items||[]);setFaults(f.items||[])}}).catch(e=>{if(!ctrl.signal.aborted)setError(e.message)});return()=>ctrl.abort()},[call,revision,local]);
 const reload=()=>setLocal(n=>n+1);
 const update=e=>{e.preventDefault();action(async()=>{await call(base+'/update',{method:'POST',body:{id:selected.id,stock:Number(selected.stock),cents:Number(selected.cents)}});setSelected(null);reload()})};
 const fault=e=>{e.preventDefault();action(async()=>{await call(base+'/faults',{method:'POST',body:{kind,scenario,count:Number(count)}});reload()})};
 return <section className="bw-integration-form"><h2>{t('Integration Sandbox')}</h2><p>{t('Synthetic data only. Changes affect all simulated systems.')}</p>
 {error?<p role="alert">{error}</p>:data===null?<LoadingState/>:<><div className="bw-integration-metrics"><article><span>{t('Products')}</span><strong>{data.length}</strong></article><article><span>{t('Connectors')}</span><strong>6</strong></article><article><span>{t('Active faults')}</span><strong>{faults.length}</strong></article></div>
 <DataTable tableId="sandbox-products" caption={t('Products')} rows={data} rowKey={r=>r.id} columns={[{key:'id',title:'ID'},{key:'name',title:t('Name')},{key:'stock',title:t('Stock')},{key:'cents',title:t('Price in minor units')},{key:'actions',title:t('Actions'),render:r=><Button variant="secondary" onClick={()=>setSelected({...r})}>{t('Edit')}</Button>}]} />
 {selected&&<form onSubmit={update}><h3>{selected.name}</h3><label>{t('Stock')}<input type="number" min="0" max="1000000" step="1" required value={selected.stock} onChange={e=>setSelected(s=>({...s,stock:e.target.value}))}/></label><label>{t('Price in minor units')}<input type="number" min="1" max="100000000" step="1" required value={selected.cents} onChange={e=>setSelected(s=>({...s,cents:e.target.value}))}/></label><Button type="submit" disabled={busy}>{t('Save')}</Button></form>}
 <form onSubmit={fault}><h3>{t('Fault injection')}</h3><label>{t('Connector')}<select value={kind} onChange={e=>{setKind(e.target.value);setScenario('401')}}>{kinds.map(k=><option key={k}>{k}</option>)}</select></label><label>{t('Scenario')}<select value={scenario} onChange={e=>setScenario(e.target.value)}>{['401','403','429','500','503','timeout','malformed','none',...(kind==='pimcore'?['graphql_error']:[])].map(v=><option key={v}>{v}</option>)}</select></label><label>{t('Count')}<input type="number" min="0" max="10" step="1" required value={count} onChange={e=>setCount(e.target.value)}/></label><Button type="submit" disabled={busy}>{t('Apply')}</Button></form>
 {faults.map(f=><p key={f.kind}>{f.kind}: {f.scenario} ({f.remaining})</p>)}</>}
 </section>
}
