import React from 'react';
import {QRCodeSVG} from 'qrcode.react';
import {useLocale} from '../shared/locale';
import {productQrUrl} from './product-qr-url';

export function ProductQrCode({product}) {
 const {locale}=useLocale();
 const url=productQrUrl(product,window.location.origin);
 const label=({en:'Scan to open this product',de:'Scannen, um dieses Produkt zu öffnen',fr:'Scannez pour ouvrir ce produit',ar:'امسح الرمز لفتح هذا المنتج'})[locale]||'Scan to open this product';
 return <figure style={{margin:'1.5rem 0 0',display:'flex',alignItems:'center',gap:'1rem',flexWrap:'wrap'}}>
  <a href={url} aria-label={label} style={{display:'inline-flex',background:'#fff',padding:4,borderRadius:12}}>
   <QRCodeSVG value={url} size={132} level="M" marginSize={4} bgColor="#ffffff" fgColor="#000000" title={label}/>
  </a>
  <figcaption className="muted">{label}</figcaption>
 </figure>;
}
