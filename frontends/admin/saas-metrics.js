export function formatSaasMoney(cents,locale='de-DE'){
 if(cents==null||!Number.isFinite(Number(cents)))return '—';
 return new Intl.NumberFormat(locale,{style:'currency',currency:'EUR'}).format(Number(cents)/100);
}
export function saasTotal(rows=[]){
 return rows.reduce((total,row)=>total+Math.max(0,Number(row.total)||0),0);
}
export function saasPageBounds(total,page,size){
 const count=Math.max(0,Number(total)||0);
 const offset=page*size;
 return {start:offset<count?offset+1:0,end:offset<count?Math.min(count,offset+size):0,hasNext:offset+size<count};
}
