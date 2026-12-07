import React,{useState} from 'react';
import {Link} from 'react-router-dom';
import {ArrowRight,ChevronLeft,ChevronRight,Gift,Tags,LayoutGrid} from 'lucide-react';
import {useLocale} from '../../shared/locale';
import {resolveHero,heroImage} from './hero-model.js';
import './premium.css';

function useHero(slides){
 const {t,locale}=useLocale(),[index,setIndex]=useState(0);
 const {slide,position,count,target}=resolveHero(slides,index);
 const localized=slide.translations?.[locale]||{};
 return {t,position,count,target,src:heroImage(slide.image),mobile:heroImage(slide.mobile_image),title:localized.title||t(slide.title||'Discover our collection'),subtitle:localized.subtitle||t(slide.subtitle||'Find your next favorite product'),cta:localized.cta||t('Catalogue'),previous:()=>setIndex((position+count-1)%count),next:()=>setIndex((position+1)%count)};
}
function Picture({hero:h}){return h.src||h.mobile?<picture><source media="(max-width:600px)" srcSet={h.mobile||h.src}/><img src={h.src||h.mobile} alt="" fetchPriority="high"/></picture>:null}
function Controls({hero:h}){return h.count>1?<div className="bw-premium-controls"><button type="button" aria-label={h.t('Previous')} onClick={h.previous}><ChevronLeft/></button><span aria-live="polite">{h.position+1} / {h.count}</span><button type="button" aria-label={h.t('Next')} onClick={h.next}><ChevronRight/></button></div>:null}
function Copy({hero:h,brand}){return <div className="bw-premium-copy"><small>{brand}</small><h1>{h.title}</h1><p>{h.subtitle}</p><Link className="btn" to={h.target}>{h.cta}<ArrowRight size={18}/></Link></div>}
function Shortcuts({hero:h}){return <nav className="bw-premium-shortcuts" aria-label={h.t('Catalogue')}>{[['/catalog','Catalogue',LayoutGrid],['/sale','Sale',Tags],['/gift-cards','Gift Cards',Gift]].map(([to,label,Icon])=><Link key={to} to={to}><Icon size={24} aria-hidden="true"/><strong>{h.t(label)}</strong><ArrowRight size={16} aria-hidden="true"/></Link>)}</nav>}
export function MarketplaceHero({slides}){const h=useHero(slides);return <div className="bw-premium-market"><section className="bw-premium-market-banner" aria-label={h.t('Home')}><Picture hero={h}/><Copy hero={h} brand="BRO WORLD"/><Controls hero={h}/></section><Shortcuts hero={h}/></div>}
export function LuxuryHero({slides}){const h=useHero(slides);return <section className="bw-premium-luxury" aria-label={h.t('Home')}><div className="bw-premium-editorial"><Copy hero={h} brand="BRO WORLD / LUXURY"/><Controls hero={h}/></div><div className="bw-premium-editorial-image"><Picture hero={h}/></div></section>}
export function NextHero({slides}){const h=useHero(slides);return <div className="bw-premium-next"><section className="bw-premium-next-copy" aria-label={h.t('Home')}><Copy hero={h} brand="BRO WORLD / NEXT"/><Controls hero={h}/></section><div className="bw-premium-next-image"><Picture hero={h}/></div><Shortcuts hero={h}/></div>}
