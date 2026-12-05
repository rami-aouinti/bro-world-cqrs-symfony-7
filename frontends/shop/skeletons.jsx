import React from 'react';
import {useLocation} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import './skeletons.css';
const Block=({className='',...props})=><div aria-hidden="true" className={'bw-sk '+className} {...props}/>;
const repeat=(n,render)=>Array.from({length:n},(_,i)=>render(i));
function Status({children,className=''}){const {t}=useLocale();return <div className={className} role="status" aria-busy="true" aria-label={t('Chargement…')}>{children}</div>}
export function ProductGridSkeleton({count=10,list=false}){return <Status className={'store-product-grid bw-sk-grid'+(list?' is-list':'')}>{repeat(count,i=><article key={i} className="store-product bw-sk-product" aria-hidden="true"><Block className="bw-sk-photo"/><Block className="bw-sk-line"/><Block className="bw-sk-price"/></article>)}</Status>}
export function ProductSectionSkeleton({title,count=5,carousel=false}){
 const {t}=useLocale();
 return <section className={carousel?'bw-home-section bw-home-carousel':'bw-recent-products'} aria-busy="true"><header className={carousel?'bw-home-carousel-heading':'product-section-heading'}><h2>{t(title)}</h2></header><ProductGridSkeleton count={count}/></section>;
}
function Fields(){return <div className="bw-sk-fields">{repeat(6,i=><div key={i}><Block className="bw-sk-label"/><Block className="bw-sk-input"/></div>)}</div>}
function Rows(){return <div className="bw-sk-rows">{repeat(4,i=><div className="bw-sk-row" key={i}><Block className="bw-sk-icon"/><div><Block className="bw-sk-line"/><Block className="bw-sk-label"/></div><Block className="bw-sk-badge"/></div>)}</div>}
export function StoreSkeleton({kind='rows'}){
 if(kind==='catalog')return <ProductGridSkeleton/>;
 if(kind==='favorites')return <ProductGridSkeleton count={5}/>;
 if(kind==='home')return <div className="bw-home"><Status><Block className="bw-sk-hero"/></Status>{['Featured products','Best sellers'].map(title=><ProductSectionSkeleton key={title} title={title} carousel/>)}</div>;
 return <Status className={'bw-sk-page bw-sk-'+kind}>
 {kind==='profile'&&<><div className="bw-sk-tabs">{repeat(6,i=><Block key={i} className="bw-sk-badge"/>)}</div><Block className="bw-sk-avatar"/><Fields/></>}
 {kind==='fields'&&<><Block className="bw-sk-avatar"/><Fields/></>}
 {kind==='orders'&&<div className="customer-order-grid">{repeat(6,i=><article className="card bw-sk-order" key={i}><Block className="bw-sk-icon"/><Block className="bw-sk-label"/><Block className="bw-sk-line"/><Block className="bw-sk-badge"/></article>)}</div>}
 {kind==='detail'&&<><div className="product-detail-layout"><Block className="bw-sk-detail-photo"/><div className="bw-sk-stack"><Block className="bw-sk-heading"/><Block className="bw-sk-price"/>{repeat(4,i=><Block key={i} className="bw-sk-line"/>)}<Block className="bw-sk-input"/></div></div><Fields/></>}
 {['checkout','cart','order'].includes(kind)&&<div className="bw-sk-columns"><div>{kind==='checkout'?<Fields/>:<Rows/>}</div><div className="card bw-sk-stack"><Block className="bw-sk-heading"/>{repeat(4,i=><Block key={i} className="bw-sk-line"/>)}<Block className="bw-sk-input"/></div></div>}
 {['rows','addresses','compare'].includes(kind)&&<><Rows/>{kind==='addresses'&&<Fields/>}</>}
 </Status>
}
export function RouteSkeleton(){const {pathname}=useLocation();return <StoreSkeleton kind={pathname==='/'?'home':pathname==='/profile'?'profile':pathname==='/orders'?'orders':pathname.startsWith('/orders/')?'order':pathname.startsWith('/products/')?'detail':pathname==='/checkout'?'checkout':pathname==='/cart'?'cart':pathname==='/compare'?'compare':pathname==='/catalog'?'catalog':pathname==='/recent'||pathname==='/favorites'?'favorites':'rows'}/>}
