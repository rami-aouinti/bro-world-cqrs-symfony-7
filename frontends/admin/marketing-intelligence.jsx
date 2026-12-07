import React,{useEffect,useState} from 'react';
import {Activity,Eye,MousePointerClick,Target,RefreshCw,Users,BrainCircuit} from 'lucide-react';
import {Modal} from '../shared/components/Modal';
import {Button} from '../shared/ui';
import {useLocale} from '../shared/locale';
import {IntelligenceSkeleton} from './intelligence-skeleton';
import {formatMinor} from './business-display.js';
import {JourneyMonitoring} from './journey-monitoring';

function useRead(call,path,revision){
 const [state,setState]=useState({loading:true});
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true});
  call(path,{signal:controller.signal}).then(data=>{
   if(!controller.signal.aborted)setState({data});
  }).catch(error=>{
   if(!controller.signal.aborted)setState({error:error.message||'Request failed'});
  });
  return()=>controller.abort();
 },[call,path,revision]);
 return state;
}
const actions={vip_rewards:'VIP rewards',loyalty_and_cross_sell:'Loyalty and cross-selling',welcome_journey:'Welcome journey',second_purchase:'Second purchase campaign',reactivation:'Reactivation campaign',win_back:'Win-back campaign',collect_more_data:'Collect more data',review_tracking_quality:'Review tracking quality',review_creative_and_call_to_action:'Review creative and call to action',establish_baseline:'Establish baseline',review_declining_engagement:'Review declining engagement',evaluate_improving_engagement:'Evaluate improving engagement',monitor_engagement:'Monitor engagement'};
const segments={champions:'Champions',loyal:'Loyal',new_buyer:'New buyers',at_risk:'At risk',inactive:'Inactive',occasional:'Occasional'};
function ReadSection({state,t,children}){
 if(state.loading)return <IntelligenceSkeleton/>;
 if(state.error)return <p className="error" role="alert">{t(state.error)}</p>;
 return children(state.data);
}
export function MarketingIntelligence({call,onClose}){
 const {t,locale}=useLocale();
 const [days,setDays]=useState('30'),[sort,setSort]=useState('clicks'),[status,setStatus]=useState(''),[page,setPage]=useState(1),[currency,setCurrency]=useState('EUR'),[revision,setRevision]=useState(0);
 const query=new URLSearchParams({days,sort,status,page:String(page)});
 const campaigns=useRead(call,'/api/marketing/admin/intelligence?'+query,revision);
 const rfm=useRead(call,'/api/cart/admin/customer-segments/rfm?'+new URLSearchParams({currency,minimum_minor:'50000'}),revision);
 const number=new Intl.NumberFormat(locale);
 const count=v=>v==null?'—':number.format(v);
 const percent=v=>v==null?'—':new Intl.NumberFormat(locale,{maximumFractionDigits:2}).format(v)+' %';
 const change=setter=>event=>{setter(event.target.value);setPage(1)};
 const action=v=>t(actions[v]||v||'—');
 return <Modal open wide title={t('Marketing intelligence')} onClose={onClose} className="bw-intelligence-modal">
  <div className="bw-intelligence">
   <div className="bw-intelligence-heading"><div><h3><Activity size={20}/> {t('Campaign performance')}</h3><p className="muted">{t('Complete UTC days. Public event counts are not unique visitors or conversions.')}</p></div><Button variant="secondary" onClick={()=>setRevision(v=>v+1)} title={t('Actualiser')} aria-label={t('Actualiser')}><RefreshCw size={17}/></Button></div>
   <div className="bw-intelligence-filters">
    <label>{t('Period')}<select value={days} onChange={change(setDays)}>{[7,30,90].map(v=><option key={v} value={v}>{v} {t('days')}</option>)}</select></label>
    <label>{t('Status')}<select value={status} onChange={change(setStatus)}>{['','draft','active','paused','completed','cancelled'].map(v=><option key={v} value={v}>{t(v||'All')}</option>)}</select></label>
    <label>{t('Sort by')}<select value={sort} onChange={change(setSort)}>{['clicks','impressions','ctr'].map(v=><option key={v} value={v}>{t(v)}</option>)}</select></label>
   </div>
   <ReadSection state={campaigns} t={t}>{data=>{
    const s=data.summary||{},i=s.intelligence||{};
    return <><div className="bw-campaign-kpis">
    {[[Eye,'Impressions',count(s.impressions)],[MousePointerClick,'Clicks',count(s.clicks)],[Target,'CTR',percent(i.ctr_percent)],[Activity,'CTR change (percentage points)',count(i.change_percentage_points)]].map(([Icon,label,value])=><article className="card" key={label}><Icon size={20}/><small>{t(label)}</small><strong>{value}</strong></article>)}
    </div><p className="muted">{t('Tracking quality review')}: {count(s.tracking_review_count)}</p>
    <div className="bw-intelligence-table"><table><thead><tr>{['Campaign','Status','Impressions','Clicks','CTR','Recommendation'].map(v=><th key={v}>{t(v)}</th>)}</tr></thead><tbody>{(data.items||[]).map(row=><tr key={row.id}><td>{row.name}</td><td>{t(row.status)}</td><td>{count(row.impressions)}</td><td>{count(row.clicks)}</td><td>{percent(row.intelligence?.ctr_percent)}</td><td>{action(row.intelligence?.recommendation)}</td></tr>)}</tbody></table>{!data.items?.length&&<p className="muted">{t('No campaigns found')}</p>}</div>
    <div className="bw-intelligence-pagination"><Button variant="secondary" disabled={page<=1} onClick={()=>setPage(v=>v-1)}>{t('Previous')}</Button><span>{count(page)} / {count(Math.max(1,Math.ceil(data.total/data.limit)))}</span><Button variant="secondary" disabled={page>=10000||page*data.limit>=data.total} onClick={()=>setPage(v=>v+1)}>{t('Next')}</Button></div></>;
   }}</ReadSection>
   <div className="bw-intelligence-heading"><div><h3><Users size={20}/> {t('Customer intelligence')}</h3><p className="muted">{t('Gross paid purchases by currency, before refund adjustments.')}</p></div><label>{t('Currency')}<select value={currency} onChange={e=>setCurrency(e.target.value)}>{['EUR','USD','GBP'].map(v=><option key={v}>{v}</option>)}</select></label></div>
   <ReadSection state={rfm} t={t}>{data=><><div className="bw-intelligence-cohorts">{(data.items||[]).map(row=><article className="card" key={row.segment}><small>{t(segments[row.segment]||row.segment)}</small><strong>{count(row.customers)}</strong><progress aria-label={t(segments[row.segment]||row.segment)} value={row.customers} max={Math.max(1,data.total_customers)}/><small>{formatMinor(row.gross_minor,currency,locale)}</small></article>)}</div><h3><BrainCircuit size={20}/> {t('Smart recommendations')}</h3><p className="muted">{t('Advisory only. Marketing consent is required before sending messages.')}</p><div className="bw-intelligence-actions">{(data.recommendations||[]).filter(row=>row.customers>0).map(row=><article className="card" key={row.segment}><strong>{action(row.action)}</strong><small>{t(segments[row.segment]||row.segment)} · {count(row.customers)} · {percent(row.share_percent)}</small></article>)}{!data.recommendations?.some(row=>row.customers>0)&&<p className="muted">{t('No customer cohorts available')}</p>}</div></>}</ReadSection>
   <JourneyMonitoring call={call} revision={revision}/>
  </div>
 </Modal>;
}
