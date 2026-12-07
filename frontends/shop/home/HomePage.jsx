import {createSectionRegistry,resolveSections} from './section-registry.js';
import React,{useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {Link} from 'react-router-dom';
import {ChevronLeft,ChevronRight,ArrowRight} from 'lucide-react';
import {api} from '../../shared/api';
import {catalogPaths} from '../../shared/catalog-api';
import {useLocale} from '../../shared/locale';
import {useSelection} from '../selection';
import {useHistory} from '../history';
import {CampaignCard} from './CampaignCard';
import {ProductCarousel} from './ProductCarousel';
import {image} from '../catalog-product';
import './home.css';
import {ThemeSlot,useStorefrontTheme} from '../themes/context.jsx';
const LuxuryHomePage=React.lazy(()=>import('../themes/luxury/HomePage.jsx').then(m=>({default:m.LuxuryHomePage})));
const MarketplaceHomePage=React.lazy(()=>import('../themes/marketplace/HomePage.jsx').then(m=>({default:m.MarketplaceHomePage})));
const NextHomePage=React.lazy(()=>import('../themes/next/HomePage.jsx').then(m=>({default:m.NextHomePage})));
import {StoreSkeleton,ProductGridSkeleton,ProductSectionSkeleton} from '../skeletons';
const fallback=[{title:'Discover our collection',subtitle:'Find your next favorite product',target:'/catalog'}];
const items=x=>Array.isArray(x?.items)?x.items:[];
const safeTarget=value=>typeof value==='string'&&/^\/catalog(?:\?|$)/.test(value)?value:'/catalog';
function Hero({slides}){
 const {t,locale}=useLocale(),[index,setIndex]=useState(0),rows=slides.length?slides:fallback,i=index%rows.length,s=rows[i],src=image(s.image),mobile=image(s.mobile_image),localized=s.translations?.[locale]||{};
 return <section className="bw-home-hero" aria-label={t('Home')}>{(src||mobile)&&<picture className="bw-home-hero-image">{mobile&&<source media="(max-width: 600px)" srcSet={mobile}/>}<img src={src||mobile} alt="" fetchPriority="high"/></picture>}<div className="bw-home-hero-copy"><h1>{localized.title||t(s.title)}</h1><p>{localized.subtitle||t(s.subtitle||'')}</p><Link className="btn" to={safeTarget(s.target)}>{localized.cta||t('Catalogue')} <ArrowRight size={18}/></Link></div>{rows.length>1&&<div className="bw-home-arrows"><button type="button" aria-label={t('Previous')} onClick={()=>setIndex((i+rows.length-1)%rows.length)}><ChevronLeft/></button><span>{i+1} / {rows.length}</span><button type="button" aria-label={t('Next')} onClick={()=>setIndex((i+1)%rows.length)}><ChevronRight/></button></div>}</section>
}
function useRelated(seeds,enabled){const ids=[...new Set(seeds)].slice(0,4);return useQuery({queryKey:['home-related',ids],enabled:enabled&&ids.length>0,staleTime:60000,queryFn:async({signal})=>{const responses=await Promise.all(ids.map(id=>api('/api/recommendation/public/products/'+encodeURIComponent(id),{signal}).catch(()=>null)));const related=[...new Set(responses.flatMap(items))].filter(id=>typeof id==='string'&&!ids.includes(id)).slice(0,10);if(!related.length)return [];return items(await api('/api/catalog/public/products/batch?'+new URLSearchParams({ids:related.join(',')}),{signal}))}})}
export function HomePage(){
 const {t,locale}=useLocale(),selection=useSelection(),history=useHistory(),theme=useStorefrontTheme();
 const home=useQuery({queryKey:['homepage'],queryFn:({signal})=>api('/api/homepage/public',{signal}),staleTime:30000,refetchInterval:30000,refetchIntervalInBackground:false,retry:1});
 const catalog=useQuery({queryKey:['home-fallback-catalog'],enabled:home.isError,queryFn:({signal})=>api(catalogPaths.products('',10),{signal})});
 const deals=useQuery({queryKey:['home-hot-deals'],queryFn:({signal})=>api(catalogPaths.products('sale=1',10),{signal}),staleTime:15000,refetchInterval:30000,refetchIntervalInBackground:false,retry:1});
 const sectionEnabled=id=>(home.isSuccess||home.isError)&&(!Array.isArray(home.data?.sections)||home.data.sections.includes(id));
 const favorites=useRelated(selection.favorites,sectionEnabled('favorites')),comparisons=useRelated(selection.compare,sectionEnabled('comparisons'));
 const recent=useQuery({queryKey:['home-recent',history.ids.slice(0,10)],enabled:sectionEnabled('recent')&&history.ids.length>0,queryFn:async({signal})=>items(await api('/api/catalog/public/products/batch?'+new URLSearchParams({ids:history.ids.slice(0,10).join(',')}),{signal}))});
 if(home.isPending)return <StoreSkeleton kind="home"/>;
 const data=home.data||{},campaigns=Array.isArray(data.campaigns)?data.campaigns.filter(c=>(!c.starts_at||Date.parse(c.starts_at)<=Date.now())&&(!c.ends_at||Date.parse(c.ends_at)>Date.now())):[],featured=Array.isArray(data.products)?data.products:items(catalog.data);
 const sections={campaigns:campaigns.length>0?<section className="bw-home-section"><div className="bw-home-campaign-band"><h2>{t('Campaigns')}</h2></div><div className="bw-home-campaigns">{campaigns.map(c=><CampaignCard key={c.id} campaign={c}/>)}</div></section>:null,best_sellers:<ProductCarousel title="Best sellers" products={data.best_sellers}/>,new_arrivals:<ProductCarousel title="New arrivals" products={data.new_arrivals}/>,featured:<ProductCarousel title="Featured products" products={featured}/>,favorites:selection.favorites.length>0&&favorites.isPending?<ProductSectionSkeleton title="Inspired by your favorites" carousel/>:<ProductCarousel title="Inspired by your favorites" products={favorites.data}/>,comparisons:selection.compare.length>0&&comparisons.isPending?<ProductSectionSkeleton title="Based on your comparisons" carousel/>:<ProductCarousel title="Based on your comparisons" products={comparisons.data}/>,recent:history.ids.length>0&&recent.isPending?<ProductSectionSkeleton title="Récemment consultés" carousel/>:<ProductCarousel title="Récemment consultés" products={recent.data}/>};
 if(theme==='luxury')return <React.Suspense fallback={<StoreSkeleton kind="home"/>}><LuxuryHomePage data={data} featured={featured} campaigns={campaigns} deals={items(deals.data)} sections={sections} enabled={sectionEnabled} loadingFallback={home.isError&&catalog.isPending} error={home.isError&&catalog.isError} onRetry={()=>home.refetch()}/></React.Suspense>;
 const registry=createSectionRegistry(Object.fromEntries(Object.entries(sections).map(([id,node])=>[id,()=>node])));
 if(theme==='marketplace')return <React.Suspense fallback={<StoreSkeleton kind="home"/>}><MarketplaceHomePage slides={Array.isArray(data.slides)?data.slides:[]} sections={resolveSections(registry,data.sections)} deals={items(deals.data)} loadingFallback={home.isError&&catalog.isPending} error={home.isError&&catalog.isError} onRetry={()=>home.refetch()}/></React.Suspense>;
 if(theme==='next')return <React.Suspense fallback={<StoreSkeleton kind="home"/>}><NextHomePage slides={Array.isArray(data.slides)?data.slides:[]} sections={resolveSections(registry,data.sections)} deals={items(deals.data)} loadingFallback={home.isError&&catalog.isPending} error={home.isError&&catalog.isError} onRetry={()=>home.refetch()}/></React.Suspense>;
 return <div className="bw-home"><ThemeSlot name="hero" fallback={Hero} slides={Array.isArray(data.slides)?data.slides:[]}/>{home.isError&&catalog.isPending&&<ProductGridSkeleton count={5}/>}<ProductCarousel title="Hot deals" products={items(deals.data)} action={<Link className="btn secondary" to="/sale">{t('View all deals')} <ArrowRight size={16}/></Link>}/>{resolveSections(registry,data.sections).map(section=><React.Fragment key={section.id}>{section.render()}</React.Fragment>)}{home.isError&&catalog.isError&&<p role="alert">{t('Une erreur est survenue.')} <button onClick={()=>home.refetch()}>{t('Réessayer')}</button></p>}</div>
}
