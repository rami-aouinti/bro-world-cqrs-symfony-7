import React,{useEffect,useState} from 'react';
import {Eye,MousePointerClick,TrendingUp,RefreshCw} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {Button,LoadingState} from '../shared/ui';
import {Modal} from '../shared/components/Modal';
import {DataTable} from '../shared/components/DataTable';

export function EditorialAnalytics({call,onClose}){
 const {t,locale}=useLocale(),[days,setDays]=useState(30),[revision,setRevision]=useState(0),[state,setState]=useState({loading:true});
 useEffect(()=>{const c=new AbortController();setState({loading:true});call('/api/blog/admin/editorial-metrics?days='+days,{signal:c.signal}).then(data=>{if(!c.signal.aborted)setState({data})}).catch(e=>{if(!c.signal.aborted)setState({error:e.message})});return()=>c.abort()},[call,days,revision]);
 const rows=state.data?.items||[],series=state.data?.series||[],n=new Intl.NumberFormat(locale),pct=new Intl.NumberFormat(locale,{style:'percent',maximumFractionDigits:2});
 const views=series.reduce((a,b)=>a+Number(b.views),0),clicks=series.reduce((a,b)=>a+Number(b.hotspot_clicks),0);
 return <Modal open wide title={t('Editorial Performance')} onClose={onClose}><section className="bw-editorial-analytics">
 <div className="row"><label>{t('Period')}<select value={days} onChange={e=>setDays(Number(e.target.value))}>{[7,30,90].map(d=><option key={d} value={d}>{d} {t('Days')}</option>)}</select></label><Button variant="secondary" disabled={state.loading} aria-label={t('Actualiser')} title={t('Actualiser')} onClick={()=>setRevision(v=>v+1)}><RefreshCw size={18}/></Button></div>
 {state.loading?<LoadingState/>:state.error?<p role="alert" className="error">{t(state.error)}</p>:<>
 <div className="bw-editorial-kpis">{[[Eye,'Page views',n.format(views)],[MousePointerClick,'Hotspot clicks',n.format(clicks)],[TrendingUp,'Click-to-view ratio',views?pct.format(clicks/views):'—']].map(([Icon,label,value])=><article className="card" key={label}><Icon size={20}/><small>{t(label)}</small><strong>{value}</strong></article>)}</div>
 <div className="card"><h3>{t('Editorial engagement')}</h3><div role="img" aria-label={t('Editorial engagement')} style={{display:'flex',alignItems:'stretch',gap:2,height:240,paddingBlock:12,borderBottom:'1px solid var(--line)'}}>{series.map(row=>{const max=Math.max(1,...series.flatMap(x=>[Number(x.views),Number(x.hotspot_clicks)]));return <div key={row.day} title={row.day+' · '+t('Page views')+': '+n.format(row.views)+' · '+t('Hotspot clicks')+': '+n.format(row.hotspot_clicks)} style={{flex:1,minWidth:0,display:'flex',alignItems:'end',gap:1}}><span style={{flex:1,background:'#6366f1',height:(row.views/max*100)+'%',borderRadius:'3px 3px 0 0'}}/><span style={{flex:1,background:'#16a34a',height:(row.hotspot_clicks/max*100)+'%',borderRadius:'3px 3px 0 0'}}/></div>})}</div><div style={{display:'flex',justifyContent:'space-between',gap:8}}><small>{series[0]?.day}</small><small>{series.at(-1)?.day}</small></div><div className="row"><small><span style={{color:'#6366f1'}}>●</span> {t('Page views')}</small><small><span style={{color:'#16a34a'}}>●</span> {t('Hotspot clicks')}</small></div><details><summary>{t('Daily data')}</summary><div className="tablewrap"><table><thead><tr><th>{t('Date')}</th><th>{t('Page views')}</th><th>{t('Hotspot clicks')}</th></tr></thead><tbody>{series.map(row=><tr key={row.day}><td>{row.day}</td><td>{n.format(row.views)}</td><td>{n.format(row.hotspot_clicks)}</td></tr>)}</tbody></table></div></details></div>
 <p className="muted">{t('Raw interactions; not unique visitors or confirmed conversions.')}</p>
 <DataTable tableId="editorial-analytics" caption="Top editorial pages" rows={rows} rowKey={r=>r.id} columns={[{key:'title',title:'Titre',render:r=><><strong>{r.title}</strong><br/><small>/pages/{r.slug}</small></>},{key:'views',title:'Page views',render:r=>n.format(Number(r.views))},{key:'hotspot_clicks',title:'Hotspot clicks',render:r=>n.format(Number(r.hotspot_clicks))},{key:'ratio',title:'Click-to-view ratio',render:r=>Number(r.views)?pct.format(Number(r.hotspot_clicks)/Number(r.views)):'—'}]}/>
 </>}
 </section></Modal>
}
