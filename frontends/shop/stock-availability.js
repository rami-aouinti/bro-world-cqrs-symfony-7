// Coalesce availability requests from cards mounted together into batches of 50.
import {useQuery} from '@tanstack/react-query';
import {api} from '../shared/api';
import {stockRequirements,sellableQuantity,cartConsumption} from './stock-model.js';
const pending=new Map();
let timer;
function requestStock(id){
 return new Promise((resolve,reject)=>{
  const listeners=pending.get(id)||[];listeners.push({resolve,reject});pending.set(id,listeners);
  if(!timer)timer=setTimeout(flush,25);
 });
}
async function flush(){
 timer=null;
 const entries=[...pending];pending.clear();
 for(let offset=0;offset<entries.length;offset+=50){
  const batch=entries.slice(offset,offset+50);
  try{
   const response=await api('/api/inventory/public/availability?ids='+encodeURIComponent(batch.map(([id])=>id).join(',')));
   const items=new Map((response.items||[]).map(x=>[x.id,x.available]));
   for(const [id,listeners] of batch){
    const value=items.get(id);
    for(const listener of listeners){
     if(Number.isInteger(value)&&value>=0&&value<=9900)listener.resolve(value);
     else listener.reject(new Error('Invalid availability response'));
    }
   }
  }catch(error){for(const [,listeners] of batch)for(const listener of listeners)listener.reject(error)}
 }
}
export function useStockAvailability(product,cart=[]){
 const requirements=stockRequirements(product);
 const ids=[...new Set((requirements||[]).map(x=>x.id))].sort();
 const query=useQuery({queryKey:['stock-availability',ids],enabled:ids.length>0,queryFn:async()=>Object.fromEntries(await Promise.all(ids.map(async id=>[id,await requestStock(id)]))),staleTime:15000,refetchInterval:30000,refetchIntervalInBackground:false,retry:1});
 return {available:requirements===null?null:requirements.length?sellableQuantity(requirements,query.data||{},cartConsumption(cart,product.id)):0,pending:ids.length>0&&query.isPending,error:query.isError};
}
