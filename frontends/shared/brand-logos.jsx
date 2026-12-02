import React,{useEffect,useState} from 'react';
import './brand-logos.css';
export {useShopConfig as useBrandAssets} from './shop-config';

function BrandLogo({item}){
 const [failed,setFailed]=useState(false);
 return <span className="bw-brand-logo" role="listitem" aria-label={item.name} title={item.name}>
  {failed
   ? <span className="bw-brand-logo-fallback">{item.name}</span>
   : <img src={item.logoUrl} alt={item.name} loading="lazy" decoding="async" referrerPolicy="no-referrer" onError={()=>setFailed(true)}/>}
 </span>;
}

export function BrandLogoList({items,label}){
 if(!Array.isArray(items)||items.length===0)return null;
 return <div className="bw-brand-logos" role="list" aria-label={label}>
  {items.map(item=><BrandLogo key={item.id} item={item}/>)}
 </div>;
}
