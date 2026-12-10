import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowRight,ShoppingBag,ShieldCheck,ClipboardList,MessageSquare,Package} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './marketplace-detail.css';

// The product route owns price, inventory, variants, cart state, SEO and data fetching.
export function MarketplaceProductDetails({product,name,description,breadcrumb,gallery,recordView,rating,price,variants,bundle,selection,purchase,assurances,stock,information,related,recommendations,reviews,recent,sourceReviews}){
 const {t}=useLocale();
 return <section className="product-experience mp-detail">
 {breadcrumb}{recordView}
 <nav className="mp-v3-detail-nav" aria-label={t('Détails du produit')}>
 <a href="#mp-product-overview"><Package size={17} aria-hidden="true"/>{t('Détails du produit')}</a>
 <a href="#mp-product-information"><ClipboardList size={17} aria-hidden="true"/>{t('Caractéristiques')}</a>
 <a href="#mp-customer-reviews"><MessageSquare size={17} aria-hidden="true"/>{t('Avis clients')}</a>
 </nav>
 <div className="mp-detail-layout" id="mp-product-overview">
 <div className="mp-detail-media">{gallery}</div>
 <section className="mp-detail-main">
 <div className="product-detail-eyebrow"><span>{product.brand||'BRO WORLD'}</span><span className="product-detail-dot"/><span>{product.category||t('Sélection')}</span></div>
 <h1>{name}</h1>
 <div className="mp-detail-review-line">{rating}<a href="#mp-customer-reviews">{t('Avis clients')} <ArrowRight size={14} aria-hidden="true"/></a></div>
 <div className="mp-v3-detail-options">{variants}{bundle}</div>
 <div className="mp-detail-description"><h2>{t('Détails du produit')}</h2><p>{description}</p><a href="#mp-product-information">{t('Caractéristiques')} <ArrowRight size={14} aria-hidden="true"/></a></div>
 </section>
 <aside className="mp-buy-box" aria-label={t('Ajouter au panier')}>
 <div className="mp-buy-box-heading"><ShoppingBag size={21} aria-hidden="true"/><strong>{t('Prix')}</strong></div>
 {price}{stock}{purchase}
 <div className="mp-buy-box-selection">{selection}</div>
 <p className="mp-buy-box-note"><ShieldCheck size={18} aria-hidden="true"/>{t('Prix définitifs vérifiés par le serveur avant paiement.')}</p>
 </aside>
 </div>
 <div className="mp-detail-assurances">{assurances}</div>
 <div id="mp-product-information" className="mp-detail-section">{information}</div>
 <div className="mp-detail-section">{related}{recommendations}</div>
 <div id="mp-customer-reviews" className="mp-detail-section">{reviews}<details className="mp-source-reviews"><summary>{t('Avis du catalogue')}</summary>{sourceReviews}</details></div>
 <div className="mp-detail-section">{recent}</div>
 <Link className="mp-detail-return" to="/catalog">{t('Retour au catalogue')} <ArrowRight size={16} aria-hidden="true"/></Link>
 </section>;
}
