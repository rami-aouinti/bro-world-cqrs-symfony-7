import React,{useState} from 'react';
import {Link} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {money} from '../shared/api';
import {SelectionActions} from './selection';
import {Eye} from 'lucide-react';
import {Modal} from '../shared/components/Modal';
import {Feedback} from '../shared/components/Feedback';
import {useProduct} from './catalog-hooks';
import {AddToCart} from './commerce';
import './smart-storefront.css';
import {saleInfo} from './sale-model';
import {useSaleClock,SaleCountdown} from './sale-countdown';
import './sale.css';

export const image=url=>{if(typeof url==='string'&&/^\/api\/(?:catalog|blog)\/public\/media\/[0-9a-f-]{36}$/i.test(url))return url;try{const u=new URL(url);return u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'?u.href:null}catch{return null}};
export function Photo({url,name,metadata,detail=false}){const [failed,setFailed]=useState(false);const src=image(url);const sizes=[...new Map((metadata?.variants||[]).filter(v=>src&&v.url.startsWith(src+'?size=')&&['thumbnail','medium','large'].includes(v.url.split('=')[1])&&Number.isInteger(v.width)&&v.width>0).map(v=>[v.width,v])).values()];const srcSet=sizes.map(v=>v.url+' '+v.width+'w').join(', ');return src&&!failed?<img className="shop-image" src={src} srcSet={srcSet||undefined} sizes={srcSet?(detail?'(max-width: 700px) 95vw, 600px':'(max-width: 600px) 90vw, 300px'):undefined} alt={metadata?.alt_text||name} loading="lazy" decoding="async" referrerPolicy="no-referrer" onError={()=>setFailed(true)}/>:<div className="product-art">◇</div>}
export function Rating({value}){return value!=null?<span className="rating">★ {Number(value).toFixed(1)} / 5</span>:null}
export function Price({product:p}){const {t}=useLocale();const {sale,expired}=useSaleClock(p);if(expired)return <p className="bw-sale-saving" role="status">{t('Offer ended — refreshing price')}</p>;return <div className={sale?'bw-sale-price':undefined}>{sale&&<div className="row"><span className="pill">{sale.name}</span><del className="muted">{money({...p,cents:p.base_cents})}</del></div>}<p className="price">{money(p)}</p>{sale&&<><small className="bw-sale-saving">{t('You save')} {money({...p,cents:sale.savings})}</small><SaleCountdown endsAt={sale.endsAt}/></>}</div>}

export function ProductCard({product:p}){
 const {locale,t}=useLocale();
 const [preview,setPreview]=useState(false);
 const name=p.content?.translations?.[locale]?.name||p.name;
 const url=p.thumbnail||p.images?.[0];
 const {sale,expired}=useSaleClock(p);
 return <article className="store-product">
  <Link to={p.canonical_path||'/products/'+p.id}>
   <div className="store-product-photo">{sale&&<span className="store-product-promo bw-sale-badge" title={sale.name}>{sale.percent>0?'-'+sale.percent+'%':t("Sale")}</span>}<Photo key={url} url={url} name={name} metadata={p.responsive_images?.[url]}/></div>
   <div className="store-product-info">
    <div className="store-product-meta"><span>{p.brand||p.category||'BRO WORLD'}</span></div>
    <h3>{name}</h3>
    <div className="store-product-foot"><strong className={sale?"bw-sale-current":undefined}>{expired?t("Offer ended — refreshing price"):money(p)}{sale&&<del>{money({...p,cents:p.base_cents})}</del>}</strong></div>{sale&&<SaleCountdown endsAt={sale.endsAt}/>}
   </div>
  </Link>
  <SelectionActions id={p.id} compact/>
  <button type="button" className="bw-quick-view-trigger" aria-label={t('Quick view')+' — '+name} title={t('Quick view')} aria-haspopup="dialog" onClick={()=>setPreview(true)}><Eye size={17} aria-hidden="true"/><span>{t('Quick view')}</span></button>
  {preview&&<QuickView product={p} onClose={()=>setPreview(false)}/>}
 </article>
}

export function QuickView({product:summary,onClose}){
 const {t,locale}=useLocale();
 const {data:product,error,refresh}=useProduct(summary.id);
 const [selected,setSelected]=useState(0);
 const p=product||summary;
 const translated=p.content?.translations?.[locale];
 const name=translated?.name||p.name;
 const images=[...new Set([p.thumbnail,...(p.images||[])].filter(image))];
 const url=images[Math.min(selected,Math.max(0,images.length-1))];
 const path=p.canonical_path||'/products/'+p.id;
 const requiresDetail=Boolean(p.bundle||p.variants?.items?.length);
 return <Modal open onClose={onClose} title="Quick view" wide dismissOnBackdrop className="bw-quick-view">
 <div className="bw-quick-view-grid">
 <div className="bw-quick-view-media"><Photo key={url} url={url} name={name} metadata={p.responsive_images?.[url]} detail/>
 {images.length>1&&<div className="bw-quick-view-thumbs">{images.map((src,i)=><button type="button" key={src} aria-label={t('gallery.image',{number:i+1})} aria-pressed={src===url} onClick={()=>setSelected(i)}><img src={image(src)} alt="" loading="lazy" decoding="async" referrerPolicy="no-referrer"/></button>)}</div>}</div>
 <div className="bw-quick-view-info"><small>{p.brand||p.category||'BRO WORLD'}</small><h2>{name}</h2><Price product={p}/><Rating value={p.rating}/>
 {error?<Feedback title="Page indisponible." onRetry={refresh}/>:!product?<p role="status">{t('Chargement…')}</p>:<><p className="bw-quick-view-description">{translated?.description||p.description}</p>{!requiresDetail&&<AddToCart key={p.id} product={p}/>}</>}
 <Link className="btn secondary bw-quick-view-details" to={path} onClick={onClose}>{t('View product details')}</Link>
 </div></div></Modal>;
}
