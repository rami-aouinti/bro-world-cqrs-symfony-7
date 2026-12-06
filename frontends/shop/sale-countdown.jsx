import React,{useEffect,useState} from 'react';
import {useQueryClient} from '@tanstack/react-query';
import {Clock3} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {saleInfo} from './sale-model';
import {remainingTime,flashLabel} from './sale-countdown-model';

// One shared clock for mounted promotion consumers, no timer for ordinary products.
let listeners=new Set(),timer=null;
function subscribe(fn){
 listeners.add(fn);
 if(timer===null)timer=setInterval(()=>{const now=Date.now();for(const listener of listeners)listener(now)},1000);
 return ()=>{listeners.delete(fn);if(!listeners.size&&timer!==null){clearInterval(timer);timer=null}};
}
const refreshed=new WeakMap();
function refreshExpired(client,key){
 let keys=refreshed.get(client);if(!keys){keys=new Map();refreshed.set(client,keys)}
 const now=Date.now();
 for(const [k,v] of keys)if(now-v>60000)keys.delete(k);
 if(keys.has(key))return;
 keys.set(key,now);
 // Coalesce all expirations within the same second across product cards.
 const bucket='batch:'+Math.floor(now/1000);
 if(keys.has(bucket))return;keys.set(bucket,now);
 void client.invalidateQueries({predicate:q=>['store-infinite-catalog','home-hot-deals','homepage','home-recent','home-related'].includes(q.queryKey[0])||(q.queryKey[0]==='resource'&&typeof q.queryKey[3]==='string'&&q.queryKey[3].startsWith('/api/catalog/public/products')),refetchType:'active'});
}
export function useSaleClock(product){
 const client=useQueryClient(),info=saleInfo(product),end=info?.endsAt;
 const [now,setNow]=useState(Date.now);
 useEffect(()=>{if(!end||!remainingTime(end)?.seconds)return;setNow(Date.now());return subscribe(setNow)},[end]);
 const time=remainingTime(end,now);
 const expired=Boolean(info&&time&&time.seconds===0);
 useEffect(()=>{if(expired)refreshExpired(client,product.id+':'+end)},[expired,client,product.id,end]);
 return {sale:expired?null:info,expired};
}
export function SaleCountdown({endsAt}){
 const {t}=useLocale(),[now,setNow]=useState(Date.now);
 useEffect(()=>{if(!endsAt||!remainingTime(endsAt)?.seconds)return;setNow(Date.now());return subscribe(setNow)},[endsAt]);
 const time=remainingTime(endsAt,now);
 if(!time||time.seconds===0||time.seconds>86400)return null;
 return <span className="bw-sale-countdown" aria-label={t('Offer ends in')+' '+flashLabel(time)}><Clock3 size={14} aria-hidden="true"/><span>{t('Offer ends in')} <b>{flashLabel(time)}</b></span></span>;
}
