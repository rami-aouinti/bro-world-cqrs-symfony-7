export function saleInfo(p){
 const base=Number(p.base_cents),price=Number(p.cents);
 if(!p.promotion||!Number.isSafeInteger(base)||!Number.isSafeInteger(price)||price<1||base<=price)return null;
 const savings=base-price;
 return {savings,percent:Math.floor(savings/base*100),name:p.promotion.name||'',endsAt:p.promotion.ends_at||null};
}
export function normalizeDiscount(value){
 const v=String(value??'');
 return /^(?:[1-9]|[1-9][0-9])$/.test(v)?v:'';
}
