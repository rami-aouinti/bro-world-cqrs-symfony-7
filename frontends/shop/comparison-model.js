export function comparisonRows(fields,products,differencesOnly=false){
 return fields.map(([label,render])=>{
  const values=products.map(product=>product?render(product)??null:null);
  const known=values.filter(value=>value!==null&&value!=='');
  const different=new Set(known.map(String)).size>1;
  return {label,values,different};
 }).filter(row=>!differencesOnly||row.different);
}
