import React from 'react';
import {Link} from 'react-router-dom';
import {Package,ChevronRight,UserRound,ReceiptText,MapPin,Gift} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './marketplace-account.css';

export function MarketplaceAccount({tabs,active,params,returnLink,children}){
 const {t}=useLocale();
 const href=id=>{const next=new URLSearchParams(params);next.set('tab',id);return '/profile?'+next.toString()};
 const shortcuts=[{to:'/orders',label:'Mes commandes',Icon:Package},{to:href('invoices'),label:tabs.find(([id])=>id==='invoices')?.[1],Icon:ReceiptText},{to:href('addresses'),label:tabs.find(([id])=>id==='addresses')?.[1],Icon:MapPin},{to:href('loyalty'),label:tabs.find(([id])=>id==='loyalty')?.[1],Icon:Gift}];
 return <section className="customer-account customer-page mp-account" aria-label={t('Mon profil')}>
 <header className="mp-account-heading"><UserRound size={32} aria-hidden="true"/><div><span className="mp-v3-account-kicker">BRO WORLD / MARKETPLACE</span><h1>{t('Mon profil')}</h1><p>{t('account.profile')}</p></div></header>
 {returnLink}

 <div className="mp-account-layout">
 <nav className="mp-account-nav" aria-label={t('Mon profil')}><div className="mp-v3-account-nav-heading">{t('Mon profil')}</div>{tabs.map(([id,label,Icon])=><Link key={id} to={href(id)} aria-current={active===id?'page':undefined}><Icon size={20} aria-hidden="true"/><span>{t(label)}</span><ChevronRight size={16} aria-hidden="true"/></Link>)}<Link to="/orders"><Package size={20} aria-hidden="true"/><span>{t('Mes commandes')}</span><ChevronRight size={16} aria-hidden="true"/></Link></nav>
 <div className="mp-account-main"><nav className="mp-account-shortcuts" aria-label={t('account.profile')}>{shortcuts.filter(item=>item.label).map(({to,label,Icon})=><Link key={to} to={to}><Icon size={28} aria-hidden="true"/><strong>{t(label)}</strong><ChevronRight size={17} aria-hidden="true"/></Link>)}</nav><header><h2>{t(tabs.find(([id])=>id===active)?.[1]||'account.profile')}</h2></header>{children}</div>
 </div></section>;
}
