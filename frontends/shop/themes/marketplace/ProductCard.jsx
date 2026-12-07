import React from 'react';
import {Link} from 'react-router-dom';
import {useLocale} from '../../../shared/locale';
import './marketplace-card.css';

export function MarketplaceProductCard({path,name,photo,identity,rating,price,countdown,quick,cart,selection,dialog,savings}){
 const {t}=useLocale();
 return <article className="store-product bw-product-card bw-card-theme-marketplace mp-product-card" data-card-theme="marketplace">
 <div className="mp-card-media"><Link to={path} aria-label={name}>{photo}</Link>{selection}</div>
 <div className="mp-card-info"><Link className="mp-card-name" to={path}>{identity}</Link>{rating}
 <div className="mp-card-offer">{price}{savings&&<small className="mp-card-savings">{t('You save')} {savings}</small>}{countdown}</div>
 </div>
 <div className="bw-card-footer mp-card-actions">{quick}{cart}</div>
 {dialog}
 </article>;
}
