import React,{useEffect,useState,useRef} from 'react';
import {Button,StatusBadge,LoadingState} from '../shared/ui';
import {useLocale} from '../shared/locale';
import {RefreshCw,ArrowRight} from 'lucide-react';
const base='/api/integration/admin';
export function IntegrationAdjustment({record,call,action,busy,onSaved}){
 const {t}=useLocale(),[kind,setKind]=useState('price'),[state,setState]=useState(null),[policy,setPolicy]=useState(null),[target,setTarget]=useState(''),[error,setError]=useState(''),[loading,setLoading]=useState(true),[revision,setRevision]=useState(0);
 const request=useRef(null);
 useEffect(()=>{
  const ctrl=new AbortController();setLoading(true);setState(null);setTarget('');setError('');request.current=null;
  const path=kind==='price'?'/api/catalog/integrations/products/'+record.product_id+'/price-state':'/api/inventory/integrations/products/'+record.product_id+'/stock-state';
  Promise.all([call(path,{signal:ctrl.signal}),call(base+'/connections/'+record.connection_id+'/policy',{signal:ctrl.signal})]).then(([s,p])=>{if(!ctrl.signal.aborted){setState(s);setPolicy(p);setTarget(String(kind==='price'?s.cents:s.on_hand));setLoading(false)}}).catch(e=>{if(!ctrl.signal.aborted){setError(e.message);setLoading(false)}});
  return()=>ctrl.abort();
 },[call,kind,record.product_id,record.connection_id,revision]);
 const value=Number(target),isPrice=kind==='price',old=isPrice?state?.cents:state?.on_hand;
 const valid=!!state&&/^\d+$/.test(target)&&Number.isSafeInteger(value)&&value>=(isPrice?1:0)&&value<=(isPrice?100000000000:1000000000);
 const owner=policy?.policy?.[kind];
 const blocked=!state||owner==='internal'||!valid||value===old||(isPrice?['archived','approved','in_review'].includes(state.status):Boolean(state.closed)||value<state.reserved);
 function submit(e){
  e.preventDefault();if(blocked||busy)return;
  if(!window.confirm(t('Confirm explicit adjustment? Current version will be checked again by the receiving service.')))return;
  action(async()=>{
   const body={external_id:record.external_id,expected_version:state.version,...(isPrice?{expected_cents:state.cents,new_cents:value,currency:state.currency}:{expected_on_hand:state.on_hand,new_on_hand:value})};
   const fingerprint=JSON.stringify([kind,body]);
   if(request.current?.fingerprint!==fingerprint)request.current={fingerprint,key:crypto.randomUUID()};
   await call(base+'/connections/'+record.connection_id+'/'+kind+'-requests',{method:'POST',headers:{'Idempotency-Key':request.current.key},body});
   onSaved(t('Adjustment queued'));
  });
 }
 return <form className="bw-integration-form" onSubmit={submit}>
 <div className="row"><Button variant={isPrice?'primary':'secondary'} disabled={busy} onClick={()=>setKind('price')}>{t('Price')}</Button><Button variant={!isPrice?'primary':'secondary'} disabled={busy} onClick={()=>setKind('stock')}>{t('Stock')}</Button><Button variant="secondary" disabled={busy||loading} onClick={()=>setRevision(n=>n+1)} title={t('Refresh')} aria-label={t('Refresh')}><RefreshCw size={16}/></Button></div>
 {loading?<LoadingState/>:error?<p role="alert" className="error">{error}</p>:state&&<>
 <div className="bw-integration-overview"><article><h3>{t('Current value')}</h3><strong>{isPrice?(state.cents/100).toFixed(2)+' '+state.currency:state.on_hand}</strong><span>{t('Version')}: {state.version}</span><StatusBadge status={isPrice?state.status:state.closed?'closed':'active'}/></article><article><h3>{t('Source of Truth')}</h3><strong>{owner}</strong><span>{t('Policy version')}: {policy.version}</span>{!isPrice&&<><span>{t('Reserved')}: {state.reserved}</span><span>{t('Available')}: {state.available}</span></>}</article></div>
 <label>{t(isPrice?'New price in minor units':'New physical stock')}<input type="number" step={1} min={isPrice?1:0} max={isPrice?100000000000:1000000000} required value={target} onChange={e=>setTarget(e.target.value)}/></label>
 {valid&&<p className="row">{t('Change')}: {old} <ArrowRight size={16}/> {value} {!isPrice&&value>=state.reserved&&<>· {t('New available')}: {value-state.reserved}</>}</p>}
 {owner==='internal'&&<p role="alert">{t('Internal ownership blocks external adjustments.')}</p>}{!isPrice&&valid&&value<state.reserved&&<p role="alert">{t('Target is below reserved quantity.')}</p>}
 <p className="muted">{t('Enter an explicitly verified external value. Stock means physical on-hand, not available stock. Remote movements are not automatically reconciled.')}</p>
 <Button type="submit" loading={busy} disabled={blocked}>{t('Submit adjustment')}</Button>
 </>}
 </form>
}
