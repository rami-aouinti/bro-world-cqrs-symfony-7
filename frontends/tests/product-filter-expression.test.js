import test from 'node:test';
import assert from 'node:assert/strict';
import {expressionValid,newGroup} from '../admin/product-filter-expression.js';
test('valid nested filter group',()=>assert.equal(expressionValid({logic:'or',rules:[newGroup(),{field:'cents',op:'gte',value:100}]},'EUR'),true));
test('rejects invalid operators, price without currency and unknown fields',()=>{
 assert.equal(expressionValid({field:'cents',op:'gte',value:100},''),false);
 assert.equal(expressionValid({field:'status',op:'gte',value:'published'},'EUR'),false);
 assert.equal(expressionValid({field:'unknown',op:'eq',value:'x'},'EUR'),false);
});
test('rejects oversized or deep trees',()=>{
 assert.equal(expressionValid({logic:'and',rules:Array.from({length:9},newGroup)},'EUR'),false);
 let n=newGroup();for(let i=0;i<5;i++)n={logic:'and',rules:[n]};
 assert.equal(expressionValid(n,'EUR'),false);
});
