import {StoreSkeleton,ProductGridSkeleton} from './skeletons';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {api} from '../shared/api';
import {useHistory} from './history';
import {ProductCard} from './catalog-product';
import {ProductCarousel} from './home/ProductCarousel';
import {recommendationIds,orderedProducts} from './recommendation-model.js';
import {Trash2} from 'lucide-react';
import {Button,LoadingState,EmptyState,PageHeader} from '../shared/ui';
export function RecentProducts({exclude,full=false}){
 const {t}=useLocale();
 const {ids,clear}=useHistory(),key=ids.filter(id=>id!==exclude).slice(0,full?12:4).join(','),[state,setState]=useState({key:null,items:[],failed:0});
 useEffect(()=>{const controller=new AbortController(),values=recommendationIds(key.split(','),[],12);if(!values.length)return;api('/api/catalog/public/products/batch?'+new URLSearchParams({ids:values.join(',')}),{signal:controller.signal}).then(data=>{if(!controller.signal.aborted){const items=orderedProducts(values,data?.items);setState({key,items,failed:values.length-items.length})}}).catch(()=>{if(!controller.signal.aborted)setState({key,items:[],failed:values.length})});return()=>controller.abort()},[key]);
 if(!full&&key&&state.key===key&&state.items.length)return <ProductCarousel title="Récemment consultés" products={state.items} action={<Link to="/recent"><T>{"Tout voir →"}</T></Link>}/>;
 if(!key&&!full)return null;
 return <section className="bw-recent-products" data-v3-full-page={full?'recent':undefined}>{full?<PageHeader eyebrow="BRO WORLD" title="Récemment consultés" description="Historique de cette session de navigation." actions={<Link className="btn secondary" to="/catalog"><T>{"Catalogue"}</T></Link>}/>:<div className="product-section-heading"><div><span className="store-kicker"><T>{"REPRENDRE VOTRE EXPLORATION"}</T></span><h2><T>{"Récemment consultés"}</T></h2></div><Link to="/recent"><T>{"Tout voir →"}</T></Link></div>}{full&&ids.length>0&&<div className="bw-selection-toolbar"><div className="bw-selection-toolbar-actions"><Button variant="secondary" onClick={clear}><Trash2 size={16} aria-hidden="true"/><T>{"Effacer l’historique"}</T></Button></div></div>}{!key?<EmptyState title="Aucun produit consulté"/>:state.key!==key?<ProductGridSkeleton count={5}/>:<>{state.failed>0&&<p className="muted">{t('history.failed',{count:state.failed})}</p>}<div className="store-product-grid bw-recent-product-grid">{state.items.map(p=><ProductCard key={p.id} product={p}/>)}</div>{!state.items.length&&<EmptyState title="Aucun produit disponible"/>}</>}</section>
}
