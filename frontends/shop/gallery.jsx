import React,{useEffect,useRef,useState} from 'react';
export function ProductGallery({images,name,renderPhoto,thumbnail}){
 const [index,setIndex]=useState(0),[expanded,setExpanded]=useState(false);
 const dialog=useRef(null),trigger=useRef(null);
 const count=images.length,selected=Math.min(index,Math.max(0,count-1));
 const step=delta=>setIndex(i=>(Math.min(i,count-1)+delta+count)%count);
 useEffect(()=>{if(expanded&&dialog.current&&!dialog.current.open)dialog.current.showModal();else if(!expanded&&dialog.current?.open)dialog.current.close()},[expanded]);
 const close=()=>{setExpanded(false);trigger.current?.focus()};
 const arrows=()=>count>1&&<div className="bw-gallery-controls"><button type="button" aria-label="Image précédente" onClick={()=>step(-1)}>‹</button><span aria-live="polite">{selected+1} / {count}</span><button type="button" aria-label="Image suivante" onClick={()=>step(1)}>›</button></div>;
 return <section className="product-gallery" aria-label="Galerie produit"><div className="product-gallery-main">{renderPhoto(images[selected])}{count>0&&<button ref={trigger} className="bw-gallery-expand" type="button" onClick={()=>setExpanded(true)}>⤢ Agrandir</button>}</div>{arrows()}{count>1&&<div className="product-gallery-thumbs" aria-label="Choisir une image">{images.map((url,i)=><button type="button" key={url} className={selected===i?'active':''} aria-label={'Afficher l’image '+(i+1)} aria-pressed={selected===i} onClick={()=>setIndex(i)}><img src={thumbnail(url)} alt="" loading="lazy" decoding="async" referrerPolicy="no-referrer"/></button>)}</div>}<dialog ref={dialog} className="bw-lightbox" aria-label={'Galerie : '+name} onClose={close} onKeyDown={e=>{if(count>1&&['ArrowLeft','ArrowRight'].includes(e.key)){e.preventDefault();step(e.key==='ArrowLeft'?-1:1)}}}><div className="bw-lightbox-header"><strong>{name}</strong><button type="button" onClick={close} aria-label="Fermer la galerie">✕</button></div>{expanded&&<div className="bw-lightbox-image">{renderPhoto(images[selected])}</div>}{arrows()}</dialog></section>;
}
