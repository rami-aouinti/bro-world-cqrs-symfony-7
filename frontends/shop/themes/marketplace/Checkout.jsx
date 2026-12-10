import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowLeft,ShieldCheck,Package} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {CheckoutStepper} from '../../checkout-ui.jsx';
import './marketplace-checkout.css';

export function MarketplaceCheckout({step,count,form,summary,disclaimer,items}){
 const {t}=useLocale();
 return <section className="checkout-experience mp-checkout">
 <header className="mp-checkout-heading"><Link to="/cart"><ArrowLeft size={18} aria-hidden="true"/>{t('Panier')}</Link><div className="mp-v3-checkout-title"><span className="mp-v3-commerce-icon"><Package size={26} aria-hidden="true"/></span><div><span className="mp-v3-checkout-kicker">BRO WORLD / MARKETPLACE</span><h1>{t('Finaliser votre commande')}</h1></div></div></header>
 <div className="mp-v3-checkout-progress"><CheckoutStepper step={step}/></div>
 <div className="mp-checkout-layout">
 <section className="mp-checkout-form checkout-main">{form}</section>
 <aside className="mp-checkout-aside">
 <details className="mp-checkout-items" open><summary><Package size={20} aria-hidden="true"/><strong>{t('cart.items',{count})}</strong></summary>
 <ul>{items.map(item=><li key={item.id}><div className="mp-checkout-thumbnail">{item.thumbnail}</div><div><strong>{item.name||item.id}</strong><small>{t('Quantité')}: {item.quantity}</small></div></li>)}</ul>
 </details>
 <div className="mp-checkout-summary">{summary}<div className="mp-checkout-security"><ShieldCheck size={20} aria-hidden="true"/><div><strong>{t('Validation sécurisée')}</strong><p>{t('Les prix et disponibilités sont revérifiés côté serveur.')}</p></div></div></div>
 </aside></div>{disclaimer}
 </section>;
}
