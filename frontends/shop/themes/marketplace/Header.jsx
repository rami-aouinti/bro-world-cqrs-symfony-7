import React from 'react';
import {Link,NavLink} from 'react-router-dom';
import {Search,Tags,Gift,Package,Clock,ArrowLeftRight,LayoutGrid} from 'lucide-react';
import {LanguageSelect} from '../../../shared/locale';
import {CartLink} from '../../commerce';
import {SelectionLinks} from '../../selection';
import {SearchSuggestions} from '../../search';
import {CategoryCommand} from '../../catalog-select';
import {MarketplaceMegaMenu} from './MegaMenu.jsx';
import {Account,useStoreHeader} from '../../store-header';
import './marketplace-header.css';

const links=[['/catalog','Catalogue',LayoutGrid],['/sale','Sale',Tags],['/gift-cards','Gift Cards',Gift],['/brands','Brands',Package],['/recent','history',Clock],['/compare','compare',ArrowLeftRight]];
export function MarketplaceHeader(){
 const {headerRef,t,settings,query,q,setQ,search}=useStoreHeader();
 return <header ref={headerRef} className="store-appbar mp-header">
 <div className="store-left mp-header-brand"><Link to="/" className="store-brand">{settings.logo?<img className="configured-shop-logo" src={settings.logo} alt="" referrerPolicy="no-referrer"/>:<span className="mp-brand-mark" aria-hidden="true">BW</span>}<span>{settings.shopTitle}</span></Link></div>
 <form className="store-search mp-header-search" role="search" onSubmit={e=>{e.preventDefault();search(q)}}>
 <span className="bw-desktop-command"><CategoryCommand/></span>
 <SearchSuggestions value={q} onSearch={search} onChange={v=>{setQ(v);if(!v&&query)search('')}}/>
 <button className="store-search-button mp-search-submit" type="submit" aria-label={t('search')}><Search size={23} aria-hidden="true"/></button>
 </form>
 <div className="store-right mp-header-actions"><LanguageSelect/><SelectionLinks/><Account/><CartLink/></div>
 <nav className="bw-store-primary-nav mp-header-nav" aria-label={t('Catalogue')}><MarketplaceMegaMenu/>{links.map(([to,label,Icon])=><NavLink key={to} to={to} end={to==='/catalog'}><Icon size={16} aria-hidden="true"/><span>{t(label)}</span></NavLink>)}</nav>
 </header>;
}
