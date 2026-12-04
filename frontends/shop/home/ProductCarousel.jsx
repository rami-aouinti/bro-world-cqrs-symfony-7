import React,{useEffect,useRef,useState,useId} from 'react';
import {ChevronLeft,ChevronRight} from 'lucide-react';
import {ProductCard} from '../catalog-product';
import {useLocale} from '../../shared/locale';

export function ProductCarousel({title,products=[]}){
 const {t,locale}=useLocale(),ref=useRef(null),id=useId(),[edges,setEdges]=useState({start:true,end:true});
 const rows=[...new Map((Array.isArray(products)?products:[]).filter(p=>p?.id).map(p=>[p.id,p])).values()].slice(0,10);
 const rtl=locale==='ar';
 const sync=()=>{const el=ref.current;if(!el)return;const pos=Math.abs(el.scrollLeft);setEdges({start:pos<3,end:pos+el.clientWidth>=el.scrollWidth-3})};
 useEffect(()=>{const el=ref.current;if(!el)return;const observer=new ResizeObserver(sync);observer.observe(el);sync();return()=>observer.disconnect()},[rows.length,locale]);
 const move=direction=>{const el=ref.current;if(!el)return;const rtl=getComputedStyle(el).direction==='rtl';const step=el.firstElementChild?.getBoundingClientRect().width||el.clientWidth;const gap=parseFloat(getComputedStyle(el).columnGap)||0;el.scrollBy({left:direction*(rtl?-1:1)*(step+gap),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})};
 if(!rows.length)return null;
 const Previous=rtl?ChevronRight:ChevronLeft,Next=rtl?ChevronLeft:ChevronRight;
 return <section className="bw-home-section bw-home-carousel" aria-labelledby={id}>
  <header className="bw-home-carousel-heading"><h2 id={id}>{t(title)}</h2></header>
  <div className="bw-home-carousel-shell">
   <button type="button" className="bw-home-side-arrow bw-home-side-arrow--previous" aria-label={t('Previous')} aria-controls={id+'-track'} disabled={edges.start} onClick={()=>move(-1)}><Previous aria-hidden="true"/></button>
   <div id={id+'-track'} className="bw-home-track" ref={ref} onScroll={sync} tabIndex={0} role="group" aria-labelledby={id}>{rows.map(p=><ProductCard key={p.id} product={p}/>)}</div>
   <button type="button" className="bw-home-side-arrow bw-home-side-arrow--next" aria-label={t('Next')} aria-controls={id+'-track'} disabled={edges.end} onClick={()=>move(1)}><Next aria-hidden="true"/></button>
  </div>
 </section>
}
