export function newsletterMediaUrl(item,origin){
 const base=new URL(origin);
 if(base.protocol!=='https:')throw new Error('Public HTTPS storefront required for newsletter images');
 const path=item?.url;
 if(typeof path!=='string'||!/^\/api\/blog\/public\/media\/[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(path))throw new Error('Invalid shared media reference');
 return new URL(path,base.origin).href;
}
