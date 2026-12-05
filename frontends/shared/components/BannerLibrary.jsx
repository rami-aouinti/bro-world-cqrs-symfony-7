import React,{useState,useRef,useEffect} from 'react';
import {useLocale} from '../locale';
export function BannerLibrary({call,onSelect,disabled=false}){
 const {t}=useLocale(),[page,setPage]=useState(1),[data,setData]=useState(null),[error,setError]=useState(''),[busy,setBusy]=useState(false),[open,setOpen]=useState(false);
 const sequence=useRef(0);useEffect(()=>()=>{sequence.current++},[]);
 async function load(next=1){
  const ticket=++sequence.current;setBusy(true);setError('');
  try{const result=await call('/api/catalog/media/banners?'+new URLSearchParams({page:String(next),limit:'24'}));if(ticket===sequence.current){setPage(next);setData(result)}}
  catch(e){if(ticket===sequence.current)setError(e.message)}
  finally{if(ticket===sequence.current)setBusy(false)}
 }
 return <div className="bw-banner-library"><button type="button" className="secondary" disabled={disabled} aria-expanded={open} onClick={()=>{setOpen(v=>!v);if(!open)void load(1)}}>{t('Media library')}</button>{open&&<div aria-busy={busy}><button type="button" className="secondary" disabled={disabled||busy} onClick={()=>void load(page)}>{t('Actualiser')}</button>{busy&&<p role="status">{t('Traitement...')}</p>}{error&&<p role="alert">{t(error)}</p>}{!busy&&data?.items?.length===0&&<p>{t('No images available')}</p>}<div style={{display:'grid',gridTemplateColumns:'repeat(auto-fit,minmax(min(100%,130px),1fr))',gap:12}}>{(data?.items||[]).filter(item=>/^\/api\/catalog\/public\/media\/[a-f0-9-]{36}$/i.test(item.url)).map(item=><button type="button" className="secondary" key={item.id} disabled={disabled||busy} onClick={()=>{onSelect(item.url);setOpen(false)}}><img loading="lazy" src={item.url} alt="" style={{width:'100%',height:80,objectFit:'contain'}}/><small>{item.width} × {item.height}</small></button>)}</div>{data?.total>24&&<div className="row"><button type="button" disabled={busy||disabled||page<=1} onClick={()=>void load(page-1)}>{t('Previous')}</button><span>{page} / {Math.ceil(data.total/24)}</span><button type="button" disabled={busy||disabled||page*24>=data.total} onClick={()=>void load(page+1)}>{t('Next')}</button></div>}</div>}</div>
}
