import test from 'node:test';
import assert from 'node:assert/strict';
import {modules,navigationGroups,validateModules} from '../admin/module-registry.js';
test('all modules have unique IDs and registered route patterns',()=>{
 const routes=[...new Set(modules.map(m=>m.route))].map(path=>({path}));
 assert.equal(validateModules(modules,routes),true);
 assert.equal(modules.length,35);
 assert.equal(modules.find(m=>m.path==='/system/workflow-studio')?.route,'/system/workflow-studio');
 assert.equal(modules.find(m=>m.path==='/system/workflow-studio')?.group,'Contenu & système');
 assert.equal(modules.find(m=>m.path==='/integrations/sandbox')?.route,'/integrations/sandbox');
 assert.equal(modules.find(m=>m.path==='/integrations/sandbox')?.group,'SaaS Management');
 assert.equal(modules.find(m=>m.path==='/deployments')?.route,'/deployments');
 assert.equal(modules.find(m=>m.path==='/saas')?.route,'/saas');
 assert.equal(navigationGroups().length,6);
 assert.equal(modules.find(m=>m.path==='/enterprise/cart').route,'/enterprise/:service');
});
test('rejects duplicate modules and missing routes',()=>{
 const m=modules[0];
 assert.throws(()=>validateModules([m,m],[{path:m.route}]),/Duplicate/);
 assert.throws(()=>validateModules([m],[]),/Missing/);
});
