import React,{useEffect,useRef} from 'react';
import {Link} from 'react-router-dom';
import {ArrowRight} from 'lucide-react';
import {useLocale} from '../../shared/locale';
import {image} from '../catalog-product';

function track(id,type){
 if(!/^[a-f0-9-]{36}$/i.test(id)||navigator.globalPrivacyControl===true||navigator.doNotTrack==='1')return;
 void fetch('/api/marketing/public/campaigns/'+encodeURIComponent(id)+'/events',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({type}),credentials:'omit',keepalive:true}).catch(()=>{});
}
export function CampaignCard({campaign:c}){
 const {t,locale}=useLocale(),ref=useRef(null),seen=useRef(false);
 useEffect(()=>{
  if(!ref.current||typeof IntersectionObserver==='undefined')return;
  let timer;
  const observer=new IntersectionObserver(entries=>{
   clearTimeout(timer);
   if(entries.some(entry=>entry.isIntersecting&&entry.intersectionRatio>=.5)&&!seen.current){
    timer=setTimeout(()=>{if(document.visibilityState==='visible'&&!seen.current){seen.current=true;track(c.id,'impression');observer.disconnect()}},1000);
   }
  },{threshold:.5});
  observer.observe(ref.current);return()=>{clearTimeout(timer);observer.disconnect()};
 },[c.id]);
 const target=typeof c.target==='string'&&/^\/catalog(?:\?|$)/.test(c.target)?c.target:'/catalog';
 return <article ref={ref}>{(image(c.image)||image(c.mobile_image))&&<picture>{image(c.mobile_image)&&<source media="(max-width: 600px)" srcSet={image(c.mobile_image)}/>}<img className="bw-home-campaign-image" src={image(c.image)||image(c.mobile_image)} alt="" loading="lazy"/></picture>}<h3>{c.translations?.[locale]?.name||c.name}</h3>{(c.translations?.[locale]?.description||c.description)&&<p>{c.translations?.[locale]?.description||c.description}</p>}<Link to={target} onClick={()=>track(c.id,'click')}>{c.translations?.[locale]?.cta||t('Catalogue')} <ArrowRight size={16}/></Link></article>;
}
