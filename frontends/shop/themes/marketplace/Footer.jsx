import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUp,Mail,Phone,MapPin,Clock,Facebook,Instagram,MessageCircle} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {BrandLogoList} from '../../../shared/brand-logos';
import {NewsletterSignup} from '../../newsletter';
import './marketplace-footer.css';

export function MarketplaceFooter({assets:s,pages,groups}){
 const {t}=useLocale(),legal=pages.filter(p=>p.category==='legal');
 const hasAddress=[s.street,s.postalCode,s.city,s.country].some(Boolean);
 return <footer className="mp-footer">
 <button className="mp-footer-top" type="button" onClick={()=>window.scrollTo({top:0,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})}><ArrowUp size={17} aria-hidden="true"/>{t('Retour en haut')}</button>
 <div className="mp-footer-inner">
 <NewsletterSignup/>
 <div className="mp-footer-directory">
 {groups.map(([id,label])=><section key={id}><h3>{t(label)}</h3>{id==='company'&&<Link to="/connect">Bro World Connect</Link>}{id==='service'&&<Link to="/orders">{t('Mes commandes')}</Link>}{pages.filter(p=>p.category===id).map(p=><Link key={p.slug} to={'/pages/'+p.slug}>{p.title}</Link>)}</section>)}
 <section><h3>{t('Kontakt')}</h3>{hasAddress&&<address><MapPin size={16} aria-hidden="true"/><span>{s.street}<br/>{[s.postalCode,s.city,s.country].filter(Boolean).join(' ')}</span></address>}{s.phone&&<a href={'tel:'+s.phone}><Phone size={16} aria-hidden="true"/>{s.phone}</a>}{s.email&&<a href={'mailto:'+s.email}><Mail size={16} aria-hidden="true"/>{s.email}</a>}{s.openingHours&&<p><Clock size={16} aria-hidden="true"/>{s.openingHours}</p>}{s.whatsappNumber&&<a href={'https://wa.me/'+s.whatsappNumber.slice(1)} target="_blank" rel="noopener noreferrer"><MessageCircle size={16} aria-hidden="true"/>WhatsApp · {s.whatsappNumber}</a>}{!s.phone&&!s.email&&pages.some(p=>p.slug==='contact')&&<Link to="/pages/contact">{t('Kontaktinformationen')}</Link>}</section>
 </div>
 <div className="mp-footer-partners">
 <section><Link className="mp-footer-brand" to="/">{s.shopTitle}</Link><p>{s.shopDescription}</p>{s.signature&&<p>{s.signature}</p>}{(s.facebookUrl||s.instagramUrl)&&<div className="mp-footer-social">{s.facebookUrl&&<a href={s.facebookUrl} target="_blank" rel="noopener noreferrer" aria-label="Facebook"><Facebook size={20}/></a>}{s.instagramUrl&&<a href={s.instagramUrl} target="_blank" rel="noopener noreferrer" aria-label="Instagram"><Instagram size={20}/></a>}</div>}</section>
 {s.shippingCarriers?.length>0&&<section><h3>{t('Versandpartner')}</h3><BrandLogoList items={s.shippingCarriers} label={t('Versandpartner')}/></section>}
 {s.paymentMethods?.length>0&&<section><h3>{t('Zahlungsarten')}</h3><BrandLogoList items={s.paymentMethods} label={t('Zahlungsarten')}/></section>}
 </div>
 <div className="mp-footer-bottom"><span>© {new Date().getFullYear()} {s.shopTitle}</span><div>{legal.map(p=><Link key={p.slug} to={'/pages/'+p.slug}>{p.title}</Link>)}</div></div>
 </div></footer>;
}
