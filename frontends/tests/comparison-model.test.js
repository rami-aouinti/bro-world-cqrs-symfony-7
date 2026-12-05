import test from 'node:test';
import assert from 'node:assert/strict';
import {comparisonRows} from '../shop/comparison-model.js';
test('differences only compares known values, not missing products',()=>{
 const fields=[['Brand',p=>p.brand],['Price',p=>p.price],['Missing',p=>p.missing]];
 const products=[{brand:'A',price:10},{brand:'A',price:20},null];
 assert.deepEqual(comparisonRows(fields,products,true),[{label:'Price',values:[10,20,null],different:true}]);
 assert.equal(comparisonRows(fields,products).length,3);
});
