import React from 'react';
import {useLocale} from '../../../shared/locale';
import {categoryTree} from '../../catalog-menu-model';
import './marketplace-catalog.css';

export function MarketplaceCatalogPage({sale,filters,taxonomy,query,onCategory,breadcrumb,sidebar,controls,activeFilters,feedback,drawer,results,saleHero,loading}){
 const {t}=useLocale();
 const roots=categoryTree(taxonomy).slice(0,10);
 const category=taxonomy.find(node=>node.slug===filters.category);
 return <section className="store-catalog mp-catalog" aria-label={t(sale?'Sale':'Catalogue produits')}>
 {breadcrumb}
 <div className="catalog-workspace mp-catalog-workspace">
 {sidebar}
 <div className="catalog-content mp-catalog-content" aria-busy={loading}>
 {sale?saleHero:<header className="mp-catalog-heading"><h1>{query||category?.name||t('Catalogue')}</h1></header>}
 {roots.length>0&&<nav className="mp-catalog-categories" aria-label={t('Catégories')}><button type="button" aria-pressed={!filters.category} onClick={()=>onCategory('')}>{t('Tous')}</button>{roots.map(node=><button type="button" key={node.id} aria-pressed={filters.category===node.slug} onClick={()=>onCategory(node.slug)}>{node.name}</button>)}</nav>}
 <div className="mp-catalog-toolbar">{controls}{activeFilters}</div>
 {feedback}{drawer}
 <div className="mp-catalog-results">{results}</div>
 </div></div></section>;
}
