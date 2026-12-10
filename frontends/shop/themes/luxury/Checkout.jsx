import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowLeft,ShieldCheck} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './luxury-checkout.css';

export function LuxuryCheckout({step,count,form,summary,disclaimer,items}){
 const {t}=useLocale();
 return <section className="checkout-experience lx-checkout">
 <header className="lx-checkout-header"><Link to="/cart"><ArrowLeft size={17}/>{t('Panier')}</Link><span>BRO WORLD / {t('luxury.checkout')}</span><h1>{t('Finaliser votre commande')}</h1></header>
 <ol className="lx-checkout-steps" aria-label={t('Finaliser votre commande')}>
 {['Adresse de livraison','Vérifiez votre commande'].map((label,i)=><li key={label} aria-current={step===i+1?'step':undefined} data-completed={step>i+1}><span>{step>i+1?'✓':String(i+1).padStart(2,'0')}</span><strong>{t(label)}</strong></li>)}
 </ol>
 <div className="lx-checkout-layout">
 <section className="lx-checkout-form checkout-main">{form}</section>
 <aside className="lx-checkout-aside">
 <span className="lx-checkout-kicker">BRO WORLD / {t('luxury.yourSelection')}</span><h2>{t('Récapitulatif')}</h2><p>{t('cart.items',{count})}</p>
 <details className="lx-v3-checkout-selection" open><summary>{t('Produits')}</summary><div className="lx-checkout-items">{items.map(item=><div key={item.id} className="lx-checkout-item"><div className="lx-checkout-thumbnail">{item.thumbnail}</div><div><strong>{item.name}</strong><small>{t('Quantité')}: {item.quantity}</small></div></div>)}</div></details>
 {summary}
 <div className="lx-checkout-security"><ShieldCheck size={22} strokeWidth={1.5}/><div><strong>{t('Validation sécurisée')}</strong><p>{t('Les prix et disponibilités sont revérifiés côté serveur.')}</p></div></div>
 </aside>
 </div>{disclaimer}
 </section>;
}
