import React from 'react';
import {Link} from 'react-router-dom';
import {useLocale} from '../shared/locale';
export function AccountNavigation({tabs,active,params}){
 const {t}=useLocale();
 return <nav className="account-navigation account-tabs" aria-label={t('account.navigation')}>
 {tabs.map(([id,label,Icon])=>{const next=new URLSearchParams(params);next.set('tab',id);return <Link key={id} to={{search:'?'+next.toString()}} aria-current={active===id?'page':undefined}><Icon size={18} aria-hidden="true"/><span>{t(label)}</span></Link>})}
 </nav>;
}
export function AccountSectionHeading({title,description,icon:Icon,actions,id}){
 const {t}=useLocale();
 return <div className="bw-account-section-heading"><div className="bw-account-heading">{Icon&&<span className="bw-account-symbol"><Icon size={24} aria-hidden="true"/></span>}<div><h2 id={id}>{t(title)}</h2>{description&&<p>{t(description)}</p>}</div></div>{actions&&<div className="bw-account-heading-actions">{actions}</div>}</div>;
}
export function AccountEmpty({icon:Icon,title,children}){
 const {t}=useLocale();
 return <div className="bw-account-empty">{Icon&&<Icon size={36} aria-hidden="true"/>}<h3>{t(title)}</h3>{children}</div>;
}
