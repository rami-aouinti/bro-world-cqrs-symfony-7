export function visibleColumns(columns,preferences={}){
 const order=Array.isArray(preferences.order)?preferences.order:[];
 const keys=[...new Set([...order,...columns.map(c=>c.key)])];
 return keys.map(key=>columns.find(c=>c.key===key)).filter(c=>c&&(c.hideable===false||!preferences.hidden?.includes(c.key)));
}
export function moveColumn(columns,preferences,key,delta){
 const keys=visibleColumns(columns,{...preferences,hidden:[]}).map(c=>c.key);
 const i=keys.indexOf(key),j=i+delta;
 if(i<0||j<0||j>=keys.length)return preferences;
 [keys[i],keys[j]]=[keys[j],keys[i]];
 return {...preferences,order:keys};
}
export function csvCell(value){
 let s=String(value??'');
 if(/^[\s\u0000-\u001f]*[=+@-]/.test(s)||/^[\t\r\n]/.test(s))s="'"+s;
 return '"'+s.replaceAll('"','""')+'"';
}
export function tableCsv(columns,rows,t=x=>x){
 const fields=columns.filter(c=>typeof c.exportValue==='function');
 return [fields.map(c=>csvCell(t(c.title))).join(','),...rows.map(row=>fields.map(c=>csvCell(c.exportValue(row))).join(','))].join('\r\n');
}

export function clampColumnWidth(value){
 return Math.max(90,Math.min(720,Math.round(Number(value)||160)));
}
export function normalizeTablePreferences(value,columns){
 const keys=new Set(columns.map(c=>c.key));
 const valid=Array.isArray(value?.order)?value.order.filter(k=>keys.has(k)):[];
 const order=[...new Set([...valid,...keys])];
 const hidden=Array.isArray(value?.hidden)?[...new Set(value.hidden.filter(k=>keys.has(k)&&columns.find(c=>c.key===k)?.hideable!==false))]:[];
 if(hidden.length===columns.length)hidden.pop();
 const widths=Object.fromEntries(Object.entries(value?.widths||{}).filter(([k,v])=>keys.has(k)&&typeof v==='number'&&Number.isFinite(v)).map(([k,v])=>[k,clampColumnWidth(v)]));
 return {order,hidden,widths};
}
export function reorderColumn(columns,preferences,from,to){
 const keys=normalizeTablePreferences(preferences,columns).order;
 const a=keys.indexOf(from),b=keys.indexOf(to);
 if(a<0||b<0||a===b)return preferences;
 keys.splice(a,1);keys.splice(b,0,from);
 return {...preferences,order:keys};
}
