// JSON-compatible form values only; files are tracked separately.
export function formSignature(value){
 if(Array.isArray(value))return '['+value.map(formSignature).join(',')+']';
 if(value!==null&&typeof value==='object')return '{'+Object.keys(value).sort().map(key=>JSON.stringify(key)+':'+formSignature(value[key])).join(',')+'}';
 return JSON.stringify(value)??'undefined';
}
export const isFormDirty=(baseline,current)=>formSignature(baseline)!==formSignature(current);
