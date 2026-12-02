export const emptyFilters={category:'',brand:'',currency:'',sort:'relevance',option:'',min:'',max:''};
export function normalizeCatalogParams(searchParams){
 const params=new URLSearchParams(searchParams);
 if(!params.get('currency')){
  params.delete('minCents');
  params.delete('maxCents');
  if(['price_asc','price_desc'].includes(params.get('sort')))params.delete('sort');
 }
 return params;
}
export function readFilters(params){return {...emptyFilters,...Object.fromEntries(Object.keys(emptyFilters).filter(k=>!['min','max'].includes(k)&&params.has(k)).map(k=>[k,params.get(k)])),min:params.has('minCents')?String(Number(params.get('minCents'))/100):'',max:params.has('maxCents')?String(Number(params.get('maxCents'))/100):''}}
