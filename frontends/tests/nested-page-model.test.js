import test from 'node:test';import assert from 'node:assert/strict';import {transferColumnBlock,normalizeTemplates} from '../admin/nested-page-model.js';
test('moves across columns without mutation',()=>{const a=[['a','b'],['c']];assert.deepEqual(transferColumnBlock(a,{column:0,index:1},{column:1,index:0}),[['a'],['b','c']]);assert.deepEqual(a,[['a','b'],['c']]);});
test('reorders within column and rejects invalid target',()=>{const a=[['a','b','c'],[]];assert.deepEqual(transferColumnBlock(a,{column:0,index:0},{column:0,index:3}),[['b','c','a'],[]]);assert.equal(transferColumnBlock(a,{column:0,index:0},{column:5,index:0}),a);});
test('filters invalid template records',()=>{assert.equal(normalizeTemplates([{id:'1',name:'Hero',html:'<p>A</p>'},{id:'2',name:'',html:'x'}]).length,1)});
