import React,{useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {X} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {api} from '../shared/api';
import {Photo,Rating,Price} from './catalog-product';
import {AddToCart} from './commerce';
const base='/api/catalog/public/products';
export function CatalogPreview({productId,onClose}){
 const {t,locale}=useLocale();
 const dialog=React.useRef(null),[product,setProduct]=useState(null),[error,setError]=useState('');
 const heading=React.useId();
 useEffect(()=>{const el=dialog.current;el.showModal();return()=>el.close()},[]);
 useEffect(()=>{const controller=new AbortController();api(base+'/'+encodeURIComponent(productId),{signal:controller.signal}).then(p=>{if(!controller.signal.aborted)setProduct(p)}).catch(e=>{if(!controller.signal.aborted)setError(e.message)});return()=>controller.abort()},[productId]);
 const p=product,translated=p?.content?.translations?.[locale];
 return <dialog ref={dialog} className="catalog-preview" aria-labelledby={heading} onCancel={e=>{e.preventDefault();onClose()}} onClick={e=>{if(e.target===dialog.current)onClose()}}>
 <div className="catalog-preview-head"><h2 id={heading}>{t('Produit')}</h2><button type="button" className="secondary" aria-label={t('Fermer')} onClick={onClose}><X size={20}/></button></div>
 {error?<p role="alert">{t(error)}</p>:!p?<p role="status">{t('Préparation de votre sélection…')}</p>:<div className="catalog-preview-body"><div className="store-product-photo"><Photo url={p.thumbnail||p.images?.[0]} name={p.name} metadata={p.responsive_images?.[p.thumbnail||p.images?.[0]]}/></div><div className="catalog-preview-info"><small>{p.brand||p.category}</small><h3>{translated?.name||p.name}</h3><Rating value={p.rating}/><Price product={p}/><p>{translated?.description||p.description||t('Description non disponible.')}</p>{p.bundle&&!p.bundle.configuration_available?<p role="alert">{t('Pack indisponible')}</p>:p.variants?.items?.length>0?<Link to={p.canonical_path||'/products/'+p.id} onClick={onClose}>{t('Choisir une variante')}</Link>:<AddToCart product={p}/>}<Link to={p.canonical_path||'/products/'+p.id} onClick={onClose}>{t('Découvrir')}</Link></div></div>}
 </dialog>
}
