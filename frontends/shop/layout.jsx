import {motion,useReducedMotion,useAnimationControls} from 'motion/react';
import React,{useEffect,useState} from 'react';
import {ArrowUp} from 'lucide-react';
import {useLocation} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {themeVariables,useShopConfig} from '../shared/shop-config';
import {StoreHeader} from './store-header';
import {LuxuryHeader} from './themes/luxury/Header.jsx';
import {MarketplaceHeader} from './themes/marketplace/Header.jsx';
import {NextHeader} from './themes/next/Header.jsx';
import {StoreFooter} from './footer';
import './layout.css';
import {PREVIEW_READY,readPreview} from '../shared/theme-preview.js';
import {resolveTheme,isTheme} from './themes/registry.js';
import './themes/variants.css';
import './themes/premium-chrome.css';
import './themes/premium-catalog.css';
import './themes/custom-tokens.css';
import './themes/luxury/accessibility.css';
import {themeTokens,tokenVariables} from '../shared/storefront-tokens.js';
import {readableInk} from '../shared/theme-model.js';
import {StorefrontThemeProvider,ThemeSlot} from './themes/context.jsx';
import {storefrontThemeForPath} from './themes/slots.js';

export function StorefrontLayout({children}){
 const {t}=useLocale(),settings=useShopConfig(),{pathname,search}=useLocation();
 const queryPreview=new URLSearchParams(search).get('themePreview');
 const [draftPreview,setDraftPreview]=useState(null);
 const [navigationPreview,setNavigationPreview]=useState(()=>isTheme(queryPreview)?queryPreview:null);
 useEffect(()=>{if(isTheme(queryPreview))setNavigationPreview(queryPreview);else if(queryPreview!==null)setNavigationPreview(null)},[queryPreview]);
 useEffect(()=>{
  if(window.parent===window)return;
  const receive=event=>{const message=readPreview(event,window.location.origin,window.parent);if(message)setDraftPreview(message)};
  window.addEventListener('message',receive);
  window.parent.postMessage({type:PREVIEW_READY},window.location.origin);
  return()=>window.removeEventListener('message',receive);
 },[]);
 // Draft iframe appearance is temporary: never persist an Admin preview preference.
 useEffect(()=>{
  if(!draftPreview?.appearance||window.parent===window)return;
  const root=document.documentElement;
  const previous=root.getAttribute('data-theme');
  const appearance=draftPreview.appearance;
  root.setAttribute('data-theme',appearance);
  const observer=new MutationObserver(()=>{
   if(root.getAttribute('data-theme')!==appearance)root.setAttribute('data-theme',appearance);
  });
  observer.observe(root,{attributes:true,attributeFilter:['data-theme']});
  return()=>{observer.disconnect();if(previous===null)root.removeAttribute('data-theme');else root.setAttribute('data-theme',previous)};
 },[draftPreview?.appearance]);
 const storefrontTheme=resolveTheme({preview:draftPreview?.theme||(isTheme(queryPreview)?queryPreview:queryPreview===null?navigationPreview:null),configured:settings.storefrontTheme});
 const [showTop,setShowTop]=useState(false);
 const path=pathname.replace(/\/$/,'')||'/';
 const catalog=path==='/catalog',checkout=path==='/checkout';
 const accountWorkspace=path==='/profile'||path==='/orders'||path.startsWith('/orders/');
 const hideFooter=catalog||path==='/sale'||accountWorkspace||(storefrontTheme==='next'&&['/brands','/gift-cards'].includes(path));
 useEffect(()=>{
  let frame=0;
  const sync=()=>{if(frame)return;frame=requestAnimationFrame(()=>{frame=0;setShowTop(window.scrollY>500)})};
  sync();window.addEventListener('scroll',sync,{passive:true});
  return()=>{window.removeEventListener('scroll',sync);if(frame)cancelAnimationFrame(frame)};
 },[]);
 const activeTheme=storefrontThemeForPath(path,storefrontTheme);
 const custom=path!=='/connect'&&!path.startsWith('/connect/')&&(draftPreview?.theme===activeTheme?draftPreview.tokens:settings.storefrontTokens?.[activeTheme]);
 const tokens=themeTokens(activeTheme,custom);
 return <StorefrontThemeProvider theme={activeTheme}><div className="shop-shell" data-storefront-theme={activeTheme} data-storefront-area={path==='/connect'||path.startsWith('/connect/')?'connect':'shop'} data-custom-tokens={custom?true:undefined} style={{...themeVariables(settings),...(custom?{...tokenVariables(tokens),'--bw-custom-ink':readableInk(tokens.accent)}:{})}} data-layout={accountWorkspace?'account':catalog?'catalog':checkout?'checkout':'default'}>
  <a className="bw-store-skip" href="#bw-store-main">{t('Skip to content')}</a>
  <ThemeSlot name="header" fallback={activeTheme==='luxury'?LuxuryHeader:activeTheme==='marketplace'&&path!=='/connect'&&!path.startsWith('/connect/')?MarketplaceHeader:activeTheme==='next'?NextHeader:StoreHeader}/>
  <main id="bw-store-main" data-scroll-container tabIndex={-1}><RouteMotion pathname={path}>{children}</RouteMotion></main>
  {!hideFooter&&<ThemeSlot name="footer" fallback={StoreFooter}/>}
  {showTop&&<button type="button" className="store-back-top bw-store-back-top" aria-label={t('Retour en haut')} onClick={()=>window.scrollTo({top:0,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})}><ArrowUp size={20} aria-hidden="true"/></button>}
 </div></StorefrontThemeProvider>;
}

/** Animate the existing content in place: do not remount routes or checkout state. */
function RouteMotion({pathname,children}){
 const reduced=useReducedMotion(),controls=useAnimationControls();
 const previous=React.useRef(pathname);
 useEffect(()=>{
  if(previous.current===pathname)return;
  previous.current=pathname;
  if(reduced||pathname==='/checkout'||pathname.startsWith('/orders/')){controls.set({opacity:1});return}
  controls.set({opacity:.75});
  void controls.start({opacity:1,transition:{duration:.16,ease:'easeOut'}});
  return()=>controls.stop();
 },[pathname,reduced,controls]);
 return <motion.div className="bw-route-motion" initial={false} animate={controls}>{children}</motion.div>;
}
