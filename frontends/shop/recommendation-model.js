export function recommendationIds(values,excluded=[],limit=10){
 const blocked=new Set(excluded.map(v=>String(v).toLowerCase()));
 return [...new Set((Array.isArray(values)?values:[]).filter(v=>typeof v==='string'&&/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(v)).map(v=>v.toLowerCase()))].filter(v=>!blocked.has(v)).slice(0,limit);
}
export function orderedProducts(ids,products){
 const byId=new Map((Array.isArray(products)?products:[]).filter(p=>p?.id&&p.name&&p.currency).map(p=>[p.id.toLowerCase(),p]));
 return ids.map(id=>byId.get(id)).filter(Boolean);
}
