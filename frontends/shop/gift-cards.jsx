import React,{useState} from 'react';
import {Gift,Sparkles,ShoppingBag} from 'lucide-react';
import {Link} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import './gift-cards.css';
const amounts=[25,50,75,100,150,200,250,300];
const designs=['Classic','Premium','Birthday','Christmas'];
export function GiftCards(){
 const {t,locale}=useLocale();
 const [amount,setAmount]=useState(50),[design,setDesign]=useState('Classic'),[sender,setSender]=useState(''),[recipient,setRecipient]=useState(''),[message,setMessage]=useState('');
 const price=n=>new Intl.NumberFormat(locale,{style:'currency',currency:'EUR'}).format(n);
 return <section className="bw-gift-page"><div className="bw-gift-heading"><h1>{t('Gift Cards')}</h1><p>{t('Personalize a gift for someone special.')}</p></div><div className="bw-gift-layout"><div className={'bw-gift-preview bw-gift-'+design.toLowerCase()}><div className="bw-gift-brand"><Gift size={36}/><strong>BRO WORLD</strong></div><div><small>{t('Gift Cards')}</small><h2>{price(amount)}</h2></div><div className="bw-gift-message">{recipient&&<strong>{t('Recipient')}: {recipient}</strong>}{message&&<p>{message}</p>}{sender&&<small>{t('Sender')}: {sender}</small>}</div><Sparkles className="bw-gift-sparkles" size={76}/></div><div className="bw-gift-config"><fieldset><legend>{t('Choose amount')}</legend><div className="bw-gift-options">{amounts.map(n=><button type="button" key={n} aria-pressed={amount===n} onClick={()=>setAmount(n)}>{price(n)}</button>)}</div></fieldset><fieldset><legend>{t('Choose design')}</legend><div className="bw-gift-options">{designs.map(d=><button type="button" key={d} aria-pressed={design===d} onClick={()=>setDesign(d)}>{t(d)}</button>)}</div></fieldset><label>{t('Sender')}<input value={sender} maxLength={80} onChange={e=>setSender(e.target.value)}/></label><label>{t('Recipient')}<input value={recipient} maxLength={80} onChange={e=>setRecipient(e.target.value)}/></label><label>{t('Personal message')}<textarea value={message} maxLength={240} rows={3} onChange={e=>setMessage(e.target.value)}/><small>{message.length}/240</small></label><div className="bw-gift-total"><strong>{t('Total')}</strong><strong>{price(amount)}</strong></div><button type="button" disabled><ShoppingBag size={18}/>{t('Add to cart')}</button><p role="status">{t('Gift card purchases are not available yet.')}</p><Link to="/cart">{t('Apply your discount code at checkout.')}</Link></div></div></section>
}
