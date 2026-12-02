import React,{useState,useRef} from 'react';
import {useLocale} from '../shared/locale';
import {useResource} from '../shared/use-resource';
import {Button,LoadingState} from '../shared/ui';
import {DataTable} from '../shared/components/DataTable';
export function CreditNotes({call,invoice,fmt,date}){
 const {t}=useLocale(),[cursors,setCursors]=useState([null]),[amounts,setAmounts]=useState({}),[reason,setReason]=useState(''),[returnId,setReturnId]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState(''),[success,setSuccess]=useState(''),[pending,setPending]=useState(null);
 const lock=useRef(false),endpoint='/api/billing/admin/invoices/'+encodeURIComponent(invoice.id)+'/credit-notes',cursor=cursors.at(-1),d=useResource(call,endpoint+(cursor?'?'+new URLSearchParams({before:cursor}):''));
 const rows=d.data?.lines||[],lines=rows.filter(x=>Number(amounts[x.line])>0).map(x=>({line:x.line,net_minor:Number(amounts[x.line])}));
 const returnReference=returnId.trim();
 const valid=(!returnReference||/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(returnReference))&&reason.trim().length>0&&new TextEncoder().encode(reason.trim()).length<=240&&lines.length>0&&lines.every(x=>Number.isSafeInteger(x.net_minor)&&x.net_minor<=rows.find(row=>row.line===x.line).remaining_minor);
 async function submit(event) {
  event.preventDefault();
  if (lock.current || (!pending && !valid)) return;
  const request = pending || {
   path: returnReference
    ? endpoint.replace(/credit-notes$/, 'return-credits/') + encodeURIComponent(returnReference)
    : endpoint + '/' + crypto.randomUUID(),
   body: {reason: reason.trim(), lines}
  };
  if (!pending && !confirm(t('admin.credit.confirm'))) return;
  lock.current = true;
  setBusy(true);
  setError('');
  setSuccess('');
  setPending(request);
  try {
   const result = await call(request.path, {method: 'PUT', body: request.body});
   setPending(null);
   setAmounts({});
   setReason('');
   setReturnId('');
   setSuccess(result.number);
   setCursors([null]);
   d.refresh();
  } catch (error) {
   setError(error.message);
   if ([400, 404, 409, 413].includes(error.status)) {
    setPending(null);
    d.refresh();
   }
  } finally {
   lock.current = false;
   setBusy(false);
  }
 }
 return <section className="bw-credit-panel"><h3>{t('admin.credit.title')}</h3><p className="muted">{t('admin.credit.warning')}</p>{d.error?<p role="alert" className="error">{t(d.error)}</p>:!d.data?<LoadingState/>:<><form onSubmit={submit}><DataTable caption="admin.credit.title" rows={rows} rowKey={x=>x.line} columns={[{key:'description',title:'Description'},{key:'credited',title:'admin.credit.credited',render:x=>fmt(x.credited_minor,d.data.currency)},{key:'remaining',title:'admin.credit.remaining',render:x=>fmt(x.remaining_minor,d.data.currency)},{key:'amount',title:'admin.credit.minor',render:x=><input aria-label={t('admin.credit.minor')+' '+x.description} type="number" min="0" max={x.remaining_minor} step="1" disabled={busy||!!pending||!x.remaining_minor} value={amounts[x.line]??''} onChange={e=>setAmounts(old=>({...old,[x.line]:e.target.value}))}/>}]}/><label>{t('Motif obligatoire')}<textarea required maxLength={240} disabled={busy||!!pending} value={reason} onChange={e=>setReason(e.target.value)}/></label><label>{t('admin.credit.returnId')}<input maxLength={36} disabled={busy||!!pending} value={returnId} onChange={e=>setReturnId(e.target.value)}/></label>{pending&&<p className="notice">{t('admin.credit.retryNote')}</p>}{error&&<p className="error" role="alert">{t(error)}</p>}{success&&<p className="notice" role="status">{t('admin.credit.created')} {success}</p>}<Button type="submit" disabled={busy||(!valid&&!pending)}>{t(pending?'Réessayer':'admin.credit.issue')}</Button></form><h3>{t('admin.credit.history')}</h3><DataTable caption="admin.credit.history" rows={d.data.items} rowKey={x=>x.id} columns={[{key:'number',title:'Référence'},{key:'date',title:'Date',render:x=>date(x.issued_at)},{key:'reason',title:'Motif obligatoire',render:x=>x.snapshot.reason},{key:'total',title:'Total',render:x=>fmt(x.snapshot.gross_minor,x.snapshot.currency)}]}/><div className="bw-billing-pager">{cursors.length>1&&<Button variant="secondary" disabled={busy||!!pending} onClick={()=>setCursors(old=>old.slice(0,-1))}>{t('admin.billing.previous')}</Button>}{d.data.next_before&&<Button variant="secondary" disabled={busy||!!pending} onClick={()=>setCursors(old=>[...old,d.data.next_before])}>{t('invoice.older')}</Button>}</div></>}</section>
}
