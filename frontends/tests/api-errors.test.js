import test from 'node:test';
import assert from 'node:assert/strict';
import {api,ApiError} from '../shared/api.js';

test('API failure contract', async t=>{
 const original=globalThis.fetch;
 t.after(()=>{globalThis.fetch=original});
 await t.test('503 preserves correlation and retry metadata without exposing internals',async()=>{
  globalThis.fetch=async()=>new Response(JSON.stringify({detail:'private SQL error'}),{status:503,headers:{'X-Correlation-ID':'abc','Retry-After':'10'}});
  await assert.rejects(api('/health'),e=>e instanceof ApiError&&e.status===503&&e.correlationId==='abc'&&e.retryAfter==='10'&&!e.message.includes('SQL'));
 });
 await t.test('validation detail survives',async()=>{
  globalThis.fetch=async()=>new Response(JSON.stringify({detail:'Invalid address'}),{status:422});
  await assert.rejects(api('/checkout'),{message:'Invalid address',status:422});
 });
 await t.test('network failure is distinguishable',async()=>{
  globalThis.fetch=async()=>{throw new TypeError('offline')};
  await assert.rejects(api('/orders'),{name:'ApiError',status:0});
 });
 await t.test('abort is not wrapped',async()=>{
  const abort=new DOMException('Aborted','AbortError');
  globalThis.fetch=async()=>{throw abort};
  await assert.rejects(api('/orders'),e=>e===abort);
 });
 await t.test('204 returns null',async()=>{
  globalThis.fetch=async()=>new Response(null,{status:204});
  assert.equal(await api('/orders'),null);
 });
 await t.test('invalid PDF is rejected',async()=>{
  globalThis.fetch=async()=>new Response('<html/>',{headers:{'Content-Type':'text/html'}});
  await assert.rejects(api('/invoice',{responseType:'pdf'}),{message:'Unexpected PDF response'});
 });
});
