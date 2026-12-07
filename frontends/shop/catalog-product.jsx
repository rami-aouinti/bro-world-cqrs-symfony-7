import React,{useState,useRef,useEffect,useId} from 'react';
import {Link} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {money} from '../shared/api';
import {SelectionActions} from './selection';
import {Eye,ChevronDown,X} from 'lucide-react';
import {Modal} from '../shared/components/Modal';
import {Feedback} from '../shared/components/Feedback';
import {useProduct} from './catalog-hooks';
import {AddToCart,CardCartButton} from './commerce';
import {useQuery} from '@tanstack/react-query';
import {api} from '../shared/api';
import {createPortal} from 'react-dom';
import {RatingStars} from './review-presentation';
import {ratingDistribution} from './review-model';
import './reviews.css';
import './product-card.css';
import './smart-storefront.css';
import {useSaleClock,SaleCountdown} from './sale-countdown';
import './sale.css';
import {ThemeSlot,useStorefrontTheme} from './themes/context.jsx';
import './themes/premium-cards.css';
import {LuxuryProductCard} from './themes/luxury/ProductCard.jsx';
import {MarketplaceProductCard} from './themes/marketplace/ProductCard.jsx';
import {NextProductCard} from './themes/next/ProductCard.jsx';

export const image=url=>{if(typeof url==='string'&&/^\/api\/(?:catalog|blog)\/public\/media\/[0-9a-f-]{36}$/i.test(url))return url;try{const u=new URL(url);return u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'?u.href:null}catch{return null}};
export function Photo({url,name,metadata,detail=false,priority=false}){const [failedSrc,setFailedSrc]=useState(null);const src=image(url);const failed=failedSrc===src;const sizes=[...new Map((metadata?.variants||[]).filter(v=>src&&v.url.startsWith(src+'?size=')&&['thumbnail','medium','large'].includes(v.url.split('=')[1])&&Number.isInteger(v.width)&&v.width>0).map(v=>[v.width,v])).values()];const srcSet=sizes.map(v=>v.url+' '+v.width+'w').join(', ');return src&&!failed?<img className="shop-image" src={src} srcSet={srcSet||undefined} sizes={srcSet?(detail?'(max-width: 700px) 95vw, 600px':'(max-width: 600px) 90vw, 300px'):undefined} alt={metadata?.alt_text||name} loading={priority?'eager':'lazy'} fetchPriority={priority?'high':undefined} decoding="async" referrerPolicy="no-referrer" onError={()=>setFailedSrc(src)}/>:<div className="product-art" role="img" aria-label={name||'Product image'}>◇</div>}
export function Rating({value}){return value!=null?<span className="rating">★ {Number(value).toFixed(1)} / 5</span>:null}
export function Price({product:p}){const {t}=useLocale();const {sale,expired}=useSaleClock(p);if(expired)return <p className="bw-sale-saving" role="status">{t('Offer ended — refreshing price')}</p>;return <div className={sale?'bw-sale-price':undefined}>{sale&&<div className="row"><span className="pill">{sale.name}</span><del className="muted">{money({...p,cents:p.base_cents})}</del></div>}<p className="price">{money(p)}</p>{sale&&<><small className="bw-sale-saving">{t('You save')} {money({...p,cents:sale.savings})}</small><SaleCountdown endsAt={sale.endsAt}/></>}</div>}

function CardPrice({product,locale}){
 const parts=new Intl.NumberFormat(locale,{style:'currency',currency:product.currency}).formatToParts(Number(product.cents)/100);
 return <span className="bw-card-price" aria-label={money(product)}>{parts.map((part,i)=><span key={i} aria-hidden="true" className={'bw-card-price-'+part.type}>{part.value}</span>)}</span>
}
function CardRating({product,path}){
 const {t,locale}=useLocale(),[open,setOpen]=useState(false),[position,setPosition]=useState(null),trigger=useRef(null),panel=useRef(null),timer=useRef(null),id=useId();
 const query=useQuery({queryKey:['card-review-summary',product.id],enabled:open,queryFn:({signal})=>api('/api/catalog/public/reviews/'+encodeURIComponent(product.id)+'?page=1',{signal}),staleTime:120000,retry:1});
 const raw=product.rating,valid=raw!=null&&raw!==''&&Number.isFinite(Number(raw))&&Number(raw)>0&&Number(raw)<=5;
 const data=query.data,total=Number(data?.total)||0,counts=ratingDistribution(data),rating=total>0?Number(data.average):Number(raw);
 const format=new Intl.NumberFormat(locale,{maximumFractionDigits:1,minimumFractionDigits:1});
 function cancel(){clearTimeout(timer.current)}
 function close(){cancel();setOpen(false)}
 function show(){cancel();const r=trigger.current?.getBoundingClientRect();if(!r)return;const width=Math.min(320,window.innerWidth-24);setPosition({left:Math.max(12,Math.min(r.left,window.innerWidth-width-12)),top:r.bottom+8,width,maxHeight:Math.max(140,window.innerHeight-r.bottom-20),above:window.innerHeight-r.bottom<330&&r.top>330,bottom:window.innerHeight-r.top+8});setOpen(true)}
 function later(){cancel();timer.current=setTimeout(()=>setOpen(false),180)}
 useEffect(()=>()=>clearTimeout(timer.current),[]);
 useEffect(()=>{if(!open)return;const dismiss=e=>{if(!trigger.current?.contains(e.target)&&!panel.current?.contains(e.target))close()};const key=e=>{if(e.key==='Escape'){close();trigger.current?.focus()}};window.addEventListener('pointerdown',dismiss);window.addEventListener('keydown',key);window.addEventListener('scroll',close,true);window.addEventListener('resize',close);return()=>{window.removeEventListener('pointerdown',dismiss);window.removeEventListener('keydown',key);window.removeEventListener('scroll',close,true);window.removeEventListener('resize',close)}},[open]);
 if(!valid)return null;
 return <div className="bw-card-rating"><button type="button" ref={trigger} aria-expanded={open} aria-controls={open?id:undefined} className="bw-card-rating-trigger" onMouseEnter={show} onMouseLeave={later} onFocus={show} onBlur={later} onClick={()=>open?close():show()}><span>{format.format(rating)}</span><RatingStars rating={rating}/><ChevronDown size={13}/>{total>0&&<span>({total})</span>}</button>{open&&position&&createPortal(<div ref={panel} id={id} className="bw-card-rating-popover" style={{left:position.left,width:position.width,...(position.above?{bottom:position.bottom,maxHeight:position.bottom?window.innerHeight-position.bottom-12:undefined}:{top:position.top,maxHeight:position.maxHeight})}} onMouseEnter={cancel} onMouseLeave={later} onFocusCapture={cancel} onBlurCapture={e=>{if(!e.currentTarget.contains(e.relatedTarget))later()}}><div className="bw-card-rating-head"><RatingStars rating={rating}/><strong>{format.format(rating)} / 5</strong><button type="button" aria-label={t('Fermer')} onClick={close}><X size={18}/></button></div>{query.isPending?<p role="status">{t('Chargement…')}</p>:query.isError?<p>{t('Page indisponible.')}</p>:<><p>{t('reviews.approved',{count:total})}</p>{total>0&&counts&&<div className="bw-card-rating-bars">{[5,4,3,2,1].map(n=><div key={n}><span>{n} ★</span><span className="bw-card-rating-track"><span style={{width:counts[n-1]/total*100+'%'}}/></span><span>{new Intl.NumberFormat(locale,{style:'percent',maximumFractionDigits:0}).format(counts[n-1]/total)}</span></div>)}</div>}</>}<Link to={path+'#bw-reviews-heading'} onClick={close}>{t('Avis clients')} ›</Link></div>,document.body)}</div>
}
export function ProductCard(props){return <ThemeSlot name="productCard" fallback={DefaultProductCard} {...props}/>}
function DefaultProductCard({product:p}){
 const {locale,t}=useLocale(),[preview,setPreview]=useState(false),theme=useStorefrontTheme();
 const name=p.content?.translations?.[locale]?.name||p.name;
 const chars=Array.from(name||''),shortName=chars.length>75?chars.slice(0,75).join('').trimEnd()+'…':name;
 const url=p.thumbnail||p.images?.[0],path=p.canonical_path||'/products/'+p.id;
 const {sale,expired}=useSaleClock(p);
 const photo=<div className="store-product-photo">{sale&&<span className="store-product-promo bw-sale-badge" title={sale.name}>{sale.percent>0?'-'+sale.percent+'%':t("Sale")}</span>}<Photo key={url} url={url} name={name} metadata={p.responsive_images?.[url]}/></div>;
 const identity=<div className="store-product-info"><div className="store-product-meta"><span>{p.brand||p.category||'BRO WORLD'}</span></div><h3 title={name}>{shortName}</h3></div>;
 const rating=<CardRating product={p} path={path}/>;
 const price=<div className="bw-card-price-row">{expired?<small>{t("Offer ended — refreshing price")}</small>:<CardPrice product={p} locale={locale}/>}{sale&&<del>{money({...p,cents:p.base_cents})}</del>}</div>;
 const countdown=sale&&<SaleCountdown endsAt={sale.endsAt}/>;
 const quick=<button type="button" className="bw-card-eye" aria-label={t('Quick view')+' — '+name} title={t('Quick view')} aria-haspopup="dialog" onClick={()=>setPreview(true)}><Eye size={20} aria-hidden="true"/></button>;
 const cart=<CardCartButton product={p} expired={expired} onConfigure={()=>setPreview(true)}/>;
 const selection=<SelectionActions id={p.id} compact/>;
 const dialog=preview&&<QuickView product={p} onClose={()=>setPreview(false)}/>;
 if(theme==='luxury')return <LuxuryProductCard {...{path,name,photo,identity,rating,price,countdown,quick,cart,selection,dialog}}/>;
 if(theme==='marketplace')return <MarketplaceProductCard {...{path,name,photo,identity,rating,price,countdown,quick,cart,selection,dialog}} savings={sale&&sale.savings>0?money({...p,cents:sale.savings}):null}/>;
 if(theme==='next')return <NextProductCard {...{path,name,photo,identity,rating,price,countdown,quick,cart,selection,dialog}} savings={sale&&sale.savings>0?money({...p,cents:sale.savings}):null}/>;
 return <article className={'store-product bw-product-card bw-card-theme-'+theme} data-card-theme={theme}>
  <Link to={path} className="bw-card-product-link">{photo}{identity}</Link>
  <div className="bw-card-details">{theme==='luxury'?<>{price}{rating}</>:<>{rating}{price}</>}{countdown}</div>
  {selection}
  <div className="bw-card-footer">{quick}{cart}</div>
  {dialog}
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
