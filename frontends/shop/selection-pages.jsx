import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {api,money} from '../shared/api';
import {EmptyState,LoadingState,Button,PageHeader} from '../shared/ui';
import {useSelection,SelectionActions} from './selection';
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
 const s=useSelection(),ids=s[kind],{rows,loading,error,refresh}=useProducts(ids),compare=kind==='compare';
 const title=compare?'Comparer les produits':'Mes favoris';
 const fields=[['Prix',p=>money(p)],['Marque',p=>p.brand],['Catégorie',p=>p.category],['Note source',p=>p.rating==null?null:p.rating+' / 5'],['Disponibilité catalogue',p=>p.availabilityStatus],['Garantie',p=>p.warrantyInformation],['Retour',p=>p.returnPolicy],['Poids source',p=>p.weight],['Dimensions source',p=>p.dimensions?Object.values(p.dimensions).join(' × '):null]];
 return <section className="bw-selection-page">{!embedded&&<PageHeader title={title} description={compare?'Comparez jusqu’à quatre produits, sans conversion de devise.':s.account?undefined:'Retrouvez les produits enregistrés sur ce navigateur.'} actions={<Link className="btn secondary" to="/"><T>{"Catalogue"}</T></Link>}/> }
 {!compare&&s.wishlistOverflow&&<p role="status"><T>{"Des favoris restent enregistrés sur cet appareil car la liste est pleine."}</T></p>}
 {!compare&&s.wishlistError&&<p role="alert"><T>{"Une erreur est survenue."}</T> <Button variant="secondary" onClick={s.wishlistRetry}><T>{"Réessayer"}</T></Button></p>}
 {!compare&&s.wishlistPending?<LoadingState/>:!ids.length?<EmptyState title={compare?'Aucun produit à comparer':'Aucun favori'} action={<Link className="btn" to="/"><T>{"Découvrir les produits"}</T></Link>}/>:<><div className="row"><span>{t('selection.count',{count:ids.length})}</span><Button variant="secondary" onClick={refresh}><T>{"Actualiser"}</T></Button><Button variant="secondary" disabled={!compare&&s.wishlistDisabled} onClick={()=>{if(window.confirm(t('Vider cette sélection ?')))s.clear(kind)}}><T>{"Tout retirer"}</T></Button></div>{loading?<LoadingState/>:error?<p role="alert"><T>{"Une erreur est survenue."}</T></p>:compare?<div className="tablewrap bw-compare-table"><table><thead><tr><th scope="col"><T>{"Caractéristiques"}</T></th>{rows.map(({id,product:p})=><th scope="col" key={id}>{p?<><Link to={'/products/'+id}><ProductImage product={p}/><strong>{p.name}</strong></Link></>:<span><T>{"Produit indisponible"}</T></span>}<Button variant="secondary" onClick={()=>s.toggle(kind,id)}><T>{"Retirer"}</T></Button></th>)}</tr></thead><tbody>{fields.map(([name,render])=><tr key={name}><th scope="row">{t(name)}</th>{rows.map(({id,product})=><td key={id}>{product?(render(product)??'—'):'—'}</td>)}</tr>)}</tbody></table></div>:<div className="store-product-grid">{rows.map(({id,product:p})=><article className="card bw-favorite-card" key={id}>{p?<><Link to={'/products/'+id}><ProductImage product={p}/><h3>{p.name}</h3><strong>{money(p)}</strong></Link><SelectionActions id={id}/></>:<><p><T>{"Produit indisponible."}</T></p><Button variant="secondary" disabled={s.wishlistDisabled} onClick={()=>s.toggle(kind,id)}><T>{"Retirer"}</T></Button></>}</article>)}</div>}</>}
 </section>
}
