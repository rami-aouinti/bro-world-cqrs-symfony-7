import http from 'k6/http';
import {check,sleep} from 'k6';
const base=__ENV.CATALOG_API_URL||'http://localhost:8100';
export const options={vus:2,duration:'30s',thresholds:{http_req_failed:['rate<0.01'],checks:['rate>0.99'],'http_req_duration{endpoint:list}':['p(95)<300'],'http_req_duration{endpoint:suggestions}':['p(95)<200'],'http_req_duration{endpoint:detail}':['p(95)<200']}};
export default function(){
 const list=http.get(base+'/api/catalog/public/products?limit=12',{tags:{endpoint:'list'}});
 check(list,{'list 200':r=>r.status===200});
 if(list.status===200){const p=list.json('items.0.id');if(p){const detail=http.get(base+'/api/catalog/public/products/'+p,{tags:{endpoint:'detail'}});check(detail,{'detail 200':r=>r.status===200});}}
 const suggestion=http.get(base+'/api/catalog/public/suggestions?q=iph',{tags:{endpoint:'suggestions'}});
 check(suggestion,{'suggestions 200':r=>r.status===200});
 sleep(2);
}
