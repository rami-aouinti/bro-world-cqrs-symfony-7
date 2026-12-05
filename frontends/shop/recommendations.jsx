import {T} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {catalogPaths} from '../shared/catalog-api';
import {api} from '../shared/api';
import {ProductSectionSkeleton} from './skeletons';
import {ProductCard} from './catalog-product';
export function Recommendations({product}){
 const [remote,setRemote]=useState({id:null,items:[]});
 useEffect(()=>{
  const controller=new AbortController(),id=product.id;
  api('/api/recommendation/public/products/'+encodeURIComponent(id),{signal:controller.signal})
   .then(async data=>{
    const ids=Array.isArray(data?.items)?data.items.filter(x=>typeof x==='string'&&/^[a-f0-9-]{36}$/i.test(x)&&x!==id).slice(0,8):[];
    const items=await Promise.all(ids.map(x=>api(catalogPaths.product(x),{signal:controller.signal}).catch(()=>null)));
    if(!controller.signal.aborted)setRemote({id,items:items.filter(x=>x?.id&&x.name&&x.currency)});
   }).catch(()=>{if(!controller.signal.aborted)setRemote({id,items:[]})});
  return()=>controller.abort();
 },[product.id]);
 if(remote.id!==product.id&&!(product.suggestions?.length))return <ProductSectionSkeleton title="Vous aimerez peut-être aussi"/>;
 const bought=remote.id===product.id&&remote.items.length>0;
 const rows=bought?remote.items:product.suggestions??[];
 if(!rows.length)return null;
 return <section className="bw-recent-products"><div className="product-section-heading"><div><span className="store-kicker"><T>{bought?"recommendation.purchaseSignal":"DANS LA MÊME CATÉGORIE"}</T></span><h2><T>{bought?"recommendation.boughtTogether":"Vous aimerez peut-être aussi"}</T></h2></div></div><div className="store-product-grid bw-recent-product-grid">{rows.map(p=><ProductCard key={p.id} product={p}/>)}</div></section>
}
