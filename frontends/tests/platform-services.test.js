import test from 'node:test';
import assert from 'node:assert/strict';
import {createAuthenticatedCall,keycloakConfig} from '../shared/platform/auth-client.js';
import {canAccess,visibleModules} from '../shared/platform/access.js';
import {createEventBus} from '../shared/platform/events.js';
import {createExtensionRegistry} from '../shared/platform/extensions.js';
test('authenticated calls use current token and preserve options',async()=>{
 let token='first';
 const call=createAuthenticatedCall({request:(path,opts)=>({path,...opts}),getSession:async()=>({token})});
 assert.equal((await call('/api/test',{method:'POST',token:'wrong'})).token,'first');
 token='second';assert.equal((await call('/api/test')).token,'second');
 assert.equal(keycloakConfig('https://auth.example.com').clientId,'platform-web');
 const controller=new AbortController();controller.abort();
 await assert.rejects(call('/api/test',{signal:controller.signal}),{name:'AbortError'});
});
test('failed authentication never sends a request',async()=>{
 let cleared=false;
 const call=createAuthenticatedCall({request:()=>assert.fail('unexpected request'),getSession:async()=>({}),onSessionError:()=>{cleared=true}});
 await assert.rejects(call('/api/test'));assert.equal(cleared,true);
});
test('access is deny by default for declared roles and features',()=>{
 assert.equal(canAccess({requiredRoles:['admin']}),false);
 assert.equal(canAccess({feature:'beta'}),false);
 assert.equal(canAccess({roles:['admin'],requiredRoles:['admin'],feature:'beta',flags:{beta:true}}),true);
 assert.equal(visibleModules([{id:'public'},{id:'private',requiredRoles:['admin']}]).length,1);
});
test('event subscriptions can be removed and listener errors are isolated',()=>{
 const values=[],errors=[];const bus=createEventBus({onError:e=>errors.push(e)});
 bus.subscribe('change',()=>{throw new Error('test')});
 const off=bus.subscribe('change',v=>values.push(v));
 bus.publish('change',1);off();bus.publish('change',2);
 assert.deepEqual(values,[1]);assert.equal(errors.length,2);
});
test('extensions sort by order, reject duplicates and unregister',()=>{
 const registry=createExtensionRegistry(),render=()=>null;
 const off=registry.register('header',{id:'b',order:2,render});
 registry.register('header',{id:'a',order:1,render});
 assert.deepEqual(registry.list('header').map(x=>x.id),['a','b']);
 assert.throws(()=>registry.register('header',{id:'a',render}),/Duplicate/);
 off();assert.deepEqual(registry.list('header').map(x=>x.id),['a']);
});
