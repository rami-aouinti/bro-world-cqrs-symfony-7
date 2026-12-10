import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,Package} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './luxury-account.css';

export function LuxuryAccount({tabs,active,params,returnLink,children}){
 const {t}=useLocale();
 const href=id=>{const next=new URLSearchParams(params);next.set('tab',id);return '/profile?'+next.toString()};
 return <section className="customer-account customer-page lx-account" aria-label={t('Mon profil')}>
 <header className="lx-account-hero"><div><span>BRO WORLD / {t('luxury.privateSpace')}</span><h1>{t('Mon profil')}</h1><p>{t('account.profile')}</p></div><div className="lx-account-monogram" aria-hidden="true">BW</div></header>
 {returnLink}
 <div className="lx-v3-private-index"><span>{t('luxury.privateSpace')}</span><Link to="/orders">{t('Mes commandes')} <ArrowUpRight size={16} aria-hidden="true"/></Link></div>
 <div className="lx-account-layout"><nav className="lx-account-nav" aria-label={t('Mon profil')}><span className="lx-account-kicker">01 / {t('luxury.yourAccount')}</span>{tabs.map(([id,label,Icon])=><Link key={id} to={href(id)} aria-current={active===id?'page':undefined}><Icon size={20} strokeWidth={1.5}/><span>{t(label)}</span><ArrowUpRight size={15}/></Link>)}<Link to="/orders"><Package size={20} strokeWidth={1.5}/><span>{t('Mes commandes')}</span><ArrowUpRight size={15}/></Link></nav>
 <div className="lx-account-main"><header><span className="lx-account-kicker">02 / {t('luxury.yourSpace')}</span><h2>{t(tabs.find(([id])=>id===active)?.[1]||'account.profile')}</h2></header>{children}</div></div>
 </section>;
}
