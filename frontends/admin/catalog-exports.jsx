import React,{useEffect,useState,useRef} from 'react';
import {Download,RefreshCw,FileSpreadsheet} from 'lucide-react';
import {Modal} from '../shared/components/Modal';
import {Button,StatusBadge} from '../shared/ui';
import {useLocale} from '../shared/locale';
const endpoint='/api/catalog/exports';
export function CatalogExports({call,criteria,disabled}){
 const {t,locale}=useLocale();const [open,setOpen]=useState(false),[jobs,setJobs]=useState([]),[error,setError]=useState(''),[busy,setBusy]=useState(false),[revision,setRevision]=useState(0),[downloading,setDownloading]=useState('');
 const lock=useRef(false);
 useEffect(()=>{
  if(!open)return;
  const controller=new AbortController();let timer;
  async function poll(){
   try{const result=await call(endpoint,{signal:controller.signal});if(!controller.signal.aborted){setJobs(result.items||[]);setError('')}}catch(e){if(!controller.signal.aborted)setError(e.message)}
   finally{if(!controller.signal.aborted)timer=setTimeout(poll,3000)}
  }
  poll();return()=>{controller.abort();clearTimeout(timer)};
 },[open,revision,call]);
 async function create(){
  if(disabled||lock.current)return;lock.current=true;setBusy(true);setError('');
  try{await call(endpoint,{method:'POST',body:criteria});setRevision(v=>v+1)}catch(e){setError(e.message)}finally{lock.current=false;setBusy(false)}
 }
 async function download(id){
  if(downloading)return;setDownloading(id);setError('');
  try{const blob=await call(endpoint+'/'+encodeURIComponent(id)+'/download',{responseType:'blob'});
   if(blob.type.split(';')[0]!=='application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')throw new Error('Unexpected XLSX response');
   const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='catalog-'+id+'.xlsx';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
  }catch(e){setError(e.message)}finally{setDownloading('')}
 }
 return <><Button variant="secondary" onClick={()=>setOpen(true)}><FileSpreadsheet size={16} aria-hidden="true"/> {t('Export global')}</Button>
 <Modal open={open} onClose={()=>setOpen(false)} title="Export global"><p className="muted">{t('Export XLSX des résultats filtrés.')} · 50 000 / 8 MiB / 24 h</p><div className="bw-expression-controls"><Button disabled={busy||disabled||jobs.length>=5} onClick={create}>{t('Créer un export')}</Button><Button variant="secondary" aria-label={t('Actualiser')} onClick={()=>setRevision(v=>v+1)}><RefreshCw size={16}/></Button></div>{error&&<p role="alert" className="error">{t(error)}</p>}
 <div className="bw-export-history" aria-live="polite">{jobs.length===0&&<p className="muted">{t('Aucun résultat')}</p>}{jobs.map(job=><div className="bw-export-job" key={job.id}><div><strong>{new Intl.DateTimeFormat(locale,{dateStyle:'medium',timeStyle:'short'}).format(new Date(job.created_at.replace(' ','T')+'Z'))}</strong><small>{new Intl.NumberFormat(locale).format(Number(job.processed))} · {t('Produits')}</small></div><StatusBadge status={job.status}/>{job.status==='completed'&&<Button variant="secondary" disabled={!!downloading} onClick={()=>download(job.id)} aria-label={t('Télécharger')}><Download size={16}/></Button>}</div>)}</div></Modal></>;
}
