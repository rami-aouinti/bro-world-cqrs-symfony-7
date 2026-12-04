import {T} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {catalogPaths} from '../shared/catalog-api';
import {api,money} from '../shared/api';
import {SelectionActions} from './selection';
const safeImage=value=>{if(typeof value!=='string')return null;if(/^\/api\/catalog\/public\/media\/[0-9a-f-]{36}$/i.test(value))return value;try{const u=new URL(value);return u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'?u.href:null}catch{return null}};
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
 const bought=remote.id===product.id&&remote.items.length>0;
 const rows=bought?remote.items:product.suggestions??[];
 if(!rows.length)return null;
 return <section className="bw-recent-products"><div className="product-section-heading"><div><span className="store-kicker"><T>{bought?"recommendation.purchaseSignal":"DANS LA MÊME CATÉGORIE"}</T></span><h2><T>{bought?"recommendation.boughtTogether":"Vous aimerez peut-être aussi"}</T></h2></div></div><div className="bw-recent-grid">{rows.map(p=><article key={p.id} className="card bw-recent-card"><Link to={'/products/'+p.id}>{safeImage(p.thumbnail||p.images?.[0])&&<img src={safeImage(p.thumbnail||p.images?.[0])} alt={p.name} loading="lazy" decoding="async" referrerPolicy="no-referrer"/>}<h3>{p.name}</h3><strong>{money(p)}</strong></Link><SelectionActions id={p.id}/></article>)}</div></section>
}
