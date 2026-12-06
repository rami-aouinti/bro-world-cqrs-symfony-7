import test from 'node:test';
import assert from 'node:assert/strict';
import {saleInfo,normalizeDiscount} from '../shop/sale-model.js';
test('only actual catalog discounts are advertised',()=>{
 assert.equal(saleInfo({cents:1000,base_cents:1000,promotion:{name:'Sale'}}),null);
 assert.equal(saleInfo({cents:700,base_cents:1000,discountPercentage:90}),null);
 assert.deepEqual(saleInfo({cents:700,base_cents:1000,promotion:{name:'Sale'}}),{savings:300,percent:30,name:'Sale',endsAt:null});
 assert.equal(saleInfo({cents:901,base_cents:1001,promotion:{}}).percent,9);
});
test('discount query is bounded',()=>{for(const v of ['0','100','-1','1.5','x'])assert.equal(normalizeDiscount(v),'');assert.equal(normalizeDiscount('30'),'30')});
