import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,Plus} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './luxury-detail.css';

// Presentation-only. The route owns product fetching, SEO and commercial state.
export function LuxuryProductDetails({product,name,description,breadcrumb,gallery,recordView,rating,price,variants,bundle,selection,purchase,assurances,stock,information,related,recommendations,reviews,recent,sourceReviews}){
 const {t}=useLocale();
 return <section className="product-experience lx-detail">
 {breadcrumb}{recordView}
 <div className="lx-v3-product-edition"><span>BRO WORLD / {t('luxury.collection')}</span><span>{product.brand||t('luxury.edit')}</span></div>
 <div className="lx-detail-main">
  <div className="lx-detail-visual"><div className="lx-detail-gallery-label"><span>{t('luxury.edit')} / {product.brand||'BRO WORLD'}</span><span>{product.sku||''}</span></div>{gallery}</div>
  <section className="product-detail-panel lx-detail-purchase">
   <span className="lx-detail-kicker">{product.category||'BRO WORLD'} / {t('luxury.collection')}</span>
   <h1>{name}</h1>
   {rating}
   {price}
   <div className="lx-v3-product-options">{variants}{bundle}{stock}</div>
   <div className="lx-detail-actions">{purchase}{selection}</div>
   <p className="lx-detail-description">{description}</p>
   <a className="lx-detail-text-link" href="#lx-product-information">{t('Caractéristiques')} <ArrowUpRight size={16}/></a>
  </section>
 </div>
 <div className="lx-detail-information" id="lx-product-information">
  <header><span className="lx-detail-kicker">01 / {t('luxury.details')}</span><h2>{t('Détails du produit')}</h2></header>
  <div>{information}{assurances}</div>
 </div>
 <div className="lx-detail-discover"><header><span className="lx-detail-kicker">02 / {t('luxury.selection')}</span><h2>{t('À EXPLORER AUSSI')}</h2><Link to="/catalog">{t('Catalogue')} <ArrowUpRight size={16}/></Link></header>{related}{recommendations}</div>
 <div className="lx-detail-reviews"><header><span className="lx-detail-kicker">03 / {t('luxury.experience')}</span><h2>{t('Avis clients')}</h2></header>{reviews}<details className="lx-detail-source"><summary>{t('Avis du catalogue')}<Plus size={18}/></summary>{sourceReviews}</details></div>
 {recent}
 </section>;
}
