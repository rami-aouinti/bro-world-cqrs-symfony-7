import {useEffect,useState} from 'react';
import {api} from '../shared/api';
import {T} from '../shared/locale';

export function CartCampaigns(){
 const [items,setItems]=useState([]);
 useEffect(()=>{
  const controller=new AbortController();
  api('/api/marketing/public/campaigns',{signal:controller.signal})
   .then(data=>{if(!controller.signal.aborted)setItems(Array.isArray(data?.items)?data.items:[])})
   .catch(()=>{});
  return()=>controller.abort();
 },[]);
 if(!items.length)return null;
 return <section className="card"><h2><T>{"campaigns.active"}</T></h2><ul>{items.map(item=><li key={item.id}>{item.name}</li>)}</ul><p className="muted"><T>{"campaigns.checkoutRules"}</T></p></section>;
}
