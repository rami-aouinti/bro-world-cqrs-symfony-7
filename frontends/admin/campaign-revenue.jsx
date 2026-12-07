import React,{useEffect,useState} from 'react';
import {Wallet,ShoppingBag,Tag,Receipt,Activity} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {IntelligenceSkeleton} from './intelligence-skeleton';
import {formatDate,formatMinor} from './business-display.js';

export function CampaignRevenue({call,campaignId,revision}){
 const {t,locale}=useLocale();
 const [days,setDays]=useState('30');
 const [metric,setMetric]=useState('paid_revenue_minor');
 const [state,setState]=useState({loading:true});
 useEffect(()=>{
  const controller=new AbortController();
  setState({loading:true});
  call('/api/orders/admin/campaigns/'+encodeURIComponent(campaignId)+'/performance?days='+days,{signal:controller.signal})
   .then(data=>{if(!controller.signal.aborted)setState({data})})
   .catch(error=>{if(!controller.signal.aborted)setState({error:error.message||'Request failed'})});
  return()=>controller.abort();
 },[call,campaignId,days,revision]);
 const number=new Intl.NumberFormat(locale,{maximumFractionDigits:2});
 const metrics=[[Wallet,'Paid order revenue','paid_revenue_minor'],[ShoppingBag,'Paid orders','paid_orders'],[Tag,'Paid discounts','paid_discount_minor'],[Receipt,'Average order value','average_order_minor']];
 const date=value=>formatDate(value,locale,false);
 return <section className="bw-revenue-panel">
  <div className="bw-intelligence-heading"><div><h3><Activity size={20}/> {t('Revenue performance')}</h3><p className="muted">{t('Paid campaign discount claims. Before refunds; not causal attribution or ROAS.')}</p></div><label>{t('Period')}<select value={days} onChange={e=>setDays(e.target.value)}>{[7,30,90].map(v=><option key={v} value={v}>{v} {t('days')}</option>)}</select></label></div>
  {state.loading?<IntelligenceSkeleton/>:state.error?<p className="error" role="alert">{t(state.error)}</p>:<>
   <p className="muted">{date(state.data.from)} – {date(state.data.until_exclusive)} ({t('End date excluded')})</p>
   <label>{t('Chart metric')}<select value={metric} onChange={e=>setMetric(e.target.value)}>{metrics.slice(0,3).map(([,label,key])=><option value={key} key={key}>{t(label)}</option>)}</select></label>
   {!state.data.items?.length&&<p className="muted">{t('No paid campaign orders in these periods')}</p>}
   {(state.data.items||[]).map(row=>{
    const current=row.current,previous=row.previous;
    const fmt=(v,key)=>v==null?'—':key==='paid_orders'?number.format(v):formatMinor(v,row.currency,locale);
    const max=Math.max(1,current[metric]||0,previous[metric]||0);
    return <article className="bw-revenue-currency" key={row.currency}><h4>{row.currency}</h4>
     <div className="bw-campaign-kpis">{metrics.map(([Icon,label,key])=>{
      const a=current[key],b=previous[key];
      const delta=a!=null&&b>0?100*(a-b)/b:null;
      return <article className="card" key={key}><Icon size={20}/><small>{t(label)}</small><strong>{fmt(a,key)}</strong><small>{t('Previous')}: {fmt(b,key)}</small><small>{delta==null?'—':(delta>0?'+':'')+number.format(delta)+' %'}</small></article>
     })}</div>
     <div className="bw-revenue-chart">{[['Previous',previous],['Current',current]].map(([label,values],index)=><div className="bw-revenue-bar" key={label}><div className="row"><span>{t(label)}</span><strong>{fmt(values[metric],metric)}</strong></div><div className="bw-revenue-track"><div className={index?'is-current':'is-previous'} style={{width:Math.max(0,values[metric]||0)/max*100+'%'}}/></div></div>)}</div>
     <div className="bw-revenue-ratio"><small>{t('Revenue-to-discount ratio')}</small><strong>{current.revenue_to_discount_ratio==null?'—':number.format(current.revenue_to_discount_ratio)+'×'}</strong><small>{t('Not ROI or ROAS')}</small></div>
    </article>
   })}
  </>}
 </section>;
}
