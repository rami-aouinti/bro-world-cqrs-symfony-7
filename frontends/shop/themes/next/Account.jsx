import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,Package,UserRound,ReceiptText,MapPin,Gift} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './next-account.css';

export function NextAccount({tabs,active,params,returnLink,children}){
 const {t}=useLocale();
 const href=id=>{const next=new URLSearchParams(params);next.set('tab',id);return '/profile?'+next.toString()};
 const shortcuts=[{to:'/orders',label:'Mes commandes',Icon:Package},{to:href('invoices'),label:'account.invoices',Icon:ReceiptText,id:'invoices'},{to:href('addresses'),label:'Mes adresses',Icon:MapPin,id:'addresses'},{to:href('loyalty'),label:'loyalty.title',Icon:Gift,id:'loyalty'}];
 return <section className="customer-account customer-page nx-account" aria-label={t('Mon profil')}>
 <div className="nx-v3-account-bento"><header className="nx-account-hero"><div><span>BRO WORLD / NEXT</span><h1>{t('Mon profil')}</h1><p>{t('account.profile')}</p></div><div className="nx-account-mark"><UserRound size={36} strokeWidth={1.4} aria-hidden="true"/></div></header>
 <nav className="nx-account-shortcuts" aria-label={t('account.profile')}>{shortcuts.map(({to,label,Icon,id})=><Link key={to} to={to} aria-current={id&&active===id?'page':undefined}><Icon size={28} aria-hidden="true"/><strong>{t(label)}</strong><ArrowUpRight size={18} aria-hidden="true"/></Link>)}</nav></div>
 {returnLink}
 <div className="nx-account-layout"><nav className="nx-account-nav" aria-label={t('Mon profil')}>{tabs.map(([id,label,Icon])=><Link key={id} to={href(id)} aria-current={active===id?'page':undefined}><Icon size={20} aria-hidden="true"/><span>{t(label)}</span><ArrowUpRight size={15} aria-hidden="true"/></Link>)}<Link to="/orders"><Package size={20} aria-hidden="true"/><span>{t('Mes commandes')}</span><ArrowUpRight size={15} aria-hidden="true"/></Link></nav>
 <div className="nx-account-main"><header><UserRound size={22} aria-hidden="true"/><h2>{t(tabs.find(([id])=>id===active)?.[1]||'account.profile')}</h2></header>{children}</div></div>
 </section>;
}
