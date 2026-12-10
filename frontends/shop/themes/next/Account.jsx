import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,Package} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './next-account.css';

export function NextAccount({tabs,active,params,returnLink,children}){
 const {t}=useLocale();
 const href=id=>{const next=new URLSearchParams(params);next.set('tab',id);return '/profile?'+next.toString()};
 return <section className="customer-account customer-page nx-account bw-account-workspace" aria-label={t('Mon profil')}>
 <div className="nx-account-layout bw-account-workspace-layout">
 <nav className="nx-account-nav bw-account-workspace-nav" aria-label={t('Mon profil')}>
 {tabs.map(([id,label,Icon])=><Link key={id} to={href(id)} aria-current={active===id?'page':undefined}><Icon size={20} aria-hidden="true"/><span>{t(label)}</span><ArrowUpRight size={16} aria-hidden="true"/></Link>)}
 <Link to="/orders"><Package size={20} aria-hidden="true"/><span>{t('Mes commandes')}</span><ArrowUpRight size={16} aria-hidden="true"/></Link>
 </nav>
 <div className="nx-account-main bw-account-workspace-main">{returnLink}{children}</div>
 </div>
 </section>;
}
