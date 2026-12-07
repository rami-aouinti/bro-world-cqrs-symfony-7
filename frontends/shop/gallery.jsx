import {useLocale} from '../shared/locale';
import {LazyMotion,domAnimation,m,useReducedMotion} from 'motion/react';
import {ChevronLeft,ChevronRight,Maximize2,ZoomIn,ZoomOut,X} from 'lucide-react';
import React,{useEffect,useRef,useState} from 'react';
import {DialogSurface} from '../shared/components/DialogSurface';
import {galleryStep,swipeDirection} from './gallery-model.js';
import './smart-storefront.css';
export function ProductGallery({images,name,renderPhoto,thumbnail}){
 const {t,locale}=useLocale(),rtl=locale==='ar';
 const reduced=useReducedMotion();
 const [index,setIndex]=useState(0),[expanded,setExpanded]=useState(false),[zoom,setZoom]=useState(false);
 const gesture=useRef(null),trigger=useRef(null),thumbs=useRef(null);
 const count=images.length,selected=Math.min(index,Math.max(0,count-1));
 const step=delta=>{setZoom(false);setIndex(i=>galleryStep(i,delta,count))};
 const select=i=>{setZoom(false);setIndex(i)};
 const close=()=>{setExpanded(false);setZoom(false);requestAnimationFrame(()=>trigger.current?.focus())};
 useEffect(()=>{const el=thumbs.current,child=el?.children[selected];if(el&&child){const a=el.getBoundingClientRect(),b=child.getBoundingClientRect();if(b.left<a.left||b.right>a.right||b.top<a.top||b.bottom>a.bottom)child.scrollIntoView({block:'nearest',inline:'nearest',behavior:'auto'})}},[selected]);
 const keyDown=e=>{if(count>1&&['ArrowLeft','ArrowRight'].includes(e.key)){e.preventDefault();step((e.key==='ArrowRight'?1:-1)*(rtl?-1:1))}};
 const swipe={
 onPointerDown:e=>{if(e.pointerType==='touch'&&!zoom)gesture.current={id:e.pointerId,x:e.clientX,y:e.clientY}},
 onPointerUp:e=>{const start=gesture.current;gesture.current=null;if(start?.id===e.pointerId&&count>1){const delta=swipeDirection(e.clientX-start.x,e.clientY-start.y,rtl);if(delta)step(delta)}},
 onPointerCancel:()=>{gesture.current=null}
 };
 const Previous=rtl?ChevronRight:ChevronLeft,Next=rtl?ChevronLeft:ChevronRight;
 const arrows=()=>count>1&&<div className="bw-gallery-controls"><button type="button" aria-label={t("Image précédente")} onClick={()=>step(-1)}><Previous size={20} aria-hidden="true"/></button><span aria-live="polite">{selected+1} / {count}</span><button type="button" aria-label={t("Image suivante")} onClick={()=>step(1)}><Next size={20} aria-hidden="true"/></button></div>;
 return <section className="product-gallery" aria-label={t("Galerie produit")}>
 <div className="product-gallery-main bw-gallery-touch" {...swipe}><LazyMotion features={domAnimation}><m.div key={selected} initial={reduced?false:{opacity:0.65,y:4}} animate={{opacity:1,y:0}} transition={{duration:reduced?0:0.2}}>{renderPhoto(images[selected])}</m.div></LazyMotion>{count>0&&<button ref={trigger} className="bw-gallery-expand" type="button" onClick={()=>setExpanded(true)}><Maximize2 size={16}/> {t('Agrandir')}</button>}</div>
 {arrows()}{count>1&&<div ref={thumbs} className="product-gallery-thumbs" aria-label={t("Choisir une image")}>{images.map((url,i)=><button type="button" key={url} className={selected===i?'active':''} aria-label={t('gallery.image',{number:i+1})} aria-pressed={selected===i} onClick={()=>select(i)}><img src={thumbnail(url)} alt="" loading="lazy" decoding="async" referrerPolicy="no-referrer"/></button>)}</div>}
 <DialogSurface open={expanded} onClose={close} dismissOnBackdrop className="bw-lightbox bw-advanced-lightbox" aria-label={t('Galerie')+' : '+name} onKeyDown={keyDown}>
 <div className="bw-lightbox-header"><strong>{name}</strong><div className="bw-gallery-tools"><button type="button" className="secondary" aria-label={t(zoom?'Zoom out':'Zoom in')} aria-pressed={zoom} onClick={()=>setZoom(v=>!v)}>{zoom?<ZoomOut size={20}/>:<ZoomIn size={20}/>}</button><button type="button" className="secondary" onClick={close} aria-label={t("Fermer la galerie")}><X size={20}/></button></div></div>
 {expanded&&<div key={selected} className="bw-lightbox-image bw-gallery-touch" data-zoom={zoom} {...swipe}><div className="bw-gallery-zoom-content">{renderPhoto(images[selected])}</div></div>}{arrows()}
 </DialogSurface></section>;
}
