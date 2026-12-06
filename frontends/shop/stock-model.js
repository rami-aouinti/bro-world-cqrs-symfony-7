// Pure stock arithmetic. Unknown metadata is not equivalent to zero stock.
export function stockRequirements(product){
 if(!Object.hasOwn(product,'bundle'))return null;
 if(product.bundle){
  if(product.bundle.configuration_available!==true||!Array.isArray(product.bundle.components)||product.bundle.components.length<2)return [];
  return product.bundle.components.map(x=>({id:x.id,quantity:x.quantity}));
 }
 return [{id:product.id,quantity:1}];
}
export function cartConsumption(cart,exceptId){
 const used=Object.create(null);
 for(const item of cart){
  if(item.id===exceptId)continue;
  const requirements=stockRequirements(item);
  if(!requirements||!requirements.length||!Number.isInteger(item.quantity)||item.quantity<1)return null;
  for(const {id,quantity} of requirements){
   if(typeof id!=='string'||!Number.isInteger(quantity)||quantity<1)return null;
   used[id]=(used[id]||0)+quantity*item.quantity;
  }
 }
 return used;
}
export function sellableQuantity(requirements,values,used={}){
 if(requirements===null||used===null)return null;
 if(!requirements.length)return 0;
 const required=Object.create(null);
 for(const {id,quantity} of requirements){
  if(typeof id!=='string'||!Number.isInteger(quantity)||quantity<1||!Number.isInteger(values[id])||values[id]<0)return null;
  required[id]=(required[id]||0)+quantity;
 }
 return Math.max(0,Math.min(99,...Object.entries(required).map(([id,q])=>Math.floor((values[id]-(used[id]||0))/q))));
}
