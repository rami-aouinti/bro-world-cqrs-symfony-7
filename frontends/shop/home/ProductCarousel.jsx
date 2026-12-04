import React,{useEffect,useRef,useState,useId} from 'react';
import {ChevronLeft,ChevronRight} from 'lucide-react';
import {Link} from 'react-router-dom';
import {ProductCard} from '../catalog-product';
import {useLocale} from '../../shared/locale';
export function ProductCarousel({title,products=[],viewAllUrl='/catalog'}){
 const {t}=useLocale(),ref=useRef(null),id=useId(),[edges,setEdges]=useState({start:true,end:false});
 const rows=[...new Map(products.filter(p=>p?.id).map(p=>[p.id,p])).values()].slice(0,10);
 const sync=()=>{const el=ref.current;if(!el)return;const pos=Math.abs(el.scrollLeft);setEdges({start:pos<3,end:pos+el.clientWidth>=el.scrollWidth-3})};
 useEffect(()=>{const el=ref.current;if(!el)return;const observer=new ResizeObserver(sync);observer.observe(el);sync();return()=>observer.disconnect()},[rows.length]);
 const move=direction=>{const el=ref.current;if(!el)return;const rtl=getComputedStyle(el).direction==='rtl';el.scrollBy({left:direction*(rtl?-1:1)*el.clientWidth*.85,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})};
 if(!rows.length)return null;
 return <section className="bw-home-section" aria-labelledby={id}><header className="bw-home-section-head"><h2 id={id}>{t(title)}</h2><Link to={viewAllUrl}>{t('Catalogue')}</Link><div className="bw-home-arrows"><button type="button" aria-label={t('Previous')} disabled={edges.start} onClick={()=>move(-1)}><ChevronLeft/></button><button type="button" aria-label={t('Next')} disabled={edges.end} onClick={()=>move(1)}><ChevronRight/></button></div></header><div className="bw-home-track" ref={ref} onScroll={sync} tabIndex={0}>{rows.map(p=><ProductCard key={p.id} product={p}/>)}</div></section>
}
