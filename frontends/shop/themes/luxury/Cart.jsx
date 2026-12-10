import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,ShoppingBag,Trash2,ArrowRight,ShieldCheck} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './luxury-cart.css';

export function LuxuryCart({count,items,consent,syncNotice,summary,campaigns,checkout}){
 const {t}=useLocale();
 return <section className="customer-page customer-cart lx-cart" aria-label={t('Mon panier')}>
 <header className="lx-cart-header"><div><span className="lx-cart-kicker">BRO WORLD / {t('luxury.yourSelection')}</span><h1>{t('Mon panier')}</h1><p>{t('cart.items',{count})}</p></div><Link to="/catalog">{t('Découvrir le catalogue')} <ArrowUpRight size={18}/></Link></header>
 <div className="lx-v3-cart-edition"><span>01 / {t('luxury.yourSelection')}</span><span>{t('cart.items',{count})}</span></div>
 {consent}{syncNotice}
 {!items.length?<div className="lx-cart-empty"><ShoppingBag size={48} strokeWidth={1}/><h2>{t('Votre panier est vide.')}</h2><Link to="/catalog" className="btn">{t('Découvrir le catalogue')} <ArrowRight size={18}/></Link></div>:<div className="lx-cart-layout">
 <section className="lx-cart-items" aria-label={t('Panier')}><div className="lx-cart-list-heading"><span>01 / {t('Produits')}</span><span>{t('Total')}</span></div>{items.map(item=><article key={item.id} className="lx-cart-item"><Link to={item.path} className="lx-cart-image" aria-label={item.name}>{item.thumbnail}</Link><div className="lx-cart-info"><Link to={item.path}><h2>{item.name}</h2></Link><small>{item.unitPrice} / {t('unité')}</small>{item.quantity}<button type="button" className="lx-cart-remove" onClick={item.remove} aria-label={t('Supprimer')+' — '+item.name}><Trash2 size={15} aria-hidden="true"/>{t('Supprimer')}</button></div><strong className="lx-cart-line-price">{item.total}</strong></article>)}</section>
 <aside className="lx-cart-aside"><div className="lx-cart-summary"><span className="lx-cart-kicker">02 / {t('luxury.yourOrder')}</span>{summary}{checkout}<p className="lx-cart-security"><ShieldCheck size={18}/>{t('Prix définitifs vérifiés par le serveur avant paiement.')}</p></div><div className="lx-cart-campaigns">{campaigns}</div></aside>
 </div>}
 </section>;
}
