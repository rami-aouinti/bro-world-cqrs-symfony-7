import {StoreSkeleton,ProductGridSkeleton} from './skeletons';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {api} from '../shared/api';
import {useHistory} from './history';
import {ProductCard} from './catalog-product';
import {Trash2} from 'lucide-react';
import {Button,LoadingState,EmptyState,PageHeader} from '../shared/ui';
export function RecentProducts({exclude,full=false}){
 const {t}=useLocale();
 const {ids,clear}=useHistory(),key=ids.filter(id=>id!==exclude).slice(0,full?12:4).join(','),[state,setState]=useState({key:null,items:[],failed:0});
 useEffect(()=>{const controller=new AbortController();let alive=true;const values=key?key.split(','):[];async function load(){const items=[];let failed=0;for(let i=0;i<values.length;i+=4){if(controller.signal.aborted)return;const batch=await Promise.allSettled(values.slice(i,i+4).map(id=>api('/api/catalog/public/products/'+encodeURIComponent(id),{signal:controller.signal})));for(const entry of batch){if(entry.status==='fulfilled')items.push(entry.value);else failed++}}if(alive)setState({key,items,failed})}load();return()=>{alive=false;controller.abort()}},[key]);
 if(!key&&!full)return null;
 return <section className="bw-recent-products">{full?<PageHeader title="Récemment consultés" description="Historique de cette session de navigation." actions={<Link className="btn secondary" to="/catalog"><T>{"Catalogue"}</T></Link>}/>:<div className="product-section-heading"><div><span className="store-kicker"><T>{"REPRENDRE VOTRE EXPLORATION"}</T></span><h2><T>{"Récemment consultés"}</T></h2></div><Link to="/recent"><T>{"Tout voir →"}</T></Link></div>}{full&&ids.length>0&&<div className="bw-selection-toolbar"><div className="bw-selection-toolbar-actions"><Button variant="secondary" onClick={clear}><Trash2 size={16} aria-hidden="true"/><T>{"Effacer l’historique"}</T></Button></div></div>}{!key?<EmptyState title="Aucun produit consulté"/>:state.key!==key?<ProductGridSkeleton count={5}/>:<>{state.failed>0&&<p className="muted">{t('history.failed',{count:state.failed})}</p>}<div className="store-product-grid bw-recent-product-grid">{state.items.map(p=><ProductCard key={p.id} product={p}/>)}</div>{!state.items.length&&<EmptyState title="Aucun produit disponible"/>}</>}</section>
}
