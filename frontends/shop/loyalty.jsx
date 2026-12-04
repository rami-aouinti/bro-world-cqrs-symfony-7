import {useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {T,useLocale} from '../shared/locale';
import {call} from './commerce';

export function LoyaltyPoints(){
 const {locale}=useLocale(),[page,setPage]=useState(1),[result,setResult]=useState(null),[error,setError]=useState(false),[revision,setRevision]=useState(0);
 useEffect(()=>{
  const controller=new AbortController();
  setResult(null);setError(false);
  call('/api/loyalty/me/points?page='+page,{signal:controller.signal})
   .then(data=>{if(!controller.signal.aborted)setResult(data)})
   .catch(()=>{if(!controller.signal.aborted)setError(true)});
  return()=>controller.abort();
 },[page,revision]);
 const number=new Intl.NumberFormat(locale);
 return <section className="account-panel">
  <div className="card"><h2><T>{"loyalty.balance"}</T></h2>{result&&<strong className="price">{number.format(result.balance)}</strong>}<p className="muted"><T>{"loyalty.demoPolicy"}</T></p><button className="secondary" onClick={()=>setRevision(v=>v+1)}><T>{"Actualiser"}</T></button></div>
  {error?<p role="alert" className="error"><T>{"loyalty.loadError"}</T></p>:!result?<p role="status"><T>{"Chargement…"}</T></p>:<>
   <h2><T>{"loyalty.history"}</T></h2>
   {!result.items.length?<p><T>{"loyalty.empty"}</T></p>:<ul className="account-entries">{result.items.map(row=><li key={row.id}><Link to={'/orders/'+row.order_id}>{row.order_id}</Link><p>{row.created_at} · UTC</p><strong>{Number(row.delta)>0?'+':''}{number.format(Number(row.delta))}</strong></li>)}</ul>}
   <div className="row"><button className="secondary" disabled={page===1} onClick={()=>setPage(v=>v-1)}><T>{"Précédent"}</T></button><button className="secondary" disabled={page*result.limit>=result.total} onClick={()=>setPage(v=>v+1)}><T>{"Suivant"}</T></button></div>
  </>}
 </section>;
}
