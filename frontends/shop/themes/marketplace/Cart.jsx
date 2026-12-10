import React from 'react';
import {Link} from 'react-router-dom';
import {ShoppingBag,Trash2,ArrowRight,ShieldCheck} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './marketplace-cart.css';

export function MarketplaceCart({count,items,consent,syncNotice,summary,campaigns,checkout}){
 const {t}=useLocale();
 return <section className="customer-page customer-cart mp-cart" aria-label={t('Mon panier')}>
 <header className="mp-cart-heading"><div className="mp-v3-cart-title"><span className="mp-v3-commerce-icon"><ShoppingBag size={26} aria-hidden="true"/></span><div><h1>{t('Mon panier')}</h1><p>{t('cart.items',{count})}</p></div></div><Link to="/catalog">{t('Découvrir le catalogue')} <ArrowRight size={16} aria-hidden="true"/></Link></header>
 {consent}{syncNotice}
 {!items.length?<div className="mp-cart-empty"><ShoppingBag size={48} aria-hidden="true"/><h2>{t('Votre panier est vide.')}</h2><Link className="btn" to="/catalog">{t('Découvrir le catalogue')}</Link></div>:<div className="mp-cart-layout">
 <section className="mp-cart-list" aria-label={t('Panier')}><header><h2>{t('Produits')}</h2><span>{t('Total')}</span></header>
 {items.map(item=><article key={item.id} className="mp-cart-item">
 <Link className="mp-cart-image" to={item.path} aria-label={item.name}>{item.thumbnail}</Link>
 <div className="mp-cart-info"><Link to={item.path}><h3>{item.name}</h3></Link><small>{item.unitPrice} / {t('unité')}</small><div className="mp-cart-controls">{item.quantity}<button type="button" className="mp-cart-remove" onClick={item.remove} aria-label={t('Supprimer')+' — '+item.name}><Trash2 size={16} aria-hidden="true"/>{t('Supprimer')}</button></div></div>
 <strong className="mp-cart-line-total">{item.total}</strong>
 </article>)}
 </section>
 <aside className="mp-cart-aside"><div className="mp-cart-summary">{summary}{checkout}<p className="mp-cart-security"><ShieldCheck size={18} aria-hidden="true"/>{t('Prix définitifs vérifiés par le serveur avant paiement.')}</p></div><div className="mp-cart-campaigns">{campaigns}</div></aside>
 </div>}
 </section>;
}
