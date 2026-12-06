import React,{useEffect,useState,useId} from 'react';
import {ChevronLeft,ChevronRight} from 'lucide-react';
import useEmblaCarousel from 'embla-carousel-react';
import {useReducedMotion} from 'motion/react';
import {ProductCard} from '../catalog-product';
import {useLocale} from '../../shared/locale';
import './home.css';

const campaignBandTitles=new Set(["Featured products","Récemment consultés","Recently viewed","New arrivals","Best sellers"]);

export function ProductCarousel({title,products=[],kicker,action}){
 const {t,locale}=useLocale(),id=useId(),reduced=useReducedMotion();
 const rows=[...new Map((Array.isArray(products)?products:[]).filter(p=>p?.id).map(p=>[p.id,p])).values()].slice(0,10);
 const rtl=locale==='ar';
 const [viewport,embla]=useEmblaCarousel({align:'start',containScroll:'trimSnaps',direction:rtl?'rtl':'ltr',loop:false,watchDrag:(_api,event)=>!event.target.closest('button,input,select,textarea,dialog')});
 const [edges,setEdges]=useState({start:true,end:true,progress:0});
 useEffect(()=>{if(!embla)return;const sync=()=>setEdges({start:!embla.canScrollPrev(),end:!embla.canScrollNext(),progress:embla.scrollProgress()});sync();embla.on('select',sync).on('reInit',sync).on('scroll',sync);return()=>{embla.off('select',sync).off('reInit',sync).off('scroll',sync)}},[embla]);
 if(!rows.length)return null;
 const Previous=rtl?ChevronRight:ChevronLeft,Next=rtl?ChevronLeft:ChevronRight;
 const move=delta=>delta<0?embla?.scrollPrev(Boolean(reduced)):embla?.scrollNext(Boolean(reduced));
 return <section className="bw-home-section bw-home-carousel" aria-labelledby={id}>
 <div className={"bw-home-carousel-heading bw-embla-heading"+(campaignBandTitles.has(title)&&!action?" bw-home-campaign-band":"")}><div>{kicker&&<span className="store-kicker">{t(kicker)}</span>}<h2 id={id}>{t(title)}</h2></div>{action}</div>
 <div className="bw-home-carousel-shell">
 <button type="button" className="bw-home-side-arrow bw-home-side-arrow--previous" aria-label={t('Previous')} aria-controls={id+'-track'} disabled={edges.start} onClick={()=>move(-1)}><Previous aria-hidden="true"/></button>
 <div className="bw-embla-viewport" ref={viewport} dir={rtl?'rtl':'ltr'} tabIndex={0} role="group" aria-labelledby={id} onKeyDown={e=>{if(e.target!==e.currentTarget||!['ArrowLeft','ArrowRight'].includes(e.key))return;e.preventDefault();move((e.key==='ArrowRight'?1:-1)*(rtl?-1:1))}}>
 <div id={id+'-track'} className="bw-embla-track">{rows.map(p=><div className="bw-embla-slide" key={p.id}><ProductCard product={p}/></div>)}</div></div>
 <button type="button" className="bw-home-side-arrow bw-home-side-arrow--next" aria-label={t('Next')} aria-controls={id+'-track'} disabled={edges.end} onClick={()=>move(1)}><Next aria-hidden="true"/></button>
 </div>{!(edges.start&&edges.end)&&<div className="bw-embla-progress" aria-hidden="true"><span style={{transform:'translateX('+Math.min(100,Math.max(0,edges.progress*100))*(rtl?-1:1)+'%)'}}/></div>}
 </section>;
}
