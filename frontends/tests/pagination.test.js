import {test} from 'node:test';import assert from 'node:assert/strict';import {pageCount,pageNumbers} from '../shared/pagination.js';
test('page count uses actual totals',()=>{assert.equal(pageCount(0,20),0);assert.equal(pageCount(20,20),1);assert.equal(pageCount(21,20),2);assert.equal(pageCount(20,0),0)});
test('centered bounded page window',()=>{assert.deepEqual(pageNumbers(1,2),[1,2]);assert.deepEqual(pageNumbers(1,10),[1,2,3,4,5]);assert.deepEqual(pageNumbers(6,10),[4,5,6,7,8]);assert.deepEqual(pageNumbers(10,10),[6,7,8,9,10]);assert.deepEqual(pageNumbers(1,0),[])});
