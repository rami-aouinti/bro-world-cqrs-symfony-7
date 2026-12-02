import {T} from '../shared/locale';
import React,{useMemo} from 'react';
import {Link} from 'react-router-dom';
import {api,money} from '../shared/api';
import {useResource} from '../shared/use-resource';
import {SelectionActions} from './selection';
const safeImage=value=>{if(typeof value!=='string')return null;if(/^\/api\/catalog\/public\/media\/[0-9a-f-]{36}$/i.test(value))return value;try{const u=new URL(value);return u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'?u.href:null}catch{return null}};
export function Recommendations({product}){
 const category=product.category_slug||product.category;
 const path=category?'/api/catalog/public/products?'+new URLSearchParams({category,limit:8}):null;
 const {data}=useResource(api,path);
 const rows=useMemo(()=> (data?.items||[]).filter(p=>p.id!==product.id).slice(0,4),[data,product.id]);
 if(!rows.length)return null;
 return <section className="bw-recent-products"><div className="product-section-heading"><div><span className="store-kicker"><T>{"DANS LA MÊME CATÉGORIE"}</T></span><h2><T>{"Vous aimerez peut-être aussi"}</T></h2></div></div><div className="bw-recent-grid">{rows.map(p=><article key={p.id} className="card bw-recent-card"><Link to={'/products/'+p.id}>{safeImage(p.thumbnail||p.images?.[0])&&<img src={safeImage(p.thumbnail||p.images?.[0])} alt={p.name} loading="lazy" decoding="async" referrerPolicy="no-referrer"/>}<h3>{p.name}</h3><strong>{money(p)}</strong></Link><SelectionActions id={p.id}/></article>)}</div></section>
}
