import {test} from 'node:test';
import assert from 'node:assert/strict';
import {api} from '../shared/api.js';
test('API propagates abort signal and preserves authorization',async()=>{
 const original=globalThis.fetch;const controller=new AbortController();
 try{globalThis.fetch=async(path,options)=>{assert.equal(path,'/test');assert.equal(options.signal,controller.signal);assert.equal(options.headers.Authorization,'Bearer test');return new Response(JSON.stringify({ok:true}),{status:200})};assert.deepEqual(await api('/test',{token:'test',signal:controller.signal}),{ok:true});}finally{globalThis.fetch=original}
});
test('API retains HTTP status',async()=>{
 const original=globalThis.fetch;
 try{globalThis.fetch=async()=>new Response(JSON.stringify({error:'Forbidden'}),{status:403});await assert.rejects(api('/test'),e=>e.status===403&&e.message==='Forbidden');}finally{globalThis.fetch=original}
});

test('authenticated PDF requests return a blob and reject HTML responses', async () => {
 const original = globalThis.fetch;
 try {
  globalThis.fetch = async (path, {headers}) => {
   assert.equal(path, '/api/billing/invoices/example/pdf');
   assert.equal(headers.Authorization, 'Bearer test');
   assert.equal(headers.Accept, 'application/pdf');
   return new Response('%PDF-1.7', {headers: {'Content-Type': 'application/pdf'}});
  };
  const path = '/api/billing/invoices/example/pdf';
  const options = {token: 'test', responseType: 'pdf'};
  assert.equal(await (await api(path, options)).text(), '%PDF-1.7');

  globalThis.fetch = async () => new Response('<html></html>', {headers: {'Content-Type': 'text/html'}});
  await assert.rejects(api(path, options), /Unexpected PDF response/);
 } finally {
  globalThis.fetch = original;
 }
});
