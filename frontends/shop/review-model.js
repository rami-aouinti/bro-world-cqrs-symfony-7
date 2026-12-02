export function ratingValue(value){const n=Number(value);return Number.isFinite(n)?Math.min(5,Math.max(0,n)):0}
export function ratingDistribution(data){
 const total=Number(data?.total)||0;
 if(total<=0)return [0,0,0,0,0];
 const items=data?.items;
 const supplied=data?.distribution;
 if(supplied&&typeof supplied==='object'){const counts=[1,2,3,4,5].map(n=>Number(supplied[n]??0));if(counts.every(n=>Number.isSafeInteger(n)&&n>=0)&&counts.reduce((a,b)=>a+b,0)===total)return counts;}
 if(!Array.isArray(items)||items.length!==total)return null;
 const counts=[0,0,0,0,0];for(const row of items){const n=Number(row.rating);if(!Number.isInteger(n)||n<1||n>5)return null;counts[n-1]++}return counts;
}
export function reviewDate(value){if(typeof value!=='string')return null;const normalized=/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?)?$/.test(value)?value.replace(' ','T')+(value.length>10?'Z':''):value;const d=new Date(normalized);return Number.isNaN(d.getTime())?null:d}
