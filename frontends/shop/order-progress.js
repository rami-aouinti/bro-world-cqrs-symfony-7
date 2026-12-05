export function orderProgress(status){
 const stages=['pending','reserved','authorized','paid'];
 if(['cancelled','declined','compensating'].includes(status))return {interrupted:true,stages:stages.map(key=>({key,state:'unknown'}))};
 const index=stages.indexOf(status);
 return {interrupted:false,stages:stages.map((key,i)=>({key,state:index<0?'unknown':i<index?'complete':i===index?(status==='paid'?'complete':'current'):'upcoming'}))};
}
