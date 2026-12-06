import React from 'react';
import {useLocale} from '../shared/locale';
import {ProductReference} from './References';
export function SalesAnalytics({sales,call}){
 const {t,locale}=useLocale();
 if(!sales)return null;
 const money=(v,c)=>new Intl.NumberFormat(locale,{style:'currency',currency:c}).format(Number(v)/100);
 const rows=sales.series||[],currencies=[...new Set(rows.map(r=>r.currency))];
 return <section className="card"><h2>{t('Sales analytics')}</h2><p className="muted">{t('Product and quantity discounts before order-level reductions. New pricing events only.')}</p>{!rows.length?<p>{t('reporting.empty')}</p>:currencies.map(currency=>{const data=rows.filter(r=>r.currency===currency);const sum=k=>data.reduce((a,r)=>a+Number(r[k]||0),0);const max=Math.max(1,...data.map(r=>Number(r.savingsMinor)));return <div key={currency}><h3>{currency}</h3><div className="grid"><div className="card"><small>{t('Product savings')}</small><h2>{money(sum('savingsMinor'),currency)}</h2></div><div className="card"><small>{t('Discounted line revenue')}</small><h2>{money(sum('discountedRevenueMinor'),currency)}</h2></div><div className="card"><small>{t('Discounted lines')}</small><h2>{sum('discountedLines')} / {sum('pricedLines')}</h2></div></div><div className="tablewrap"><table><thead><tr><th>{t('reporting.period')}</th><th>{t('Product savings')}</th><th>{t('Discounted line revenue')}</th></tr></thead><tbody>{data.map(r=><tr key={r.bucket}><td>{r.bucket}</td><td><meter min={0} max={max} value={Number(r.savingsMinor)}/> {money(r.savingsMinor,currency)}</td><td>{money(r.discountedRevenueMinor,currency)}</td></tr>)}</tbody></table></div></div>})}<h3>{t('Top discounted products')}</h3><div className="tablewrap"><table><tbody>{(sales.products||[]).map(r=><tr key={r.id+r.currency}><td><ProductReference call={call} id={r.id}/></td><td>{r.units}</td><td>{money(r.revenueMinor,r.currency)}</td><td>{money(r.savingsMinor,r.currency)}</td></tr>)}</tbody></table></div></section>
}
