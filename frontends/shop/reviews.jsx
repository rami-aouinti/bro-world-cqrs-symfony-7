import {Pagination} from '../shared/components/Pagination';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {Link,useParams} from 'react-router-dom';
import {api} from '../shared/api';
import {Authenticated,call} from './commerce';
import {MessageSquare,PenLine} from 'lucide-react';
import {ReviewCard,ReviewSummary} from './review-presentation';
import './reviews.css';

export function CustomerReviews({id}){return <ReviewSection key={id} id={id}/>}
function ReviewSection({id}){
 const {t}=useLocale();
 const [page,setPage]=useState(1),[data,setData]=useState(null),[error,setError]=useState(''),[loading,setLoading]=useState(true),[revision,setRevision]=useState(0);
 useEffect(()=>{
  let alive=true;const controller=new AbortController();setError('');setLoading(true);
  api('/api/catalog/public/reviews/'+encodeURIComponent(id)+'?page='+page,{signal:controller.signal})
   .then(d=>{if(alive)setData(d)})
   .catch(e=>{if(alive&&!controller.signal.aborted)setError(e.message)})
   .finally(()=>{if(alive)setLoading(false)});
  return()=>{alive=false;controller.abort()};
 },[id,page,revision]);
 return <section className="bw-reviews" aria-labelledby="bw-reviews-heading">
  <header className="bw-reviews-header"><div><h2 id="bw-reviews-heading">{t('Avis clients')}</h2><p>{t('reviews.intro')}</p></div><Link className="bw-review-cta" to={'/products/'+id+'/review'}><PenLine size={16} aria-hidden="true"/>{t('reviews.write')}</Link></header>
  {error&&<div className="bw-review-empty" role="alert"><p>{t(error)}</p><button className="secondary" onClick={()=>setRevision(n=>n+1)}>{t('Réessayer')}</button></div>}
  {data?<div className="bw-reviews-layout" aria-busy={loading}>
   <ReviewSummary data={data}/>
   <div className="bw-review-list">
    <div className="bw-review-list-heading"><h3>{t('reviews.latest')}</h3>{data.total>0&&<span>{t('reviews.approved',{count:Number(data.total)})}</span>}</div>
    {loading?<div className="bw-review-loading" role="status">{t('Chargement…')}</div>:data.items?.length?data.items.map(r=><ReviewCard key={r.id} review={r}/>):<div className="bw-review-empty"><MessageSquare size={28} aria-hidden="true"/><strong>{t('Aucun avis client publié.')}</strong><p>{t('reviews.first')}</p></div>}
    <Pagination page={page} total={Math.min(Number(data.total)||0,500*(Number(data.limit)||20))} pageSize={data.limit} onChange={setPage} disabled={loading}/>
   </div>
  </div>:loading?<div className="bw-review-loading" role="status">{t('Chargement…')}</div>:null}
 </section>
}
function ReviewForm(){const {t}=useLocale();const {id}=useParams();const base='/api/catalog/reviews/products/'+id+'/mine';const [form,setForm]=useState({rating:5,display_name:'',comment:''}),[review,setReview]=useState(null),[ready,setReady]=useState(false),[busy,setBusy]=useState(false),[error,setError]=useState(''),[notice,setNotice]=useState('');const load=async()=>{const d=await call(base);setReview(d.review);if(d.review)setForm({rating:Number(d.review.rating),display_name:d.review.display_name,comment:d.review.comment});setReady(true)};useEffect(()=>{load().catch(e=>setError(e.message))},[id]);const action=async fn=>{setBusy(true);setError('');setNotice('');try{await fn();await load();setNotice('Avis enregistré. Seuls les avis approuvés sont publics.')}catch(e){setError(e.message)}finally{setBusy(false)}};return <section className="bw-v3-review-page"><Link to={'/products/'+id}><T>{"← Retour au produit"}</T></Link><section className="card bw-v3-review-form"><span className="bw-v3-page-kicker">BRO WORLD / {t('Avis clients')}</span><h1><T>{"Mon avis"}</T></h1><p className="muted"><T>{"Votre pseudonyme et commentaire seront publics après modération. Ne partagez pas de données personnelles."}</T></p>{review&&<p>{t('Statut :')} {t(({pending:'En attente',approved:'Approuvé',rejected:'Rejeté',withdrawn:'Retiré'})[review.status])}</p>}{error&&<p className="error">{t(error)}</p>}{notice&&<p className="notice">{t(notice)}</p>}{ready&&<><form onSubmit={e=>{e.preventDefault();action(()=>call(base,{method:'PUT',body:form}))}}><label><T>{"Note"}</T><select value={form.rating} onChange={e=>setForm(f=>({...f,rating:Number(e.target.value)}))}>{[5,4,3,2,1].map(n=><option key={n} value={n}>{n} / 5</option>)}</select></label><label><T>{"Pseudonyme public"}</T><input required maxLength={80} value={form.display_name} onChange={e=>setForm(f=>({...f,display_name:e.target.value}))}/></label><label><T>{"Commentaire"}</T><textarea required minLength={10} maxLength={2000} value={form.comment} onChange={e=>setForm(f=>({...f,comment:e.target.value}))}/></label><button disabled={busy}><T>{"Envoyer pour modération"}</T></button></form>{review&&review.status!=='withdrawn'&&<button className="danger" disabled={busy} onClick={()=>{if(confirm(t('Retirer votre avis public ?')))action(()=>call(base,{method:'DELETE'}))}}><T>{"Retirer mon avis"}</T></button>}</>}</section></section>}
export function ReviewPage(){return <Authenticated><ReviewForm/></Authenticated>}
