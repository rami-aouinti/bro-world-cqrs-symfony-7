import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {api,money} from '../shared/api';
import {useHistory} from './history';
import {SelectionActions} from './selection';
import {Button,LoadingState,EmptyState,PageHeader} from '../shared/ui';
const image=value=>{if(typeof value!=='string')return null;if(/^\/api\/catalog\/public\/media\/[0-9a-f-]{36}$/i.test(value))return value;try{const u=new URL(value);return u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'?u.href:null}catch{return null}};
export function RecentProducts({exclude,full=false}){
 const {t}=useLocale();
 const {ids,clear}=useHistory(),key=ids.filter(id=>id!==exclude).slice(0,full?12:4).join(','),[state,setState]=useState({key:null,items:[],failed:0});
 useEffect(()=>{const controller=new AbortController();let alive=true;const values=key?key.split(','):[];async function load(){const items=[];let failed=0;for(let i=0;i<values.length;i+=4){if(controller.signal.aborted)return;const batch=await Promise.allSettled(values.slice(i,i+4).map(id=>api('/api/catalog/public/products/'+encodeURIComponent(id),{signal:controller.signal})));for(const entry of batch){if(entry.status==='fulfilled')items.push(entry.value);else failed++}}if(alive)setState({key,items,failed})}load();return()=>{alive=false;controller.abort()}},[key]);
 if(!key&&!full)return null;
 return <section className="bw-recent-products">{full?<PageHeader title="Récemment consultés" description="Historique de cette session de navigation." actions={<Link className="btn secondary" to="/"><T>{"Catalogue"}</T></Link>}/>:<div className="product-section-heading"><div><span className="store-kicker"><T>{"REPRENDRE VOTRE EXPLORATION"}</T></span><h2><T>{"Récemment consultés"}</T></h2></div><Link to="/recent"><T>{"Tout voir →"}</T></Link></div>}{full&&ids.length>0&&<Button variant="secondary" onClick={clear}><T>{"Effacer l’historique"}</T></Button>}{!key?<EmptyState title="Aucun produit consulté"/>:state.key!==key?<LoadingState/>:<>{state.failed>0&&<p className="muted">{t('history.failed',{count:state.failed})}</p>}<div className="bw-recent-grid">{state.items.map(p=>{const src=image(p.thumbnail||p.images?.[0]);return <article className="card bw-recent-card" key={p.id}><Link to={'/products/'+p.id}>{src?<img src={src} alt={p.name} loading="lazy" decoding="async" referrerPolicy="no-referrer"/>:<div className="bw-recent-placeholder">◇</div>}<small>{p.brand||p.category}</small><h3>{p.name}</h3><strong>{money(p)}</strong></Link><SelectionActions id={p.id}/></article>})}</div>{!state.items.length&&<EmptyState title="Aucun produit disponible"/>}</>}</section>
}
