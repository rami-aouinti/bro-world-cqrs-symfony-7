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
