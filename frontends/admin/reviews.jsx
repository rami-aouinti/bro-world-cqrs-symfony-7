import React,{useState} from 'react';
import {DataTable} from '../shared/components/DataTable';
import {PageHeader,Button,StatusBadge} from '../shared/ui';
import {ProductReference} from './References';
import {useLocale} from '../shared/locale';
import {useResource} from '../shared/use-resource';
const base='/api/catalog/reviews/admin';
export function Reviews({call}){
 const {t}=useLocale();
 const [status,setStatus]=useState('pending'),[page,setPage]=useState(1),[error,setError]=useState(''),[notice,setNotice]=useState(''),[busy,setBusy]=useState(false);
 const d=useResource(call,base+'?'+new URLSearchParams({status,page}));
 const moderate=async(r,next)=>{
  if(busy)return;
  setBusy(true);setError('');setNotice('');
  try{
   await call(base+'/'+r.id,{method:'PUT',body:{status:next,updated_at:r.updated_at}});
   setNotice(next==='approved'?'Avis approuvé':'Avis rejeté');d.refresh();
  }catch(e){setError(e.message)}finally{setBusy(false)}
 };
 return <>
 {error&&<p role="alert" className="error">{t(error)}</p>}{notice&&<p role="status" className="notice">{t(notice)}</p>}
 <section className="card">
<PageHeader title="Modération des avis"/>
<DataTable tableId="admin-reviews" caption="Modération des avis" rows={d.data?.items||[]} rowKey={r=>r.id} loading={!d.data&&!d.error} error={d.error} onRefresh={busy?undefined:d.refresh} page={page} total={d.data?.total||0} pageSize={d.data?.limit||20} onPageChange={n=>{if(!busy)setPage(n)}} toolbar={<label>{t('Statut')}<select disabled={busy} value={status} onChange={e=>{setStatus(e.target.value);setPage(1);setError('');setNotice('')}}>{[['pending','En attente'],['approved','Approuvés'],['rejected','Rejetés'],['withdrawn','Retirés']].map(([v,n])=><option key={v} value={v}>{t(n)}</option>)}</select></label>} columns={[
 {key:'product',title:'Produit',hideable:false,render:r=><ProductReference call={call} id={r.product_id} name={r.product_name}/>},
 {key:'display_name',title:'Client'},
 {key:'rating',title:'Note',render:r=>r.rating+'/5'},
 {key:'comment',title:'Commentaire',render:r=><span style={{whiteSpace:'pre-wrap',overflowWrap:'anywhere'}}>{r.comment}</span>},
 {key:'updated_at',title:'Date',render:r=>r.updated_at+' UTC'},
 {key:'status',title:'Statut',render:r=><StatusBadge status={r.status}/>},
 {key:'actions',title:'Actions',hideable:false,render:r=>r.status!=='withdrawn'&&<div className="bw-catalog-row-actions"><Button disabled={busy||r.status==='approved'} onClick={()=>moderate(r,'approved')}>{t('Approuver')}</Button><Button variant="danger" disabled={busy||r.status==='rejected'} onClick={()=>moderate(r,'rejected')}>{t('Rejeter')}</Button></div>}
 ]}/></section></>
}
