export const businessText=(...values)=>values.find(v=>typeof v==='string'&&v.trim()&&!/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(v.trim())&&!/^[0-9a-f]{32,64}$/i.test(v.trim()))?.trim()||'';
export const customerName=row=>businessText(row?.customer_name,row?.shipping?.name,row?.customer_email);
export const orderNumber=row=>businessText(row?.order_number,row?.order_reference,row?.reference);
export const paymentNumber=row=>businessText(row?.payment_reference,row?.payment_number,row?.provider_reference);
export const productName=row=>businessText(row?.name,row?.product_name,row?.sku);
export function createReferenceLoader(call,limit=4){
 const cache=new Map(),queue=[];let active=0;
 const drain=()=>{while(active<limit&&queue.length){const job=queue.shift();active++;Promise.resolve().then(()=>call(job.path)).then(value=>{job.resolve(value)}).catch(error=>{cache.delete(job.path);job.reject(error)}).finally(()=>{active--;drain()})}};
 return path=>{if(cache.has(path))return cache.get(path);const promise=new Promise((resolve,reject)=>queue.push({path,resolve,reject}));cache.set(path,promise);if(cache.size>200)cache.delete(cache.keys().next().value);drain();return promise};
}
