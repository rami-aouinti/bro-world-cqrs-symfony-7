import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowLeft,ShieldCheck,Package} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {CheckoutStepper} from '../../checkout-ui.jsx';
import './next-checkout.css';

export function NextCheckout({step,count,form,summary,disclaimer,items}){
 const {t}=useLocale();
 return <section className="checkout-experience nx-checkout">
 <header className="nx-checkout-heading"><Link to="/cart"><ArrowLeft size={18} aria-hidden="true"/>{t('Panier')}</Link><div><span>BRO WORLD / NEXT</span><h1>{t('Finaliser votre commande')}</h1></div><ShieldCheck size={42} strokeWidth={1.3} aria-hidden="true"/></header>
 <div className="nx-v3-checkout-progress"><CheckoutStepper step={step}/></div>
 <div className="nx-checkout-layout">
 <section className="checkout-main nx-checkout-form">{form}</section>
 <aside className="nx-checkout-aside">
 <details className="nx-checkout-items" open><summary><Package size={22} aria-hidden="true"/><strong>{t('cart.items',{count})}</strong></summary>
 <ul>{items.map(item=><li key={item.id}><div className="nx-checkout-thumbnail">{item.thumbnail}</div><div><strong>{item.name||item.id}</strong><small>{t('Quantité')}: {item.quantity}</small></div></li>)}</ul></details>
 <div className="nx-checkout-summary">{summary}</div>
 <div className="nx-checkout-security"><ShieldCheck size={24} aria-hidden="true"/><div><strong>{t('Validation sécurisée')}</strong><p>{t('Les prix et disponibilités sont revérifiés côté serveur.')}</p></div></div>
 </aside></div>{disclaimer}
 </section>;
}
