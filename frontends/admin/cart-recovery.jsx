import React,{useEffect,useState} from 'react';
import {Modal} from '../shared/components/Modal';
import {useLocale} from '../shared/locale';
import {Button,StatusBadge} from '../shared/ui';
export function CartRecovery({call,onClose}){
 const {t}=useLocale(),[data,setData]=useState(null),[error,setError]=useState(''),[revision,setRevision]=useState(0);
 useEffect(()=>{const c=new AbortController();call('/api/cart/admin/recovery',{signal:c.signal}).then(r=>{if(!c.signal.aborted){setData(r);setError('')}}).catch(e=>{if(!c.signal.aborted)setError(e.message)});return()=>c.abort()},[call,revision]);
 return <Modal open wide title="Abandoned cart recovery" onClose={onClose}>{error&&<p role="alert">{error}</p>}{data&&<><p>{t('Automatic reminders')} · <StatusBadge status={data.enabled?'active':'disabled'}/></p><div className="row"><strong>{data.consents} {t('Consenting customers')}</strong><span>{data.delay_minutes} {t('minutes of inactivity')}</span></div><div className="tablewrap"><table><thead><tr><th>{t('Status')}</th><th>{t('Total')}</th></tr></thead><tbody>{data.deliveries.map(r=><tr key={r.status}><td><StatusBadge status={r.status}/></td><td>{r.total}</td></tr>)}</tbody></table></div></>}<Button variant="secondary" onClick={()=>setRevision(v=>v+1)}>{t('Refresh')}</Button></Modal>
}
