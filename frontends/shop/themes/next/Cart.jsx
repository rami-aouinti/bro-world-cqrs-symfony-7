import React from 'react';
import {Link} from 'react-router-dom';
import {ShoppingBag,Trash2,ArrowUpRight,ShieldCheck} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './next-cart.css';

export function NextCart({count,items,consent,syncNotice,summary,campaigns,checkout}){
 const {t}=useLocale();
 return <section className="customer-page customer-cart nx-cart" aria-label={t('Mon panier')}>
 <header className="nx-cart-heading"><div><span>BRO WORLD / NEXT</span><h1>{t('Mon panier')}</h1><p>{t('cart.items',{count})}</p></div><Link to="/catalog">{t('Découvrir le catalogue')} <ArrowUpRight size={18} aria-hidden="true"/></Link></header>
 {consent}{syncNotice}
 {!items.length?<div className="nx-cart-empty"><ShoppingBag size={48} aria-hidden="true"/><h2>{t('Votre panier est vide.')}</h2><Link className="btn" to="/catalog">{t('Découvrir le catalogue')} <ArrowUpRight size={18} aria-hidden="true"/></Link></div>:<div className="nx-cart-layout">
 <section className="nx-cart-list" aria-label={t('Panier')}><header className="nx-v3-cart-list-title"><ShoppingBag size={20} aria-hidden="true"/><h2>{t('Produits')}</h2><span>{t('cart.items',{count})}</span></header>{items.map(item=><article key={item.id} className="nx-cart-item">
 <Link className="nx-cart-image" to={item.path} aria-label={item.name}>{item.thumbnail}</Link>
 <div className="nx-cart-info"><Link to={item.path}><h2>{item.name}</h2></Link><small>{item.unitPrice} / {t('unité')}</small>{item.quantity}</div>
 <div className="nx-cart-item-end"><strong>{item.total}</strong><button type="button" className="nx-cart-remove" onClick={item.remove} aria-label={t('Supprimer')+' — '+item.name} title={t('Supprimer')}><Trash2 size={18} aria-hidden="true"/></button></div>
 </article>)}</section>
 <aside className="nx-cart-aside"><div className="nx-cart-summary">{summary}{checkout}<p className="nx-cart-security"><ShieldCheck size={18} aria-hidden="true"/>{t('Prix définitifs vérifiés par le serveur avant paiement.')}</p></div><div className="nx-cart-campaigns">{campaigns}</div></aside>
 </div>}</section>;
}
