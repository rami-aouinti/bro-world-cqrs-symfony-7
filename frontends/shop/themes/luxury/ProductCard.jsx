import React from 'react';
import {Link} from 'react-router-dom';
import {ArrowUpRight} from 'lucide-react';
import './luxury-card.css';

// Presentation-only: all sale, review, cart and selection state comes from the shared controller.
export function LuxuryProductCard({path,name,photo,identity,rating,price,countdown,quick,cart,selection,dialog}){
 return <article className="store-product bw-product-card bw-card-theme-luxury lx-product-card" data-card-theme="luxury">
  <div className="lx-card-media"><Link to={path} aria-label={name}>{photo}</Link>{selection}<div className="lx-card-quick">{quick}</div></div>
  <div className="lx-card-caption"><Link to={path} className="lx-card-name">{identity}<ArrowUpRight size={17} aria-hidden="true"/></Link><div className="lx-card-price">{price}{countdown}</div>{rating}</div>
  <div className="lx-card-purchase bw-card-footer">{cart}</div>
  {dialog}
 </article>;
}
