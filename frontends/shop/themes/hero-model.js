export function resolveHero(slides,index=0){
 const rows=Array.isArray(slides)?slides.filter(s=>s&&typeof s==='object'&&!Array.isArray(s)):[];
 if(!rows.length)rows.push({});
 const position=Number.isSafeInteger(index)?((index%rows.length)+rows.length)%rows.length:0;
 const slide=rows[position];
 return {slide,position,count:rows.length,target:typeof slide.target==='string'&&/^\/catalog(?:\?|$)/.test(slide.target)?slide.target:'/catalog'};
}
export function heroImage(value){
 if(typeof value==='string'&&/^\/api\/(?:catalog|blog)\/public\/media\/[0-9a-f-]{36}$/i.test(value))return value;
 try{const u=new URL(value);return u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'?u.href:null}catch{return null}
}
