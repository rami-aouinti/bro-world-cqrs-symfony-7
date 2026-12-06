export const businessText=(...values)=>values.find(v=>typeof v==='string'&&v.trim()&&!/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(v.trim())&&!/^[0-9a-f]{32,64}$/i.test(v.trim()))?.trim()||'';
export const customerName=row=>businessText(row?.customer_name,row?.shipping?.name,row?.customer_email);
export const orderNumber=row=>businessText(row?.order_number,row?.order_reference,row?.reference);
export const paymentNumber=row=>businessText(row?.payment_reference,row?.payment_number,row?.provider_reference);
export const productName=row=>businessText(row?.name,row?.product_name,row?.sku);
// Coalesce row references in a short window; only cache in-flight promises.
export function createReferenceLoader(call,limit=4){
 const pending=new Map(),groups=new Map(),queue=[];let active=0,timer=null;
 const drain=()=>{while(active<limit&&queue.length){const job=queue.shift();active++;Promise.resolve().then(job.run).finally(()=>{active--;drain()})}};
 function flush(){
  timer=null;
  for(const [endpoint,entries] of groups){
   for(let i=0;i<entries.length;i+=100){
    const chunk=entries.slice(i,i+100);
    queue.push({run:async()=>{try{
     const response=await call(endpoint+'?'+new URLSearchParams({ids:chunk.map(j=>j.id).join(',')}));
     const items=new Map((response.items||[]).map(row=>[String(row.id).toLowerCase(),row]));
     for(const j of chunk)j.resolve(items.get(j.id)||null);
    }catch(error){for(const j of chunk)j.reject(error)}finally{for(const j of chunk)pending.delete(j.path)}}});
   }
  }
  groups.clear();drain();
 }
 return path=>{
  if(pending.has(path))return pending.get(path);
  const match=path.match(/^\/api\/(catalog\/products|orders\/admin|users\/admin\/profiles|catalog\/suppliers)\/([a-f0-9-]{36})$/i);
  if(!match){
   const promise=new Promise((resolve,reject)=>{
    queue.push({run:async()=>{try{resolve(await call(path))}catch(error){reject(error)}finally{pending.delete(path)}}});
   });
   pending.set(path,promise);drain();return promise;
  }
  const endpoint='/api/'+match[1]+'/references',id=match[2].toLowerCase();
  const promise=new Promise((resolve,reject)=>{if(!groups.has(endpoint))groups.set(endpoint,[]);groups.get(endpoint).push({path,id,resolve,reject})});
  pending.set(path,promise);if(timer===null)timer=setTimeout(flush,15);return promise;
 };
}
