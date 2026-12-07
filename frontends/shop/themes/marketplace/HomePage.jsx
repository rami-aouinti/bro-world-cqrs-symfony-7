import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowRight,LayoutGrid,Tags,Gift,Package,Heart,History} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {useResource} from '../../../shared/use-resource';
import {api} from '../../../shared/api';
import {catalogPaths} from '../../../shared/catalog-api';
import {categoryTree,categoryHref} from '../../catalog-menu-model';
import {MarketplaceHero} from '../PremiumHeroes.jsx';
import {ProductCarousel} from '../../home/ProductCarousel';
import {ProductGridSkeleton} from '../../skeletons';
import './marketplace-home.css';

const shortcuts=[['/catalog','Catalogue',LayoutGrid],['/sale','Sale',Tags],['/gift-cards','Gift Cards',Gift],['/brands','Brands',Package],['/profile?tab=wishlist','favorites',Heart],['/orders','Mes commandes',History]];
export function MarketplaceHomePage({slides,sections,deals,loadingFallback,error,onRetry}){
 const {t}=useLocale();
 const categories=useResource(api,catalogPaths.categories());
 const roots=categoryTree(categories.data?.items).slice(0,8);
 return <div className="mp-home">
 <MarketplaceHero slides={slides}/>
 <nav className="mp-quick-access" aria-label={t('Catalogue')}>{shortcuts.map(([to,label,Icon])=><Link key={to} to={to}><Icon size={22} aria-hidden="true"/><span>{t(label)}</span><ArrowRight size={14} aria-hidden="true"/></Link>)}</nav>
 {roots.length>0&&<section className="mp-category-panel"><header><h2>{t('Catégories')}</h2><Link to="/catalog">{t('Voir plus')} <ArrowRight size={15}/></Link></header><div className="mp-category-grid">{roots.map((root,i)=><div className="mp-category-card" key={root.id}><Link to={categoryHref(root.slug)}><span className="mp-category-index" aria-hidden="true">{String(i+1).padStart(2,'0')}</span><strong>{root.name}</strong><ArrowRight size={17} aria-hidden="true"/></Link>{root.children.slice(0,3).map(child=><Link className="mp-category-child" key={child.id} to={categoryHref(child.slug)}>{child.name}</Link>)}</div>)}</div></section>}
 {loadingFallback&&<ProductGridSkeleton count={5}/>}
 <ProductCarousel title="Hot deals" products={deals} action={<Link className="mp-section-link" to="/sale">{t('View all deals')} <ArrowRight size={16}/></Link>}/>
 {sections.map(section=><React.Fragment key={section.id}>{section.render()}</React.Fragment>)}
 {error&&<p role="alert">{t('Une erreur est survenue.')} <button type="button" onClick={onRetry}>{t('Réessayer')}</button></p>}
 </div>;
}
