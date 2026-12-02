import {useLocale} from '../shared/locale';
import {LazyMotion,domAnimation,m,useReducedMotion} from 'motion/react';
import {ChevronLeft,ChevronRight,Maximize2} from 'lucide-react';
import React,{useEffect,useRef,useState} from 'react';
export function ProductGallery({images,name,renderPhoto,thumbnail}){
 const {t}=useLocale();
 const reduced=useReducedMotion();
 const [index,setIndex]=useState(0),[expanded,setExpanded]=useState(false);
 const dialog=useRef(null),trigger=useRef(null);
 const count=images.length,selected=Math.min(index,Math.max(0,count-1));
 const step=delta=>setIndex(i=>(Math.min(i,count-1)+delta+count)%count);
 useEffect(()=>{if(expanded&&dialog.current&&!dialog.current.open)dialog.current.showModal();else if(!expanded&&dialog.current?.open)dialog.current.close()},[expanded]);
 const close=()=>{setExpanded(false);trigger.current?.focus()};
 const arrows=()=>count>1&&<div className="bw-gallery-controls"><button type="button" aria-label={t("Image précédente")} onClick={()=>step(-1)}><ChevronLeft size={20}/></button><span aria-live="polite">{selected+1} / {count}</span><button type="button" aria-label={t("Image suivante")} onClick={()=>step(1)}><ChevronRight size={20}/></button></div>;
 return <section className="product-gallery" aria-label={t("Galerie produit")}><div className="product-gallery-main"><LazyMotion features={domAnimation}><m.div key={selected} initial={reduced?false:{opacity:0.65,y:4}} animate={{opacity:1,y:0}} transition={{duration:reduced?0:0.2}}>{renderPhoto(images[selected])}</m.div></LazyMotion>{count>0&&<button ref={trigger} className="bw-gallery-expand" type="button" onClick={()=>setExpanded(true)}><Maximize2 size={16}/> {t('Agrandir')}</button>}</div>{arrows()}{count>1&&<div className="product-gallery-thumbs" aria-label={t("Choisir une image")}>{images.map((url,i)=><button type="button" key={url} className={selected===i?'active':''} aria-label={t('gallery.image',{number:i+1})} aria-pressed={selected===i} onClick={()=>setIndex(i)}><img src={thumbnail(url)} alt="" loading="lazy" decoding="async" referrerPolicy="no-referrer"/></button>)}</div>}<dialog ref={dialog} className="bw-lightbox" aria-label={t('Galerie')+' : '+name} onClose={close} onKeyDown={e=>{if(count>1&&['ArrowLeft','ArrowRight'].includes(e.key)){e.preventDefault();step(e.key==='ArrowLeft'?-1:1)}}}><div className="bw-lightbox-header"><strong>{name}</strong><button type="button" onClick={close} aria-label={t("Fermer la galerie")}>✕</button></div>{expanded&&<div className="bw-lightbox-image">{renderPhoto(images[selected])}</div>}{arrows()}</dialog></section>;
}
