import test from 'node:test';
import assert from 'node:assert/strict';
import {lifecyclePath,lifecycleRequest} from '../shop/connect-lifecycle-model.js';
const id='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
test('lifecycle route scoped to UUIDs',()=>{assert.ok(lifecyclePath(id,id).endsWith('/connector-drafts/'+id));assert.throws(()=>lifecyclePath(id,'../admin'))});
test('rename and delete produce exact payload',()=>{assert.deepEqual(lifecycleRequest('rename',{name:' Demo '}),{method:'PATCH',body:{name:'Demo'}});assert.deepEqual(lifecycleRequest('delete'),{method:'DELETE'})});
test('rotation preserves secrets and rejects missing fields',()=>{assert.deepEqual(lifecycleRequest('rotate',{clientId:'id',clientSecret:'secret '}),{method:'PATCH',body:{credentials:{client_id:'id',client_secret:'secret '}}});assert.throws(()=>lifecycleRequest('rotate',{clientId:'id'}))});
