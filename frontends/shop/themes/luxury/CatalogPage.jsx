import React from 'react';
import {ArrowUpRight,SlidersHorizontal} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {categoryTree} from '../../catalog-menu-model';
import './luxury-catalog.css';

export function LuxuryCatalogPage({sale,filters,taxonomy,query,onCategory,breadcrumb,controls,activeFilters,drawer,feedback,results,filterButton,onOpenFilters}){
 const {t}=useLocale();
 const roots=categoryTree(taxonomy);
 const collections=roots.slice(0,8);
 return <section className="store-catalog lx-catalog" aria-label={t(sale?'Sale':'Catalogue produits')}>
 {breadcrumb}
 {collections.length>0&&<nav className="lx-collection-index" aria-label={t('Catégories')}><button type="button" aria-pressed={!filters.category} onClick={()=>onCategory('')}>{t('Tous')} <ArrowUpRight size={14}/></button>{collections.map(c=><button type="button" key={c.id} aria-pressed={filters.category===c.slug} onClick={()=>onCategory(c.slug)}>{c.name}<ArrowUpRight size={14}/></button>)}</nav>}
 <div className="lx-catalog-gallery catalog-content">
 <header className="lx-v3-gallery-heading"><h1>{query||taxonomy.find(c=>c.slug===filters.category)?.name||t(sale?'luxury.privateSale':'luxury.collection')}</h1><span aria-hidden="true">BRO WORLD</span></header>
 <div className="lx-gallery-toolbar"><button type="button" ref={filterButton} className="lx-filter-trigger" onClick={onOpenFilters}><SlidersHorizontal size={17}/>{t('Filtres')}</button>{controls}</div>
 {activeFilters}{feedback}{drawer}
 {results}
 </div></section>;
}
