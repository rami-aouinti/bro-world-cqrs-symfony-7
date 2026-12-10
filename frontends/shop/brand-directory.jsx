import React,{useState} from 'react';
import {Link} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {useResource} from '../shared/use-resource';
import {api} from '../shared/api';
import {catalogPaths} from '../shared/catalog-api';
export function BrandDirectory(){
 const {t,locale}=useLocale(),{data,error,refresh}=useResource(api,catalogPaths.brands()),[q,setQ]=useState('');
 const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase(locale);
 const groups=new Map();
 for(const b of [...(data?.items||[])].filter(b=>b.name&&b.slug&&normalize(b.name).includes(normalize(q.trim()))).sort((a,b)=>a.name.localeCompare(b.name,locale))){
 const initial=normalize(b.name.trim()).charAt(0).toUpperCase();const key=/^[A-Z]$/.test(initial)?initial:'#';if(!groups.has(key))groups.set(key,[]);groups.get(key).push(b);
 }
 return <section className="bw-brand-directory"><header className="bw-v3-brand-heading"><span className="bw-v3-page-kicker">BRO WORLD / {t('Brands')}</span><h1>{t('Marque')}</h1></header><input type="search" value={q} onChange={e=>setQ(e.target.value)} placeholder={t('Recherche')} aria-label={t('Recherche')}/>{error?<p role="alert">{t('Page indisponible.')} <button onClick={refresh}>{t('Réessayer')}</button></p>:!data?<p role="status">{t('Chargement…')}</p>:<><nav className="bw-brand-index" aria-label="A–Z">{[...groups.keys()].map(k=><a key={k} href={'#brand-'+encodeURIComponent(k)} onClick={e=>{e.preventDefault();document.getElementById('brand-'+k)?.scrollIntoView({block:'start'})}}>{k}</a>)}</nav><div className="bw-brand-groups">{[...groups].map(([k,items])=><section key={k} id={'brand-'+k}><h2>{k}</h2>{items.map(b=><Link key={b.slug} to={'/catalog?'+new URLSearchParams({brand:b.slug})}>{b.name}</Link>)}</section>)}</div>{!groups.size&&<p>{t('Aucun produit trouvé')}</p>}</>}</section>
}
