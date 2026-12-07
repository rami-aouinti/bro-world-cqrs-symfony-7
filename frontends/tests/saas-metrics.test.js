import test from 'node:test';
import assert from 'node:assert/strict';
import {formatSaasMoney,saasTotal,saasPageBounds} from '../admin/saas-metrics.js';
test('unavailable revenue stays unavailable instead of zero',()=>{assert.equal(formatSaasMoney(null),'—');assert.notEqual(formatSaasMoney(0),'—')});
test('money amounts are in cents',()=>{assert.equal(formatSaasMoney(14900,'en-IE'),'€149.00')});
test('counts from DBAL strings are summed',()=>{assert.equal(saasTotal([{total:'3'},{total:2}]),5)});
test('pagination handles empty and final pages',()=>{assert.deepEqual(saasPageBounds(0,0,25),{start:0,end:0,hasNext:false});assert.deepEqual(saasPageBounds(26,1,25),{start:26,end:26,hasNext:false});assert.equal(saasPageBounds(26,0,25).hasNext,true)});
