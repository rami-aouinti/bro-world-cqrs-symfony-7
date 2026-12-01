import {useEffect} from 'react';
export function useProductSeo(p,language,image){
 useEffect(()=>{
  if(!p)return;
  const previousTitle=document.title,previousLang=document.documentElement.lang;
  const localized=p.content?.translations?.[language];
  const title=p.content?.seo?.title||localized?.name||p.name;
  const description=p.content?.seo?.description||localized?.description||p.description||'';
  const canonical=p.canonical_url||new URL(p.canonical_path||'/products/'+p.id,location.origin).href;
  const photo=image(p.thumbnail||p.images?.[0]);
  const absolutePhoto=photo?new URL(photo,canonical).href:null;
  const nodes=[];
  const meta=(key,value,property=false)=>{if(!value)return;const node=document.createElement('meta');node.setAttribute(property?'property':'name',key);node.content=value;document.head.appendChild(node);nodes.push(node)};
  document.title=title;document.documentElement.lang=language;
  meta('description',description);meta('og:title',title,true);meta('og:description',description,true);meta('og:type','product',true);meta('og:url',canonical,true);meta('og:image',absolutePhoto,true);meta('product:price:amount',(Number(p.cents)/100).toFixed(2),true);meta('product:price:currency',p.currency,true);meta('twitter:card',absolutePhoto?'summary_large_image':'summary');meta('twitter:title',title);meta('twitter:description',description);meta('twitter:image',absolutePhoto);
  const link=document.createElement('link');link.rel='canonical';link.href=canonical;document.head.appendChild(link);nodes.push(link);
  const structured={'@context':'https://schema.org','@type':'Product',name:localized?.name||p.name,description,sku:p.sku||p.id,url:canonical,offers:{'@type':'Offer',price:(Number(p.cents)/100).toFixed(2),priceCurrency:p.currency,url:canonical}};
  if(absolutePhoto)structured.image=[absolutePhoto];if(p.brand)structured.brand={'@type':'Brand',name:p.brand};
  const json=document.createElement('script');json.type='application/ld+json';json.textContent=JSON.stringify(structured);document.head.appendChild(json);nodes.push(json);
  return()=>{document.title=previousTitle;document.documentElement.lang=previousLang;nodes.forEach(n=>n.remove())};
 },[p,language,image]);
}
