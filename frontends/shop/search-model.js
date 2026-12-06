export function normalizeSearch(value){
 return typeof value==='string'?value.trim().replace(/\s+/gu,' ').slice(0,100):'';
}
export function normalizeSearchHistory(value){
 if(!Array.isArray(value))return [];
 const seen=new Set(),result=[];
 for(const raw of value){
  const term=normalizeSearch(raw),key=term.toLowerCase();
  if(term.length<2||seen.has(key))continue;
  seen.add(key);result.push(term);
  if(result.length===6)break;
 }
 return result;
}
export function rememberSearch(history,value){
 const term=normalizeSearch(value);
 return normalizeSearchHistory(term.length>=2?[term,...history]:history);
}
