import http from 'k6/http';
import {check,sleep} from 'k6';
import {randomBytes} from 'k6/crypto';
export const options={vus:2,duration:'30s',thresholds:{http_req_failed:['rate<0.01'],http_req_duration:['p(95)<300'],checks:['rate>0.99']}};
const base=__ENV.NOTIFICATION_API_URL||'http://localhost:8100';
const headers={Authorization:'Bearer '+__ENV.NOTIFICATION_TOKEN,'Content-Type':'application/json'};
function uuid(){const b=new Uint8Array(randomBytes(16));b[6]=(b[6]&15)|64;b[8]=(b[8]&63)|128;const h=Array.from(b,v=>v.toString(16).padStart(2,'0')).join('');return [h.slice(0,8),h.slice(8,12),h.slice(12,16),h.slice(16,20),h.slice(20)].join('-')}
export default function(){const id=uuid();const r=http.put(base+'/api/notifications/'+id,JSON.stringify({channel:'push',recipient:'load-test',subject:'Load test',body:'Local test only'}),{headers,tags:{name:'notification_enqueue'}});check(r,{'accepted':x=>x.status===202});const q=http.get(base+'/api/notifications/'+id,{headers,tags:{name:'notification_status'}});check(q,{'status available':x=>x.status===200});sleep(2)}
