import React,{useEffect,useState} from 'react';
import {api} from './api';
import {defaultShopConfig} from './shop-config-defaults';
import './brand-logos.css';

let settingsPromise;
function loadPublicShopSettings(){
 if(!settingsPromise){
  settingsPromise=api('/api/configuration/public/shop')
   .then(payload=>{
    const settings=payload?.settings||{};
    return {
     ...defaultShopConfig,
     ...settings,
     paymentMethods:Array.isArray(settings.paymentMethods)?settings.paymentMethods:defaultShopConfig.paymentMethods,
     shippingCarriers:Array.isArray(settings.shippingCarriers)?settings.shippingCarriers:defaultShopConfig.shippingCarriers
    };
   })
   .catch(()=>defaultShopConfig);
 }
 return settingsPromise;
}

export function useBrandAssets(){
 const [settings,setSettings]=useState(defaultShopConfig);
 useEffect(()=>{
  let active=true;
  loadPublicShopSettings().then(value=>{if(active)setSettings(value)});
  return()=>{active=false};
 },[]);
 return settings;
}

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
