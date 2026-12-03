export const metrics = ['capturedMinor','refundedMinor','netMinor','invoicedMinor','creditedMinor','paidOrders','averageOrderMinor'];
export const defaultPreferences = () => ({metric:'netMinor',columns:[...metrics]});
export const preferenceKey = 'bw.reporting.preferences.v1';
export function normalizePreferences(value){
 const fallback=defaultPreferences();
 if(!value||typeof value!=='object')return fallback;
 const columns=Array.isArray(value.columns)?metrics.filter(field=>value.columns.includes(field)):[];
 return {metric:metrics.includes(value.metric)?value.metric:fallback.metric,columns:columns.length?columns:fallback.columns};
}
export function readPreferences(storage){
 try{return normalizePreferences(JSON.parse(storage.getItem(preferenceKey)||'null'));}catch{return defaultPreferences();}
}
export function savePreferences(storage,value){
 try{storage.setItem(preferenceKey,JSON.stringify(normalizePreferences(value)));}catch{}
}
export function toggleColumn(value,field){
 const current=normalizePreferences(value);
 if(!metrics.includes(field))return current;
 if(current.columns.includes(field)&&current.columns.length===1)return current;
 return normalizePreferences({...current,columns:current.columns.includes(field)?current.columns.filter(x=>x!==field):[...current.columns,field]});
}
