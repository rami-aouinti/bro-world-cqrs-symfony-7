import React,{useState} from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,ArrowLeft,ArrowRight} from 'lucide-react';
import {motion,useReducedMotion} from 'motion/react';
import {useLocale} from '../../../shared/locale';
import {Photo,ProductCard,image} from '../../catalog-product';
import {CampaignCard} from '../../home/CampaignCard';
import {ProductGridSkeleton} from '../../skeletons';
import {resolveHero} from '../hero-model.js';
import './luxury-home.css';

function EditorialHero({slides,featured}){
 const {t,locale}=useLocale(),[index,setIndex]=useState(0),reduced=useReducedMotion();
 const {slide,position,count,target}=resolveHero(slides,index);
 const localized=slide.translations?.[locale]||{};
 const src=image(slide.image)||image(featured[0]?.thumbnail||featured[0]?.images?.[0]),mobile=image(slide.mobile_image)||src;
 return <section className="lx-editorial-hero">
 <div className="lx-editorial-copy"><span className="lx-eyebrow">BRO WORLD / {t('luxury.edit')}</span><motion.div key={position} initial={reduced?false:{opacity:0,y:12}} animate={{opacity:1,y:0}} transition={{duration:reduced?0:.45}}>
 <h1>{localized.title||t(slide.title||'Discover our collection')}</h1><p>{localized.subtitle||t(slide.subtitle||'Find your next favorite product')}</p></motion.div>
 <Link className="lx-editorial-link" to={target}>{localized.cta||t('Catalogue')} <ArrowUpRight size={20}/></Link>
 {count>1&&<div className="lx-editorial-pagination"><button type="button" aria-label={t('Previous')} onClick={()=>setIndex((position+count-1)%count)}><ArrowLeft size={18}/></button><span aria-live="polite">{String(position+1).padStart(2,'0')} / {String(count).padStart(2,'0')}</span><button type="button" aria-label={t('Next')} onClick={()=>setIndex((position+1)%count)}><ArrowRight size={18}/></button></div>}</div>
 <div className="lx-editorial-visual">{src?<picture key={src}><source media="(max-width:680px)" srcSet={mobile}/><img src={src} alt="" fetchPriority="high"/></picture>:<span aria-hidden="true" className="lx-monogram">BW</span>}<span className="lx-edition-mark">BRO WORLD — {t('luxury.collection')}</span></div>
 </section>;
}
function Collection({products,title,number,reverse=false,to='/catalog'}){
 const {t,locale}=useLocale();
 const rows=[...new Map((Array.isArray(products)?products:[]).filter(p=>p?.id).map(p=>[p.id,p])).values()].slice(0,5);
 if(!rows.length)return null;
 const [lead,...rest]=rows,name=lead.content?.translations?.[locale]?.name||lead.name;
 return <section className="lx-collection" data-reverse={reverse}>
 <header className="lx-collection-head"><span className="lx-v3-chapter-number" aria-hidden="true">{number}</span><div className="lx-v3-chapter-title"><span className="lx-eyebrow">{t('luxury.edit')} / {number}</span><h2>{t(title)}</h2></div><Link className="lx-editorial-link" to={to}>{t('Catalogue')} <ArrowUpRight size={18}/></Link></header>
 <div className="lx-collection-body"><div className="lx-collection-lead"><Link to={lead.canonical_path||'/products/'+lead.id}><Photo url={lead.thumbnail||lead.images?.[0]} name={name}/><div className="lx-lead-caption"><span>{lead.brand||'BRO WORLD'}</span><strong>{name}</strong><ArrowUpRight size={22}/></div></Link></div>
 <div className="lx-collection-products">{rest.map(p=><ProductCard key={p.id} product={p}/>)}{!rest.length&&<ProductCard product={lead}/>}</div></div>
 </section>;
}
export function LuxuryHomePage({data,featured,campaigns,deals,sections,enabled,loadingFallback,error,onRetry}){
 const {t}=useLocale();
 return <div className="lx-home">
 <div className="lx-v3-cover"><div className="lx-v3-masthead"><span>BRO WORLD</span><strong>{t('luxury.collection')}</strong><span>{t('luxury.edit')}</span></div><EditorialHero slides={Array.isArray(data.slides)?data.slides:[]} featured={featured}/></div>
 <nav className="lx-index" aria-label={t('Catalogue')}><Link to="/catalog">{t('Catalogue')} <ArrowUpRight size={17}/></Link><Link to="/brands">{t('Brands')} <ArrowUpRight size={17}/></Link><Link to="/sale">{t('Sale')} <ArrowUpRight size={17}/></Link><Link to="/gift-cards">{t('Gift Cards')} <ArrowUpRight size={17}/></Link></nav>
 {loadingFallback&&<ProductGridSkeleton count={4}/>}
 {enabled('featured')&&<Collection title="homepage.section.featured" number="01" products={featured}/>}
 {enabled('campaigns')&&campaigns.length>0&&<section className="lx-campaigns"><span className="lx-eyebrow">BRO WORLD / {t('luxury.stories')}</span><h2>{t('Campaigns')}</h2><div className="lx-campaign-grid">{campaigns.map(c=><CampaignCard key={c.id} campaign={c}/>)}</div></section>}
 {enabled('new_arrivals')&&<Collection title="homepage.section.new_arrivals" number="02" products={data.new_arrivals} reverse/>}
 {enabled('best_sellers')&&<Collection title="homepage.section.best_sellers" number="03" products={data.best_sellers}/>}
 {deals.length>0&&<section className="lx-private-sale"><div><span className="lx-eyebrow">BRO WORLD / {t('luxury.selection')}</span><h2>{t('Hot deals')}</h2><Link className="lx-editorial-link" to="/sale">{t('View all deals')} <ArrowUpRight size={18}/></Link></div><div className="lx-sale-grid">{deals.slice(0,3).map(p=><ProductCard key={p.id} product={p}/>)}</div></section>}
 {['favorites','comparisons','recent'].filter(enabled).map(id=><React.Fragment key={id}>{sections[id]}</React.Fragment>)}
 {error&&<p role="alert">{t('Une erreur est survenue.')} <button type="button" onClick={onRetry}>{t('Réessayer')}</button></p>}
 </div>;
}
