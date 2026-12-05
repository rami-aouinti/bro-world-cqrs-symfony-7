export function sharedMediaPath(url){
 if(typeof url!=='string'||!/^\/api\/blog\/public\/media\/[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(url))throw new Error('Invalid shared media reference');
 return url;
}
export async function readSharedMedia(url){
 const response=await fetch(sharedMediaPath(url),{credentials:'same-origin',redirect:'error'});
 if(!response.ok)throw new Error('Shared media unavailable');
 if(!['image/jpeg','image/png','image/webp'].includes(response.headers.get('content-type')?.split(';')[0]))throw new Error('Invalid shared image format');
 const blob=await response.blob();
 if(blob.size<12||blob.size>750000)throw new Error('Image maximum 750000 bytes');
 return new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(String(reader.result).split(',')[1]);reader.onerror=()=>reject(new Error('Cannot read shared image'));reader.readAsDataURL(blob)});
}
