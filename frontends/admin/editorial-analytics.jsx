import React,{useEffect,useState} from 'react';
import {Eye,MousePointerClick,TrendingUp,RefreshCw} from 'lucide-react';
import {ResponsiveContainer,LineChart,Line,XAxis,YAxis,Tooltip,CartesianGrid,Legend} from 'recharts';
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
 <div className="card"><h3>{t('Editorial engagement')}</h3><div style={{width:'100%',height:280,minWidth:0}}><ResponsiveContainer><LineChart data={series}><CartesianGrid stroke="var(--line)" strokeDasharray="3 3"/><XAxis dataKey="day" tickFormatter={v=>v.slice(5)}/><YAxis allowDecimals={false}/><Tooltip contentStyle={{background:'var(--surface)',color:'var(--ink)'}}/><Legend/><Line type="monotone" dataKey="views" name={t('Page views')} stroke="#6366f1" dot={false}/><Line type="monotone" dataKey="hotspot_clicks" name={t('Hotspot clicks')} stroke="#16a34a" dot={false}/></LineChart></ResponsiveContainer></div></div>
 <p className="muted">{t('Raw interactions; not unique visitors or confirmed conversions.')}</p>
 <DataTable tableId="editorial-analytics" caption="Top editorial pages" rows={rows} rowKey={r=>r.id} columns={[{key:'title',title:'Titre',render:r=><><strong>{r.title}</strong><br/><small>/pages/{r.slug}</small></>},{key:'views',title:'Page views',render:r=>n.format(Number(r.views))},{key:'hotspot_clicks',title:'Hotspot clicks',render:r=>n.format(Number(r.hotspot_clicks))},{key:'ratio',title:'Click-to-view ratio',render:r=>Number(r.views)?pct.format(Number(r.hotspot_clicks)/Number(r.views)):'—'}]}/>
 </>}
 </section></Modal>
}
