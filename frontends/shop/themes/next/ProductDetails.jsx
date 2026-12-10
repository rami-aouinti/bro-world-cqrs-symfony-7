import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,ShieldCheck,ShoppingBag,Layers,MessageCircle} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './next-detail.css';

export function NextProductDetails({product,name,description,breadcrumb,gallery,recordView,rating,price,variants,bundle,selection,purchase,assurances,stock,information,related,recommendations,reviews,recent,sourceReviews}){
 const {t}=useLocale();
 return <section className="product-experience nx-detail">
 {breadcrumb}{recordView}
 <nav className="nx-v3-detail-navigation" aria-label={t('Détails du produit')}>
 <a href="#nx-detail-overview"><ShoppingBag size={18} aria-hidden="true"/>{t('Prix')}</a>
 <a href="#nx-detail-information"><Layers size={18} aria-hidden="true"/>{t('Caractéristiques')}</a>
 <a href="#nx-detail-reviews"><MessageCircle size={18} aria-hidden="true"/>{t('Avis clients')}</a>
 </nav>
 <div className="nx-detail-layout" id="nx-detail-overview">
 <div className="nx-detail-visual"><header><span>{product.brand||'BRO WORLD'}</span><small>{product.sku||''}</small></header>{gallery}</div>
 <section className="product-detail-panel nx-detail-panel">
 <div className="nx-detail-kicker">BRO WORLD / NEXT</div>
 <h1>{name}</h1>
 <div className="nx-detail-rating">{rating}<a href="#nx-detail-reviews">{t('Avis clients')} <ArrowUpRight size={14} aria-hidden="true"/></a></div>
 <div className="nx-detail-offer"><div className="nx-detail-offer-heading"><ShoppingBag size={20} aria-hidden="true"/><strong>{t('Prix')}</strong></div>{price}{stock}</div>
 <div className="nx-v3-purchase-module">
 {variants}{bundle}
 <div className="nx-detail-actions">{purchase}{selection}</div>
 <p className="nx-detail-security"><ShieldCheck size={18} aria-hidden="true"/>{t('Prix définitifs vérifiés par le serveur avant paiement.')}</p>
 </div>
 <a className="nx-detail-link" href="#nx-detail-information">{t('Caractéristiques')} <ArrowUpRight size={16} aria-hidden="true"/></a>
 </section></div>
 <div id="nx-detail-information" className="nx-detail-bento">
 <section className="nx-detail-description"><Layers size={24} aria-hidden="true"/><h2>{t('Détails du produit')}</h2><p>{description}</p>{assurances}</section>
 <div className="nx-detail-specs">{information}</div>
 </div>
 <div className="nx-detail-section">{related}{recommendations}</div>
 <div id="nx-detail-reviews" className="nx-detail-section nx-detail-reviews"><header><MessageCircle size={24} aria-hidden="true"/><h2>{t('Avis clients')}</h2></header>{reviews}<details className="nx-detail-source"><summary>{t('Avis du catalogue')}</summary>{sourceReviews}</details></div>
 <div className="nx-detail-section">{recent}</div>
 <Link className="nx-detail-link" to="/catalog">{t('Retour au catalogue')} <ArrowUpRight size={16} aria-hidden="true"/></Link>
 </section>;
}
