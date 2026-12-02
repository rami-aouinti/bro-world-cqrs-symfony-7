export async function api(path,{method='GET',body,token,headers:extraHeaders={},signal}={}){
 const headers={Accept:'application/json',...extraHeaders};
 if(token) headers.Authorization='Bearer '+token;
 if(body!==undefined) headers['Content-Type']='application/json';
 const res=await fetch(path,{method,headers,signal,body:body===undefined?undefined:JSON.stringify(body)});
 if(!res.ok){const data=await res.json().catch(()=>({})); const error=new Error(typeof data.error==='string'?data.error:data.error?.detail||data.detail||('HTTP '+res.status)); error.status=res.status; throw error;}
 return res.status===204?null:res.json();
}
export const money=p=>new Intl.NumberFormat(typeof document==='undefined'?'en':document.documentElement.lang||'en',{style:'currency',currency:p.currency}).format(Number(p.cents)/100);
