import React from 'react';
import {Link,NavLink} from 'react-router-dom';
import {ArrowUpRight} from 'lucide-react';
import {LanguageSelect} from '../../../shared/locale';
import {CartLink} from '../../commerce';
import {SelectionLinks} from '../../selection';
import {SearchSuggestions} from '../../search';
import {CategoryCommand} from '../../catalog-select';
import {Account,StoreIcon,useStoreHeader} from '../../store-header';
import {LuxuryMegaMenu} from './MegaMenu.jsx';
import './luxury-header.css';

export function LuxuryHeader(){
 const {headerRef,t,settings,query,q,setQ,search}=useStoreHeader();
 return <header ref={headerRef} className="store-appbar lx-header">
 <div className="lx-header-edition"><span>{t('luxury.edit')} / BRO WORLD</span><Link to="/brands">{t('Brands')} <ArrowUpRight size={12}/></Link></div>
 <div className="store-left lx-header-brand"><Link to="/" className="store-brand">{settings.logo&&<img className="configured-shop-logo" src={settings.logo} alt="" referrerPolicy="no-referrer"/>}<span>{settings.shopTitle}</span></Link></div>
 <form className="store-search lx-header-search" role="search" onSubmit={e=>{e.preventDefault();search(q)}}><button className="store-search-button" aria-label={t('search')} type="submit"><StoreIcon name="search"/></button><SearchSuggestions value={q} onSearch={search} onChange={v=>{setQ(v);if(!v&&query)search('')}}/><span className="bw-desktop-command"><CategoryCommand/></span></form>
 <div className="store-right lx-header-actions"><SelectionLinks/><CartLink/><LanguageSelect/><Account/></div>
 <nav className="bw-store-primary-nav lx-header-nav" aria-label={t('Catalogue')}><LuxuryMegaMenu/><NavLink to="/catalog">{t('Catalogue')}</NavLink><NavLink to="/brands">{t('Brands')}</NavLink><NavLink to="/gift-cards">{t('Gift Cards')}</NavLink><NavLink to="/sale">{t('Sale')}</NavLink></nav>
 </header>;
}
