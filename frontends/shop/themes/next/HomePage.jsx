import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,Gift,Tags,LayoutGrid,Heart,History,Package} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {useResource} from '../../../shared/use-resource';
import {api} from '../../../shared/api';
import {catalogPaths} from '../../../shared/catalog-api';
import {categoryTree,categoryHref} from '../../catalog-menu-model';
import {NextHero} from '../PremiumHeroes.jsx';
import {ProductCarousel} from '../../home/ProductCarousel';
import {ProductGridSkeleton} from '../../skeletons';
import './next-home.css';

const destinations=[['/sale','Sale',Tags],['/brands','Brands',Package],['/gift-cards','Gift Cards',Gift],['/favorites','favorites',Heart],['/recent','history',History]];
export function NextHomePage({slides,sections,deals,loadingFallback,error,onRetry}){
 const {t}=useLocale();
 const categories=useResource(api,catalogPaths.categories());
 const roots=categoryTree(categories.data?.items).slice(0,6);
 return <div className="nx-home">
 <div className="nx-v3-launch">
 <NextHero slides={slides}/>
 <div className="nx-v3-launch-links">
 {destinations.slice(0,2).map(([to,label,Icon],index)=><Link key={to} to={to} className="nx-v3-launch-tile" data-tile={index===0?'offers':'brands'}><Icon size={28} aria-hidden="true"/><strong>{t(label)}</strong><ArrowUpRight size={20} aria-hidden="true"/></Link>)}
 </div>
 </div>
 <nav className="nx-home-destinations" aria-label={t('Catalogue')}>{destinations.slice(2).map(([to,label,Icon])=><Link key={to} to={to}><Icon size={28} aria-hidden="true"/><strong>{t(label)}</strong><ArrowUpRight size={18} aria-hidden="true"/></Link>)}</nav>
 {roots.length>0&&<section className="nx-discovery"><header><h2>{t('Catégories')}</h2><Link to="/catalog">{t('Voir plus')} <ArrowUpRight size={18}/></Link></header><div className="nx-discovery-grid">{roots.map((node,i)=><Link key={node.id} to={categoryHref(node.slug)}><span className="nx-discovery-index" aria-hidden="true">{String(i+1).padStart(2,'0')}</span><LayoutGrid size={24} aria-hidden="true"/><strong>{node.name}</strong><ArrowUpRight size={18} aria-hidden="true"/></Link>)}</div></section>}
 {loadingFallback&&<ProductGridSkeleton count={5}/>}
 <ProductCarousel title="Hot deals" products={deals} action={<Link className="nx-home-link" to="/sale">{t('View all deals')} <ArrowUpRight size={16}/></Link>}/>
 {sections.map(section=><React.Fragment key={section.id}>{section.render()}</React.Fragment>)}
 {error&&<p role="alert">{t('Une erreur est survenue.')} <button type="button" onClick={onRetry}>{t('Réessayer')}</button></p>}
 </div>;
}
