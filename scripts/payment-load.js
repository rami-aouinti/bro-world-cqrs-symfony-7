import http from 'k6/http';
import {check,sleep} from 'k6';
export const options={vus:5,duration:'30s',thresholds:{http_req_failed:['rate<0.01'],http_req_duration:['p(95)<500']}};
export default function(){
 if(!__ENV.PAYMENT_ADMIN_TOKEN) throw new Error('PAYMENT_ADMIN_TOKEN required');
 const res=http.get((__ENV.BASE_URL||'http://localhost:8100')+'/api/payments/admin?limit=20',{headers:{Authorization:'Bearer '+__ENV.PAYMENT_ADMIN_TOKEN}});
 check(res,{'status 200':r=>r.status===200,'items array':r=>{try{return Array.isArray(r.json('items'))}catch{return false}}});
 sleep(1);
}
