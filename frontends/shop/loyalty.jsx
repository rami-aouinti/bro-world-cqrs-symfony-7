import {useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {Gift,Sparkles,RefreshCw,ArrowUpRight,ArrowDownLeft,History,ChevronLeft,ChevronRight} from 'lucide-react';
import {T,useLocale} from '../shared/locale';
import {StoreSkeleton} from './skeletons';
import {call} from './commerce';
import './account-experience.css';

export function LoyaltyPoints(){
 const {locale,t}=useLocale(),[page,setPage]=useState(1),[result,setResult]=useState(null),[error,setError]=useState(false),[revision,setRevision]=useState(0);
 useEffect(()=>{
  const controller=new AbortController();setResult(null);setError(false);
  call('/api/loyalty/me/points?page='+page,{signal:controller.signal}).then(data=>{if(!controller.signal.aborted)setResult(data)}).catch(()=>{if(!controller.signal.aborted)setError(true)});
  return()=>controller.abort();
 },[page,revision]);
 const number=new Intl.NumberFormat(locale),date=new Intl.DateTimeFormat(locale,{dateStyle:'medium',timeStyle:'short',timeZone:'UTC'});
 const formatDate=value=>{const parsed=new Date(String(value).replace(' ','T')+(/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/.test(value)?'Z':''));return Number.isNaN(parsed.getTime())?value:date.format(parsed)};
 return <section className="account-panel bw-loyalty-experience">
  <div className="bw-loyalty-hero"><div className="bw-loyalty-heading"><span className="bw-loyalty-symbol"><Gift size={27}/></span><span>BRO WORLD · {t('loyalty.title')}</span><button type="button" className="bw-loyalty-refresh" aria-label={t('Actualiser')} onClick={()=>setRevision(v=>v+1)}><RefreshCw size={19}/></button></div><p>{t('loyalty.balance')}</p><div className="bw-loyalty-balance">{result?<strong>{number.format(result.balance)}</strong>:<strong aria-hidden="true">—</strong>}<span>{t('loyalty.points')}</span></div><div className="bw-loyalty-rule"><Sparkles size={18}/><span>{t('loyalty.demoPolicy')}</span></div></div>
  <div className="bw-account-heading"><span className="bw-account-symbol"><History size={22}/></span><div><h2>{t('loyalty.history')}</h2><p>{t('loyalty.historySubtitle')}</p></div></div>
  {error?<p role="alert" className="error">{t('loyalty.loadError')} <button type="button" className="secondary" onClick={()=>setRevision(v=>v+1)}>{t('Actualiser')}</button></p>:!result?<StoreSkeleton kind="rows"/>:<>
   {!result.items.length?<div className="bw-account-empty"><Gift size={36}/><h3>{t('loyalty.empty')}</h3></div>:<ul className="bw-loyalty-history">{result.items.map(row=>{const delta=Number(row.delta),positive=delta>0;return <li key={row.id}><span className="bw-loyalty-movement" data-positive={positive}>{positive?<ArrowDownLeft size={22}/>:<ArrowUpRight size={22}/>}</span><div><strong>{t(positive?'loyalty.earned':'loyalty.adjustment')}</strong><small>{formatDate(row.created_at)} · UTC</small>{row.order_id&&<Link to={'/orders/'+encodeURIComponent(row.order_id)}>{t('invoice.viewOrder')} <ArrowUpRight size={13}/></Link>}</div><strong className="bw-loyalty-delta" data-positive={positive}>{positive?'+':''}{number.format(delta)} <small>{t('loyalty.points')}</small></strong></li>})}</ul>}
   {result.total>result.limit&&<div className="bw-account-pagination"><button type="button" className="secondary" disabled={page===1} onClick={()=>setPage(v=>v-1)}><ChevronLeft size={16}/>{t('Précédent')}</button><span>{page} / {Math.ceil(result.total/result.limit)}</span><button type="button" className="secondary" disabled={page*result.limit>=result.total} onClick={()=>setPage(v=>v+1)}>{t('Suivant')}<ChevronRight size={16}/></button></div>}
  </>}
 </section>;
}
