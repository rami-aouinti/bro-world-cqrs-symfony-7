import React,{useEffect,useState} from 'react';
import {ArrowUp} from 'lucide-react';
import {useLocation} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {themeVariables,useShopConfig} from '../shared/shop-config';
import {StoreHeader} from './store-header';
import {StoreFooter} from './footer';
import './layout.css';

export function StorefrontLayout({children}){
 const {t}=useLocale(),settings=useShopConfig(),{pathname}=useLocation();
 const [showTop,setShowTop]=useState(false);
 const path=pathname.replace(/\/$/,'')||'/';
 const catalog=path==='/catalog',checkout=path==='/checkout';
 useEffect(()=>{
  let frame=0;
  const sync=()=>{if(frame)return;frame=requestAnimationFrame(()=>{frame=0;setShowTop(window.scrollY>500)})};
  sync();window.addEventListener('scroll',sync,{passive:true});
  return()=>{window.removeEventListener('scroll',sync);if(frame)cancelAnimationFrame(frame)};
 },[]);
 return <div className="shop-shell" style={themeVariables(settings)} data-layout={catalog?'catalog':checkout?'checkout':'default'}>
  <a className="bw-store-skip" href="#bw-store-main">{t('Skip to content')}</a>
  <StoreHeader/>
  <main id="bw-store-main" data-scroll-container tabIndex={-1}>{children}</main>
  {!catalog&&<StoreFooter/>}
  {showTop&&<button type="button" className="store-back-top bw-store-back-top" aria-label={t('Retour en haut')} onClick={()=>window.scrollTo({top:0,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})}><ArrowUp size={20} aria-hidden="true"/></button>}
 </div>;
}
