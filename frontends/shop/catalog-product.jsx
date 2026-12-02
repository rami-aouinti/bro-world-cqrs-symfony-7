import React,{useState} from 'react';
import {Link} from 'react-router-dom';
import {Eye} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {money} from '../shared/api';
import {SelectionActions} from './selection';

export const image=url=>{if(typeof url==='string'&&/^\/api\/catalog\/public\/media\/[0-9a-f-]{36}$/i.test(url))return url;try{const u=new URL(url);return u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'?u.href:null}catch{return null}};
export function Photo({url,name,metadata,detail=false}){const [failed,setFailed]=useState(false);const src=image(url);const sizes=[...new Map((metadata?.variants||[]).filter(v=>src&&v.url.startsWith(src+'?size=')&&['thumbnail','medium','large'].includes(v.url.split('=')[1])&&Number.isInteger(v.width)&&v.width>0).map(v=>[v.width,v])).values()];const srcSet=sizes.map(v=>v.url+' '+v.width+'w').join(', ');return src&&!failed?<img className="shop-image" src={src} srcSet={srcSet||undefined} sizes={srcSet?(detail?'(max-width: 700px) 95vw, 600px':'(max-width: 600px) 90vw, 300px'):undefined} alt={metadata?.alt_text||name} loading="lazy" decoding="async" referrerPolicy="no-referrer" onError={()=>setFailed(true)}/>:<div className="product-art">◇</div>}
export function Rating({value}){return value!=null?<span className="rating">★ {Number(value).toFixed(1)} / 5</span>:null}
export function Price({product:p}){return <div>{p.promotion&&<div className="row"><span className="pill">{p.promotion.name}</span><del className="muted">{money({...p,cents:p.base_cents})}</del></div>}<p className="price">{money(p)}</p></div>}

export function ProductCard({product:p,onPreview}){
 const {t,locale}=useLocale();
 const name=p.content?.translations?.[locale]?.name||p.name;
 const url=p.thumbnail||p.images?.[0];
 return <article className="store-product">
  <Link to={p.canonical_path||'/products/'+p.id}>
   <div className="store-product-photo">{p.promotion?.name&&<span className="store-product-promo">{p.promotion.name}</span>}<Photo key={url} url={url} name={name} metadata={p.responsive_images?.[url]}/></div>
   <div className="store-product-meta"><span>{p.brand||p.category||'BRO WORLD'}</span><Rating value={p.rating}/></div>
   <h3>{name}</h3>
   <div className="store-product-foot"><strong>{money(p)}{p.promotion&&p.base_cents!=null&&<del>{money({...p,cents:p.base_cents})}</del>}</strong></div>
  </Link>
  <SelectionActions id={p.id}/>
  <div className="catalog-card-actions"><button type="button" className="secondary" onClick={e=>onPreview(p.id,e.currentTarget)}><Eye size={16} aria-hidden="true"/>{t('Découvrir')}</button></div>
 </article>
}
