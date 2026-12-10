import React from 'react';
import {LayoutGrid,ArrowUpRight,Search,Tags} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {categoryTree} from '../../catalog-menu-model';
import './next-catalog.css';

export function NextCatalogPage({sale,filters,taxonomy,query,onCategory,breadcrumb,sidebar,controls,activeFilters,feedback,drawer,results,loading}){
 const {t}=useLocale();
 const roots=categoryTree(taxonomy).slice(0,8);
 const category=taxonomy.find(node=>node.slug===filters.category);
 const Icon=sale?Tags:query?Search:LayoutGrid;
 return <section className="store-catalog nx-catalog" aria-label={t(sale?'Sale':'Catalogue produits')}>
 {breadcrumb}
 <div className="catalog-workspace nx-catalog-workspace">{sidebar}
 <div className="catalog-content nx-catalog-content" aria-busy={loading}>
 <header className="nx-catalog-hero"><div><span className="nx-catalog-kicker">BRO WORLD / NEXT</span><h1>{sale?t('Sale'):query||category?.name||t('Catalogue')}</h1>{sale&&<p>{t('Discover active product discounts')}</p>}{sale&&query&&<p>{t('Recherche')}: {query}</p>}</div><div className="nx-v3-catalog-orbit" aria-hidden="true"><Icon size={56} strokeWidth={1.5}/></div></header>
 {roots.length>0&&<section className="nx-v3-category-surface"><header><h2>{t('Catégories')}</h2><LayoutGrid size={18} aria-hidden="true"/></header><nav className="nx-catalog-categories" aria-label={t('Catégories')}><button type="button" aria-pressed={!filters.category} onClick={()=>onCategory('')}><LayoutGrid size={18} aria-hidden="true"/><strong>{t('Tous')}</strong></button>{roots.map(node=><button type="button" key={node.id} aria-pressed={filters.category===node.slug} onClick={()=>onCategory(node.slug)}><strong>{node.name}</strong><ArrowUpRight size={16} aria-hidden="true"/></button>)}</nav></section>}
 <div className="nx-catalog-toolbar">{controls}{activeFilters}</div>
 {feedback}{drawer}<div className="nx-catalog-results">{results}</div>
 </div></div></section>;
}
