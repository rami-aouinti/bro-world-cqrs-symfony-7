import React,{useEffect,useState} from 'react';
import {useLocale} from '../shared/locale';
import {Modal} from '../shared/components/Modal';
import {DataTable} from '../shared/components/DataTable';
import {formatDate,formatMinor} from './business-display.js';
import {Button} from '../shared/ui';
export function CustomerSegments({call,onClose}){
 const {t,locale}=useLocale(),[segment,setSegment]=useState('all'),[currency,setCurrency]=useState('EUR'),[days,setDays]=useState('90'),[minimum,setMinimum]=useState('500'),[page,setPage]=useState(1),[revision,setRevision]=useState(0),[data,setData]=useState(null),[error,setError]=useState(''),[loading,setLoading]=useState(true);
 const valid=Number.isInteger(Number(days))&&Number(days)>=1&&Number(days)<=3650&&Number.isSafeInteger(Math.round(Number(minimum)*100))&&Number(minimum)>=.01&&Number(minimum)<=10000000;
 useEffect(()=>{if(!valid){setLoading(false);setData(null);return}const c=new AbortController();setLoading(true);setError('');setData(null);
 const q=new URLSearchParams({segment,currency,days,minimum_minor:String(Math.round(Number(minimum)*100)),page:String(page),limit:'25'});
 call('/api/cart/admin/customer-segments?'+q,{signal:c.signal}).then(r=>{if(!c.signal.aborted){setData(r);setLoading(false)}}).catch(e=>{if(!c.signal.aborted){setError(e.message);setLoading(false)}});return()=>c.abort()
 },[call,segment,currency,days,minimum,page,revision,valid]);
 const rows=(data?.items||[]).map((r,i)=>({...r,key:(page-1)*25+i}));
 const change=setter=>e=>{setter(e.target.value);setPage(1)};
 return <Modal open wide title="Customer segments" onClose={onClose}><p>{t('Purchase history by currency. Gross paid amounts exclude refund adjustments. No customer identities are exposed.')}</p>
 <DataTable rows={rows} rowKey={r=>r.key} loading={loading} error={valid?error:t('Invalid segment criteria')} page={page} total={data?.total||0} pageSize={25} maxPage={200} onPageChange={setPage} onRefresh={()=>setRevision(v=>v+1)} toolbar={<><label>{t('Segment')}<select value={segment} onChange={change(setSegment)}>{[['all','All buyers'],['first_time','First-time buyers'],['returning','Returning buyers'],['vip','VIP customers'],['inactive','Inactive buyers']].map(([v,l])=><option key={v} value={v}>{t(l)}</option>)}</select></label><label>{t('Currency')}<select value={currency} onChange={change(setCurrency)}>{['EUR','USD','GBP'].map(v=><option key={v}>{v}</option>)}</select></label>{segment==='vip'&&<label>{t('Minimum gross spend')}<input type="number" min=".01" max="10000000" step=".01" value={minimum} onChange={change(setMinimum)}/></label>}{segment==='inactive'&&<label>{t('Inactive days')}<input type="number" min="1" max="3650" value={days} onChange={change(setDays)}/></label>}</>} columns={[{key:'order_count',title:'Paid orders'},{key:'gross_minor',title:'Gross spend',render:r=>formatMinor(r.gross_minor,currency,locale)},{key:'first_paid_at',title:'First purchase',render:r=>formatDate(r.first_paid_at,locale)},{key:'last_paid_at',title:'Last purchase',render:r=>formatDate(r.last_paid_at,locale)}]}/><div className="row"><Button variant="secondary" onClick={onClose}>{t('Fermer')}</Button></div></Modal>
}
