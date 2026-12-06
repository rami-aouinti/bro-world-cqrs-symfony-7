import test from 'node:test';
import assert from 'node:assert/strict';
import {stockRequirements,cartConsumption,sellableQuantity} from '../shop/stock-model.js';

const simple=(id,quantity=1)=>({id,quantity,bundle:null});
const bundle={id:'bundle',quantity:2,bundle:{configuration_available:true,components:[{id:'a',quantity:3},{id:'b',quantity:2}]}};

test('simple product is capped at 99',()=>{
 assert.equal(sellableQuantity(stockRequirements(simple('a')),{a:1000}),99);
});
test('out of stock product is not sellable',()=>{
 assert.equal(sellableQuantity(stockRequirements(simple('a')),{a:0}),0);
});
test('bundle capacity is limited by the scarcest component',()=>{
 assert.equal(sellableQuantity(stockRequirements(bundle),{a:100,b:10}),5);
});
test('shared stock includes simple products and bundle components',()=>{
 const used=cartConsumption([simple('a',4),bundle]);
 assert.equal(used.a,10);
 assert.equal(used.b,4);
 assert.equal(sellableQuantity(stockRequirements(simple('a')),{a:10},used),0);
});
test('editing a cart line excludes its current consumption',()=>{
 const used=cartConsumption([simple('a',4),bundle],'bundle');
 assert.equal(sellableQuantity(stockRequirements(bundle),{a:10,b:100},used),2);
});
test('unknown metadata and unknown quantities remain unknown',()=>{
 assert.equal(stockRequirements({id:'a'}),null);
 assert.equal(cartConsumption([{id:'a',quantity:1}]),null);
 assert.equal(sellableQuantity(stockRequirements(simple('a')),{}),null);
});
test('invalid bundle configuration has zero capacity',()=>{
 assert.equal(sellableQuantity(stockRequirements({...bundle,bundle:{configuration_available:false}}),{}),0);
});
test('repeated component requirements are summed defensively',()=>{
 assert.equal(sellableQuantity([{id:'a',quantity:2},{id:'a',quantity:3}],{a:11}),2);
});
test('negative remaining stock is clamped at zero',()=>{
 assert.equal(sellableQuantity(stockRequirements(simple('a')),{a:2},{a:4}),0);
});
