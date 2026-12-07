import React from 'react';
import {Link,NavLink} from 'react-router-dom';
import {Sparkles,Search,LayoutGrid,Tags,Gift,Package} from 'lucide-react';
import {LanguageSelect} from '../../../shared/locale';
import {CartLink} from '../../commerce';
import {SelectionLinks} from '../../selection';
import {SearchSuggestions} from '../../search';
import {CategoryCommand} from '../../catalog-select';
import {CatalogMenu} from '../../catalog-menu';
import {Account,useStoreHeader} from '../../store-header';
import './next-header.css';

const destinations=[['/catalog','Catalogue',LayoutGrid],['/sale','Sale',Tags],['/brands','Brands',Package],['/gift-cards','Gift Cards',Gift]];
export function NextHeader(){
 const {headerRef,t,settings,query,q,setQ,search}=useStoreHeader();
 return <header ref={headerRef} className="store-appbar nx-header">
 <div className="store-left nx-header-brand"><Link to="/" className="store-brand">{settings.logo?<img className="configured-shop-logo" src={settings.logo} alt="" referrerPolicy="no-referrer"/>:<span className="nx-brand-mark"><Sparkles size={22} aria-hidden="true"/></span>}<span>{settings.shopTitle}</span></Link></div>
 <form className="store-search nx-header-search" role="search" onSubmit={e=>{e.preventDefault();search(q)}}>
 <button type="submit" className="store-search-button" aria-label={t('search')}><Search size={20} aria-hidden="true"/></button>
 <SearchSuggestions value={q} onSearch={search} onChange={v=>{setQ(v);if(!v&&query)search('')}}/>
 <span className="bw-desktop-command"><CategoryCommand/></span>
 </form>
 <div className="store-right nx-header-actions"><SelectionLinks/><LanguageSelect/><Account/><CartLink/></div>
 <nav className="bw-store-primary-nav nx-header-nav" aria-label={t('Catalogue')}><CatalogMenu/>{destinations.map(([to,label,Icon])=><NavLink key={to} to={to} end={to==='/catalog'}><Icon size={16} aria-hidden="true"/><span>{t(label)}</span></NavLink>)}</nav>
 </header>;
}
