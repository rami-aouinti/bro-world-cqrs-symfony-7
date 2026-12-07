import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUp,ArrowUpRight,Mail,Phone,MapPin,Clock,Facebook,Instagram,MessageCircle,Sparkles} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {BrandLogoList} from '../../../shared/brand-logos';
import {NewsletterSignup} from '../../newsletter';
import './next-footer.css';

export function NextFooter({assets:s,pages,groups}){
 const {t}=useLocale(),legal=pages.filter(p=>p.category==='legal');
 const hasAddress=[s.street,s.postalCode,s.city,s.country].some(Boolean);
 return <footer className="nx-footer"><div className="nx-footer-inner">
 <div className="nx-footer-bento">
 <section className="nx-footer-brand"><Link to="/" className="nx-footer-brand-link"><Sparkles size={26} aria-hidden="true"/>{s.shopTitle}</Link><p>{s.shopDescription}</p>{s.signature&&<p>{s.signature}</p>}{(s.facebookUrl||s.instagramUrl)&&<div className="nx-footer-social">{s.facebookUrl&&<a href={s.facebookUrl} target="_blank" rel="noopener noreferrer" aria-label="Facebook"><Facebook size={20} aria-hidden="true"/></a>}{s.instagramUrl&&<a href={s.instagramUrl} target="_blank" rel="noopener noreferrer" aria-label="Instagram"><Instagram size={20} aria-hidden="true"/></a>}</div>}</section>
 <div className="nx-footer-newsletter"><NewsletterSignup/></div>
 {groups.map(([id,label])=><section className="nx-footer-directory" key={id}><h3>{t(label)}</h3>{id==='company'&&<Link to="/connect">Bro World Connect <ArrowUpRight size={14} aria-hidden="true"/></Link>}{id==='service'&&<Link to="/orders">{t('Mes commandes')} <ArrowUpRight size={14} aria-hidden="true"/></Link>}{pages.filter(p=>p.category===id).map(p=><Link key={p.slug} to={'/pages/'+p.slug}>{p.title}<ArrowUpRight size={14} aria-hidden="true"/></Link>)}</section>)}
 <section className="nx-footer-directory"><h3>{t('Kontakt')}</h3>{hasAddress&&<address><MapPin size={16} aria-hidden="true"/><span>{s.street}<br/>{[s.postalCode,s.city,s.country].filter(Boolean).join(' ')}</span></address>}{s.phone&&<a href={'tel:'+s.phone}><Phone size={16} aria-hidden="true"/>{s.phone}</a>}{s.email&&<a href={'mailto:'+s.email}><Mail size={16} aria-hidden="true"/>{s.email}</a>}{s.openingHours&&<p><Clock size={16} aria-hidden="true"/>{s.openingHours}</p>}{s.whatsappNumber&&<a href={'https://wa.me/'+s.whatsappNumber.slice(1)} target="_blank" rel="noopener noreferrer"><MessageCircle size={16} aria-hidden="true"/>WhatsApp · {s.whatsappNumber}</a>}{!s.phone&&!s.email&&pages.some(p=>p.slug==='contact')&&<Link to="/pages/contact">{t('Kontaktinformationen')}</Link>}</section>
 {s.shippingCarriers?.length>0&&<section className="nx-footer-partner"><h3>{t('Versandpartner')}</h3><BrandLogoList items={s.shippingCarriers} label={t('Versandpartner')}/></section>}
 {s.paymentMethods?.length>0&&<section className="nx-footer-partner"><h3>{t('Zahlungsarten')}</h3><BrandLogoList items={s.paymentMethods} label={t('Zahlungsarten')}/></section>}
 </div><div className="nx-footer-bottom"><span>© {new Date().getFullYear()} {s.shopTitle}</span><div>{legal.map(p=><Link key={p.slug} to={'/pages/'+p.slug}>{p.title}</Link>)}</div><button type="button" onClick={()=>window.scrollTo({top:0,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})}><ArrowUp size={18} aria-hidden="true"/>{t('Retour en haut')}</button></div>
 </div></footer>;
}
