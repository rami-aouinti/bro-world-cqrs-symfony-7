import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight} from 'lucide-react';
import {useLocale} from '../../../shared/locale';
import './next-card.css';

export function NextProductCard({path,name,photo,identity,rating,price,countdown,quick,cart,selection,dialog,savings}){
 const {t}=useLocale();
 return <article className="store-product bw-product-card bw-card-theme-next nx-product-card" data-card-theme="next">
 <div className="nx-card-visual"><Link to={path} aria-label={name}>{photo}</Link>{selection}</div>
 <div className="nx-card-content"><Link className="nx-card-title" to={path}>{identity}<ArrowUpRight size={16} aria-hidden="true"/></Link>{rating}
 <div className="nx-card-offer">{price}{savings&&<small className="nx-card-saving">{t('You save')} {savings}</small>}{countdown}</div></div>
 <div className="bw-card-footer nx-card-actions">{quick}{cart}</div>{dialog}
 </article>;
}
