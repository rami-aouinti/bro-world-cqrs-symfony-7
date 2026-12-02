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
