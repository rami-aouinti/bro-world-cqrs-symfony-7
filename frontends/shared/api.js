export class ApiError extends Error {
 constructor(message,{status=0,correlationId=null,retryAfter=null,cause}={}){
  super(message,{cause});this.name='ApiError';this.status=status;this.correlationId=correlationId;this.retryAfter=retryAfter;
 }
}
// Only callers requesting upload progress use XHR; all other requests keep fetch.
function uploadRequest(path,{method,headers,signal,body,onUploadProgress}){
 return new Promise((resolve,reject)=>{
  if(signal?.aborted){reject(new DOMException('Aborted','AbortError'));return}
  const xhr=new XMLHttpRequest();
  const abort=()=>xhr.abort();
  const cleanup=()=>signal?.removeEventListener('abort',abort);
  xhr.open(method,path);
  Object.entries(headers).forEach(([key,value])=>xhr.setRequestHeader(key,value));
  xhr.upload.onprogress=e=>{if(e.lengthComputable&&e.total>0)onUploadProgress(Math.min(100,Math.round(e.loaded*100/e.total)))};
  xhr.onload=()=>{cleanup();if(!xhr.status){reject(new Error('Network error'));return}const resultHeaders=new Headers();for(const line of xhr.getAllResponseHeaders().trim().split(/\r?\n/)){const i=line.indexOf(':');if(i>0)resultHeaders.append(line.slice(0,i),line.slice(i+1).trim())}resolve(new Response([204,205,304].includes(xhr.status)?null:xhr.responseText,{status:xhr.status,headers:resultHeaders}))};
  xhr.onerror=()=>{cleanup();reject(new Error('Network error'))};
  xhr.onabort=()=>{cleanup();reject(new DOMException('Aborted','AbortError'))};
  signal?.addEventListener('abort',abort,{once:true});
  try{xhr.send(body)}catch(e){cleanup();reject(e)}
 });
}
export async function api(path,{method='GET',body,token,headers:extraHeaders={},signal,responseType,onUploadProgress}={}){
 const headers={Accept:responseType==='pdf'?'application/pdf':'application/json',...extraHeaders};
 if(token) headers.Authorization='Bearer '+token;
 if(body!==undefined) headers['Content-Type']='application/json';
 let res;
 try {const request={method,headers,signal,body:body===undefined?undefined:JSON.stringify(body)};res=onUploadProgress&&body!==undefined&&!responseType?await uploadRequest(path,{...request,onUploadProgress}):await fetch(path,request);}
 catch(cause){if(cause.name==='AbortError'||signal?.aborted)throw cause;throw new ApiError('Network connection unavailable. Please check your connection.',{cause});}
 const metadata={status:res.status,correlationId:res.headers.get('X-Correlation-ID')||res.headers.get('X-Request-ID'),retryAfter:res.headers.get('Retry-After')};
 if(!res.ok){
  const data=await res.json().catch(()=>({}));
  const detail=typeof data?.error==='string'?data.error:data?.error?.detail||data?.detail;
  const message=res.status>=500?(res.status===503?'Service temporarily unavailable.':'An internal error occurred.'):typeof detail==='string'&&detail?detail:('HTTP '+res.status);
  throw new ApiError(message,{...metadata,correlationId:metadata.correlationId|| (typeof data?.correlationId==='string'?data.correlationId:null)});
 }
 if(responseType==='pdf'){
  if(res.headers.get('Content-Type')?.split(';')[0].trim().toLowerCase()!=='application/pdf') throw new ApiError('Unexpected PDF response',metadata);
  return res.blob();
 }
 if(responseType==='blob') return res.blob();
 if(res.status===204)return null;
 try{return await res.json();}catch(cause){if(cause.name==='AbortError'||signal?.aborted)throw cause;throw new ApiError('Unexpected API response',{...metadata,cause});}
}
export const money=p=>new Intl.NumberFormat(typeof document==='undefined'?'en':document.documentElement.lang||'en',{style:'currency',currency:p.currency}).format(Number(p.cents)/100);
