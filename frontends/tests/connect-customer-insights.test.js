import test from 'node:test';
import assert from 'node:assert/strict';
import {connectionUsage,teamRoles} from '../shop/connect-customer-insights-model.js';
const data=(used,limit,eligible=true)=>({usage:{connections:used},limits:{connections:limit},subscription:{eligible}});
test('quota uses authoritative count not truncated connection list',()=>assert.deepEqual(connectionUsage({...data(3,5),connections:[]}),{used:3,limit:5,remaining:2,overLimit:false}));
test('over quota never exposes negative remaining',()=>assert.deepEqual(connectionUsage(data(7,5)),{used:7,limit:5,remaining:0,overLimit:true}));
test('unavailable or invalid usage is not zero',()=>{assert.equal(connectionUsage(data(null,5)),null);assert.equal(connectionUsage(data(0,5,false)),null);assert.equal(connectionUsage(data(-1,5)),null)});
test('team roles are explicit and unknown counts stay unknown',()=>assert.deepEqual(teamRoles({roles:{owner:1,admin:0,member:-1,other:99}}),[{role:'owner',count:1},{role:'admin',count:0},{role:'member',count:null},{role:'viewer',count:null}]));
