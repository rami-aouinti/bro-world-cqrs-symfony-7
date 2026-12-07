import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight,Instagram,Facebook,Mail,Phone} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import {BrandLogoList} from '../../../shared/brand-logos';
import {NewsletterSignup} from '../../newsletter';
import './luxury-footer.css';

export function LuxuryFooter({assets:s,pages,groups}){
 const {t}=useLocale();
 const legal=pages.filter(p=>p.category==='legal');
 return <footer className="lx-footer">
 <div className="lx-footer-editorial"><div><span className="lx-footer-kicker">BRO WORLD / {t('luxury.stayConnected')}</span><h2>{s.shopTitle}</h2><p>{s.shopDescription}</p>{s.signature&&<p className="lx-footer-signature">{s.signature}</p>}</div><div className="lx-footer-newsletter"><NewsletterSignup/></div></div>
 <div className="lx-footer-directory">
 {groups.map(([id,label])=><section key={id}><h3>{t(label)}</h3>{id==='company'&&<Link to="/connect">Bro World Connect <ArrowUpRight size={14}/></Link>}{pages.filter(p=>p.category===id).map(p=><Link key={p.slug} to={'/pages/'+p.slug}>{p.title}<ArrowUpRight size={14}/></Link>)}</section>)}
 <section><h3>{t('Kontakt')}</h3>{[s.street,s.postalCode,s.city,s.country].some(Boolean)&&<address>{s.street}<br/>{[s.postalCode,s.city,s.country].filter(Boolean).join(' ')}</address>}{s.phone&&<a href={'tel:'+s.phone}><Phone size={15}/>{s.phone}</a>}{s.email&&<a href={'mailto:'+s.email}><Mail size={15}/>{s.email}</a>}{s.openingHours&&<p>{s.openingHours}</p>}{s.whatsappNumber&&<a href={'https://wa.me/'+s.whatsappNumber.slice(1)} target="_blank" rel="noopener noreferrer">WhatsApp · {s.whatsappNumber}<ArrowUpRight size={14}/></a>}{!s.phone&&!s.email&&pages.some(p=>p.slug==='contact')&&<Link to="/pages/contact">{t('Kontaktinformationen')}</Link>}</section>
 </div>
 <div className="lx-footer-partners"><section><h3>{t('Social Media')}</h3><div className="lx-footer-social">{s.facebookUrl&&<a href={s.facebookUrl} target="_blank" rel="noopener noreferrer" aria-label="Facebook"><Facebook size={20}/></a>}{s.instagramUrl&&<a href={s.instagramUrl} target="_blank" rel="noopener noreferrer" aria-label="Instagram"><Instagram size={20}/></a>}</div></section><section><h3>{t('Versandpartner')}</h3><BrandLogoList items={s.shippingCarriers} label={t('Versandpartner')}/></section><section><h3>{t('Zahlungsarten')}</h3><BrandLogoList items={s.paymentMethods} label={t('Zahlungsarten')}/></section></div>
 <div className="lx-footer-wordmark"><Link to="/">{s.shopTitle}</Link></div>
 <div className="lx-footer-bottom"><span>© {new Date().getFullYear()} {s.shopTitle}</span><div>{legal.map(p=><Link key={p.slug} to={'/pages/'+p.slug}>{p.title}</Link>)}</div></div>
 </footer>;
}
