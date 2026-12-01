export async function api(path,{method='GET',body,token}={}){
 const headers={Accept:'application/json'};
 if(token) headers.Authorization='Bearer '+token;
 if(body!==undefined) headers['Content-Type']='application/json';
 const res=await fetch(path,{method,headers,body:body===undefined?undefined:JSON.stringify(body)});
 if(!res.ok){const data=await res.json().catch(()=>({})); throw new Error(typeof data.error==='string'?data.error:data.error?.detail||data.detail||('HTTP '+res.status));}
 return res.status===204?null:res.json();
}
export const money=p=>new Intl.NumberFormat('fr-FR',{style:'currency',currency:p.currency}).format(Number(p.cents)/100);
