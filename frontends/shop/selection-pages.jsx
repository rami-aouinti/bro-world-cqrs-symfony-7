import {StoreSkeleton,ProductGridSkeleton} from './skeletons';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {api,money} from '../shared/api';
import {EmptyState,LoadingState,Button,PageHeader} from '../shared/ui';
import {useSelection} from './selection';
import {ProductCard} from './catalog-product';
import {RefreshCw,Trash2} from 'lucide-react';
import {comparisonRows} from './comparison-model.js';
import './smart-storefront.css';
const safeImage=value=>{if(typeof value!=='string')return null;if(/^\/api\/catalog\/public\/media\/[0-9a-f-]{36}$/i.test(value))return value;try{const u=new URL(value);return u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'?u.href:null}catch{return null}};
function useProducts(ids){
 const key=ids.join(',');
 const [state,setState]=useState({key:null,rows:[],error:false});
 const [revision,setRevision]=useState(0);
 useEffect(()=>{
  if(!key)return;
  const controller=new AbortController();
  const {signal}=controller;
  setState({key:null,rows:[],error:false});
  api('/api/catalog/public/products/batch?'+new URLSearchParams({ids:key}),{signal})
   .then(({items})=>{
    const byId=new Map(items.map(product=>[product.id,product]));
    if(!signal.aborted)setState({key,rows:key.split(',').map(id=>({id,product:byId.get(id)??null})),error:false});
   })
   .catch(()=>{if(!signal.aborted)setState({key,rows:[],error:true})});
  return()=>controller.abort();
 },[key,revision]);
 return {
  rows:state.key===key?state.rows:[],
  loading:Boolean(key&&state.key!==key),
  error:state.key===key&&state.error,
  refresh:()=>setRevision(x=>x+1),
 };
}
function ProductImage({product}){const src=safeImage(product.thumbnail||product.images?.[0]);return src?<img className="bw-selection-photo" src={src} alt={product.name} loading="lazy" decoding="async" referrerPolicy="no-referrer"/>:<div className="bw-selection-photo" aria-hidden="true">◇</div>}
export function SelectionPage({kind,embedded=false}){
 const {t}=useLocale();
 const [differencesOnly,setDifferencesOnly]=useState(false);
 const s=useSelection(),ids=s[kind],{rows,loading,error,refresh}=useProducts(ids),compare=kind==='compare';
 const title=compare?'Comparer les produits':'Mes favoris';
 const fields=[['Prix',p=>money(p)],['Marque',p=>p.brand],['Catégorie',p=>p.category],['Note source',p=>p.rating==null?null:p.rating+' / 5'],['Disponibilité catalogue',p=>p.availabilityStatus],['Garantie',p=>p.warrantyInformation],['Retour',p=>p.returnPolicy],['Poids source',p=>p.weight],['Dimensions source',p=>p.dimensions?Object.values(p.dimensions).join(' × '):null]];
 const comparedFields=comparisonRows(fields,rows.map(row=>row.product),differencesOnly);
 return <section className="bw-selection-page" data-v3-full-page={!embedded?kind:undefined}>{!embedded&&<PageHeader eyebrow="BRO WORLD" title={title} description={compare?'Comparez jusqu’à quatre produits, sans conversion de devise.':s.account?undefined:'Retrouvez les produits enregistrés sur ce navigateur.'} actions={<Link className="btn secondary" to="/catalog"><T>{"Catalogue"}</T></Link>}/> }
 {!compare&&s.wishlistOverflow&&<p role="status"><T>{"Des favoris restent enregistrés sur cet appareil car la liste est pleine."}</T></p>}
 {!compare&&s.wishlistError&&<p role="alert"><T>{"Une erreur est survenue."}</T> <Button variant="secondary" onClick={s.wishlistRetry}><T>{"Réessayer"}</T></Button></p>}
 {!compare&&s.wishlistPending?<StoreSkeleton kind={compare?'compare':'favorites'}/>:!ids.length?<EmptyState title={compare?'Aucun produit à comparer':'Aucun favori'} action={<Link className="btn" to="/catalog"><T>{"Découvrir les produits"}</T></Link>}/>:<><div className="bw-selection-toolbar">{compare&&<><span>{t('selection.count',{count:ids.length})}</span><label className="bw-compare-toggle"><input type="checkbox" checked={differencesOnly} onChange={e=>setDifferencesOnly(e.target.checked)}/>{t('Show differences only')}</label></>}<div className="bw-selection-toolbar-actions"><Button variant="secondary" onClick={refresh} disabled={loading}><RefreshCw size={16} aria-hidden="true"/><T>{"Actualiser"}</T></Button><Button variant="secondary" disabled={!compare&&s.wishlistDisabled} onClick={()=>{if(window.confirm(t('Vider cette sélection ?')))s.clear(kind)}}><Trash2 size={16} aria-hidden="true"/><T>{"Tout retirer"}</T></Button></div></div>{loading?<StoreSkeleton kind={compare?'compare':'favorites'}/>:error?<p role="alert"><T>{"Une erreur est survenue."}</T></p>:compare?<div className="tablewrap bw-compare-table"><table><thead><tr><th scope="col"><T>{"Caractéristiques"}</T></th>{rows.map(({id,product:p})=><th scope="col" key={id}>{p?<><Link to={'/products/'+id}><ProductImage product={p}/><strong>{p.name}</strong></Link></>:<span><T>{"Produit indisponible"}</T></span>}<Button variant="secondary" onClick={()=>s.toggle(kind,id)}><T>{"Retirer"}</T></Button></th>)}</tr></thead><tbody>{comparedFields.map(({label,values,different})=><tr key={label} data-different={different}><th scope="row">{t(label)}{different&&<small className="bw-compare-difference">{t('Different')}</small>}</th>{rows.map(({id},i)=><td key={id}>{values[i]??'—'}</td>)}</tr>)}{!comparedFields.length&&<tr><td colSpan={rows.length+1}>{t('No comparable differences')}</td></tr>}</tbody></table></div>:<div className="store-product-grid">{rows.map(({id,product:p})=>p?<ProductCard key={id} product={p}/>:<article className="card bw-favorite-card" key={id}><p><T>{"Produit indisponible."}</T></p><Button variant="secondary" disabled={s.wishlistDisabled} onClick={()=>s.toggle(kind,id)}><T>{"Retirer"}</T></Button></article>)}</div>}</>}
 </section>
}
